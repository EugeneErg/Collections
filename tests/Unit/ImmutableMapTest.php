<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DomainException;
use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Tests\Fixture\AnyId;
use EugeneErg\Collections\Tests\Fixture\NamesByUser;
use EugeneErg\Collections\Tests\Fixture\Order;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Tests\Fixture\UntypedMap;
use EugeneErg\Collections\Tests\Fixture\UntypedValueMap;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use EugeneErg\Collections\Tests\Fixture\UsersById;
use EugeneErg\Collections\Tests\Fixture\UsersByName;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImmutableMap::class)]
#[UsesClass(ImmutableList::class)]
#[UsesClass(Hash::class)]
#[UsesClass(DeclaredType::class)]
#[CoversClass(InvalidElementType::class)]
#[CoversClass(ElementNotFound::class)]
#[CoversClass(UnsupportedKey::class)]
#[CoversClass(Pairs::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(InvalidTypeDeclaration::class)]
#[UsesClass(InvariantGuard::class)]
#[CoversClass(Checked::class)]
#[UsesClass(NaturalOrder::class)]
final class ImmutableMapTest extends TestCase
{
    public function testCreation(): void
    {
        self::assertSame(['a' => 1], (new ImmutableMap(['a' => 1]))->toArray());
        self::assertSame(['a' => 1], ImmutableMap::fromIterable(['a' => 1])->toArray());
        self::assertSame(['a' => 1, 'b' => 2], ImmutableMap::fromPairs([['a', 1], ['b', 2]])->toArray());
        self::assertTrue(ImmutableMap::empty()->isEmpty());
    }

    public function testKeysKeepTheirExactType(): void
    {
        $map = ImmutableMap::fromPairs([['1', 'string'], [1, 'int'], [1.0, 'float'], [true, 'bool'], [null, 'null']]);

        self::assertCount(5, $map);
        self::assertSame(['1', 1, 1.0, true, null], $map->keys()->toArray());
        self::assertSame('string', $map->get('1'));
        self::assertSame('int', $map->get(1));
        self::assertSame('float', $map->get(1.0));
        self::assertSame('bool', $map->get(true));
        self::assertSame('null', $map->get(null));
    }

    public function testObjectKeys(): void
    {
        $alice = new User('alice');
        $bob = new User('bob');
        $names = NamesByUser::fromPairs([[$alice, 'Alice'], [$bob, 'Bob']]);

        self::assertSame('Alice', $names->get($alice));
        self::assertFalse($names->has(new User('alice')), 'plain objects are compared by instance');
        self::assertSame([$alice, $bob], $names->keys()->toArray());
        self::assertSame([[$alice, 'Alice'], [$bob, 'Bob']], $names->pairs()->toArray());
    }

    public function testHashableKeysAreComparedByIdentity(): void
    {
        $alice = new User('alice');
        $users = UsersById::fromPairs([[new UserId(1), $alice]]);

        self::assertSame($alice, $users->get(new UserId(1)));
        self::assertTrue($users->has(new UserId(1)));
        self::assertFalse($users->has(new UserId(2)));
        self::assertCount(1, $users->with(new UserId(1), new User('bob')));
    }

    public function testHashableKeysAgreeWithListEquality(): void
    {
        $map = ImmutableMap::fromPairs([[new AnyId(1), 'a']]);
        $list = ImmutableList::of(new AnyId(1));

        self::assertFalse($map->has(new AnyId('1')));
        self::assertFalse($list->contains(new AnyId('1')));
        self::assertTrue($map->has(new AnyId(1)));
        self::assertTrue($list->contains(new AnyId(1)));
    }

    public function testGeneratorWithObjectKeys(): void
    {
        $user = new User();
        $map = new NamesByUser((static function () use ($user): Generator {
            yield $user => 'name';
        })());

        self::assertSame('name', $map->get($user));
        self::assertSame([[$user, 'name']], iterator_to_array((static function () use ($map): Generator {
            foreach ($map as $key => $value) {
                yield [$key, $value];
            }
        })(), false));
    }

    public function testRejectsWrongKeyType(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(UsersById::class . ' key expects ' . UserId::class . ', got int.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        new UsersById([1 => new User()]);
    }

    public function testRejectsWrongValueTypeWithKey(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(UsersById::class . '[' . UserId::class . '] expects ' . User::class . ', got ' . Order::class . '.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UsersById::fromPairs([[new UserId(1), new Order()]]);
    }

    public function testValueErrorShowsScalarKey(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(UsersByName::class . "['bob'] expects " . User::class . ', got string.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        new UsersByName(['bob' => 'Bob']);
    }

    public function testMissingKeyTypeDeclaration(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);
        $this->expectExceptionMessage(UntypedMap::class . ' must declare its element type in the KEY_TYPE constant');

        UntypedMap::empty();
    }

    public function testMissingValueTypeDeclaration(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);
        $this->expectExceptionMessage(UntypedValueMap::class . ' must declare its element type in the VALUE_TYPE constant');

        UntypedValueMap::empty();
    }

    public function testInvariantsAreCheckedOnCreation(): void
    {
        $this->expectException(DomainException::class);

        Prices::fromIterable(['refund' => -1]);
    }

    public function testInvariantsAreCheckedOnEveryNewInstance(): void
    {
        $prices = Prices::fromIterable(['tea' => 3]);

        self::assertSame(['tea' => 3, 'cake' => 5], $prices->with('cake', 5)->toArray());

        $this->expectException(DomainException::class);

        $prices->with('refund', -1);
    }

    public function testRejectsUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableMap::fromPairs([[[1], 'array key']]);
    }

    public function testMissingKey(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1]);

        self::assertSame(1, $map->getOrNull('a'));
        self::assertNull($map->getOrNull('b'));
        self::assertNull($map->getOrNull([1]));
        self::assertFalse($map->has([1]));
        $this->expectException(ElementNotFound::class);
        $this->expectExceptionMessage(ImmutableMap::class . ' has no key of type string.');

        $map->get('b');
    }

    public function testMissingUnhashableKey(): void
    {
        $this->expectException(ElementNotFound::class);

        ImmutableMap::fromIterable(['a' => 1])->get([1]);
    }

    public function testIterationAndJson(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2]);

        self::assertSame(['a' => 1, 'b' => 2], iterator_to_array($map));
        self::assertSame('{"a":1,"b":2}', json_encode($map));
        self::assertSame(['a', 'b'], $map->keys()->toArray());
        self::assertSame([1, 2], $map->values()->toArray());
    }

    public function testToArrayRejectsNonArrayKeys(): void
    {
        $this->expectException(UnsupportedKey::class);
        $this->expectExceptionMessage('key of type bool is not an int or string');

        ImmutableMap::fromPairs([[true, 1]])->toArray();
    }

    public function testToArrayRejectsCollapsingKeys(): void
    {
        $this->expectException(UnsupportedKey::class);
        $this->expectExceptionMessage("several keys collapse into the array key '1'");

        ImmutableMap::fromPairs([[1, 'a'], ['1', 'b']])->toArray();
    }

    public function testWithKeepsPositionOfExistingKey(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2]);

        self::assertSame(['a' => 9, 'b' => 2], $map->with('a', 9)->toArray());
        self::assertSame(['a' => 1, 'b' => 2, 'c' => 3], $map->with('c', 3)->toArray());
        self::assertSame(['a' => 1, 'b' => 2], $map->toArray(), 'the original is unchanged');
        self::assertSame(['a' => 1, 'b' => 5, 'c' => 6], $map->withAll([['b', 5], ['c', 6]])->toArray());
    }

    public function testWithMerged(): void
    {
        $map = self::numbers(['a' => 1, 'b' => 2]);
        $sum = static fn(int $old, int $new): int => $old + $new;

        self::assertSame(['a' => 1, 'b' => 7], $map->withMerged('b', 5, $sum)->toArray());
        self::assertSame(['a' => 1, 'b' => 2, 'c' => 5], $map->withMerged('c', 5, $sum)->toArray());
        self::assertSame(['a' => 11, 'b' => 2], $map->withMerged('a', 10, static fn(int $old, int $new): int => $old * 10 + $new - 9)->toArray(), 'old value first');
        self::assertSame(['a' => 1, 'b' => 2], $map->toArray(), 'the original is unchanged');
    }

    public function testWithMergedHashableKeyKeepsPosition(): void
    {
        $alice = new User('alice');
        $users = UsersById::fromPairs([[new UserId(1), $alice], [new UserId(2), new User('bob')]]);
        $merged = $users->withMerged(new UserId(1), new User('x'), static fn(User $old, User $new): User => $old);

        self::assertSame($alice, $merged->get(new UserId(1)));
        self::assertSame([1, 2], $merged->keys()->map(static fn(UserId $id): int => $id->value)->toArray());
    }

    public function testWithMergedChecksTheCombinedValue(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UsersByName::fromIterable(['a' => new User()])->withMerged('a', new User(), static fn(User $old, User $new): string => 'x');
    }

    public function testWithMergedRejectsUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableMap::empty()->withMerged([1], 1, static fn(mixed $old, mixed $new): mixed => $new);
    }

    public function testWithout(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2, 'c' => 3]);

        self::assertSame(['b' => 2], $map->without('a', 'c', 'missing')->toArray());
    }

    public function testMerge(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2]);

        self::assertSame(
            ['a' => 1, 'b' => 3, 'c' => 5],
            $map->merge(ImmutableMap::fromIterable(['b' => 3]), ImmutableMap::fromIterable(['c' => 5]))->toArray(),
        );
    }

    public function testFilterAndReject(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2, 'c' => 3]);

        self::assertSame(['b' => 2], $map->filter(static fn(int $value): bool => $value === 2)->toArray());
        self::assertSame(['a' => 1, 'c' => 3], $map->reject(static fn(int $value, string $key): bool => $key === 'b')->toArray());
    }

    public function testMap(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => 2]);

        self::assertSame(['a' => 'a1', 'b' => 'b2'], $map->map(static fn(int $value, string $key): string => $key . $value)->toArray());
        self::assertSame(['A' => 1, 'B' => 2], $map->mapKeys(static fn(string $key): string => strtoupper($key))->toArray());
    }

    public function testMapInto(): void
    {
        $alice = new User('alice');
        $ids = ImmutableMap::fromPairs([[$alice, 1]]);
        $names = $ids->mapInto(NamesByUser::class, static fn(int $id, User $user): string => $user->name);

        self::assertSame('alice', $names->get($alice));

        $this->expectException(InvalidElementType::class);

        $ids->mapInto(NamesByUser::class, static fn(int $id): int => $id);
    }

    public function testSort(): void
    {
        $map = ImmutableMap::fromIterable(['b' => 1, 'c' => 3, 'a' => 2]);

        self::assertSame(['a' => 2, 'b' => 1, 'c' => 3], $map->sortByKey()->toArray());
        self::assertSame(['c' => 3, 'b' => 1, 'a' => 2], $map->sortByKey(static fn(string $x, string $y): int => $y <=> $x)->toArray());
        self::assertSame(['b' => 1, 'a' => 2, 'c' => 3], $map->sortByValue()->toArray());
        self::assertSame(['c' => 3, 'a' => 2, 'b' => 1], $map->sortByValue(static fn(int $x, int $y): int => $y <=> $x)->toArray());
    }

    public function testReduceAndPredicates(): void
    {
        $map = self::numbers(['a' => 1, 'b' => 2]);

        self::assertSame('a1b2', $map->reduce(static fn(string $carry, int $value, string $key): string => $carry . $key . $value, ''));
        self::assertTrue($map->any(static fn(int $value): bool => $value === 2));
        self::assertFalse($map->any(static fn(int $value): bool => $value === 3));
        self::assertTrue($map->all(static fn(int $value): bool => $value > 0));
        self::assertFalse($map->all(static fn(int $value): bool => $value > 1));
    }

    public function testEqualsIgnoresOrder(): void
    {
        $map = ImmutableMap::fromIterable(['a' => 1, 'b' => new UserId(1)]);

        self::assertTrue($map->equals(ImmutableMap::fromIterable(['b' => new UserId(1), 'a' => 1])));
        self::assertFalse($map->equals(ImmutableMap::fromIterable(['a' => 1, 'b' => new UserId(2)])));
        self::assertFalse($map->equals(ImmutableMap::fromIterable(['a' => 1, 'c' => new UserId(1)])));
        self::assertFalse($map->equals(ImmutableMap::fromIterable(['a' => 1])));
        self::assertFalse(UsersById::empty()->equals(ImmutableMap::empty()));
    }

    /**
     * @param array<string, int> $numbers
     *
     * @return ImmutableMap<string, int>
     */
    private static function numbers(array $numbers): ImmutableMap
    {
        return new ImmutableMap($numbers);
    }
}
