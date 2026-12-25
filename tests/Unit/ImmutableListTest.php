<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\MapBuilder;
use EugeneErg\Collections\Tests\Fixture\Cat;
use EugeneErg\Collections\Tests\Fixture\Dog;
use EugeneErg\Collections\Tests\Fixture\EmptyOrder;
use EugeneErg\Collections\Tests\Fixture\OptionalUsers;
use EugeneErg\Collections\Tests\Fixture\Order;
use EugeneErg\Collections\Tests\Fixture\OrderLines;
use EugeneErg\Collections\Tests\Fixture\Pets;
use EugeneErg\Collections\Tests\Fixture\PositiveInts;
use EugeneErg\Collections\Tests\Fixture\Status;
use EugeneErg\Collections\Tests\Fixture\Statuses;
use EugeneErg\Collections\Tests\Fixture\Untyped;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use EugeneErg\Collections\Tests\Fixture\Users;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\UnionType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

#[CoversClass(ImmutableList::class)]
#[UsesClass(ImmutableMap::class)]
#[UsesClass(Hash::class)]
#[UsesClass(DeclaredType::class)]
#[CoversClass(InvalidElementType::class)]
#[CoversClass(ElementNotFound::class)]
#[UsesClass(InvalidTypeDeclaration::class)]
#[CoversClass(UnsupportedKey::class)]
#[CoversClass(Pairs::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(UnionType::class)]
#[UsesClass(CallbackType::class)]
#[UsesClass(InvariantGuard::class)]
#[CoversClass(Checked::class)]
#[UsesClass(IntList::class)]
#[UsesClass(NaturalOrder::class)]
#[UsesClass(ImmutableSet::class)]
#[UsesClass(MapBuilder::class)]
final class ImmutableListTest extends TestCase
{
    public function testKeysOfAGeneratorAreDropped(): void
    {
        $repeated = static function (): Generator {
            yield 'key' => 1;
            yield 'key' => 2;
        };

        self::assertSame([1, 2], IntList::fromIterable($repeated())->toArray());
    }

    public function testCreationDiscardsKeys(): void
    {
        self::assertSame([1, 2], (new ImmutableList(['a' => 1, 'b' => 2]))->toArray());
        self::assertSame([1, 2], ImmutableList::of(1, 2)->toArray());
        self::assertSame([1, 2], ImmutableList::fromIterable(self::generate(1, 2))->toArray());
        self::assertSame([], ImmutableList::empty()->toArray());
    }

    public function testBaseListAcceptsAnything(): void
    {
        $values = [1, 'a', null, [1], new User()];

        self::assertSame($values, (new ImmutableList($values))->toArray());
    }

    public function testDomainListAcceptsItsType(): void
    {
        $alice = new User('alice');

        self::assertSame([$alice], Users::of($alice)->toArray());
        self::assertCount(2, Pets::of(new Cat(), new Dog()));
        self::assertSame([null, $alice], OptionalUsers::of(null, $alice)->toArray());
        self::assertSame([Status::Active], Statuses::of(Status::Active)->toArray());
    }

    public function testDomainListRejectsOtherTypesWithPosition(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(Users::class . '[1] expects ' . User::class . ', got ' . Order::class . '.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        new Users([new User(), new Order()]);
    }

    public function testUnionRejectsOtherTypes(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage('expects ' . Cat::class . '|' . Dog::class . ', got int.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        new Pets([new Cat(), 1]);
    }

    public function testOperationsKeepCheckingType(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        Users::of(new User())->append(new Order());
    }

    public function testMissingTypeDeclarationFails(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);
        $this->expectExceptionMessage(Untyped::class . ' must declare its element type in the TYPE constant');

        Untyped::empty();
    }

    public function testElementTypeOverride(): void
    {
        self::assertSame([1, 2], PositiveInts::of(1, 2)->toArray());

        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage('expects positive-int, got int.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        PositiveInts::of(1, 0);
    }

    public function testInvariantsAreCheckedOnCreation(): void
    {
        $this->expectException(EmptyOrder::class);

        new OrderLines([]);
    }

    public function testInvariantsAreCheckedOnEveryNewInstance(): void
    {
        $lines = OrderLines::of(new Order('a'), new Order('b'));

        self::assertCount(1, $lines->filter(static fn(Order $order): bool => $order->name === 'a'));

        $this->expectException(EmptyOrder::class);

        $lines->filter(static fn(): bool => false);
    }

    public function testCountableAndIterable(): void
    {
        $list = ImmutableList::of('a', 'b');

        self::assertCount(2, $list);
        self::assertFalse($list->isEmpty());
        self::assertTrue(ImmutableList::empty()->isEmpty());
        self::assertSame(['a', 'b'], $list->getIterator()->getArrayCopy());
        self::assertSame([0 => 'a', 1 => 'b'], iterator_to_array($list));
        self::assertSame('["a","b"]', json_encode($list));
    }

    public function testAccessByIndex(): void
    {
        $list = ImmutableList::of('a', 'b', 'c');

        self::assertSame('b', $list->get(1));
        self::assertSame('c', $list->getOrNull(2));
        self::assertNull($list->getOrNull(3));
        self::assertNull($list->getOrNull(-1));
        self::assertSame('a', $list->first());
        self::assertSame('a', $list->firstOrNull());
        self::assertSame('c', $list->last());
        self::assertSame('c', $list->lastOrNull());
    }

    public function testGetOutOfRange(): void
    {
        $this->expectException(ElementNotFound::class);
        $this->expectExceptionMessage(ImmutableList::class . ' has no index 2 (count: 2).');

        ImmutableList::of(1, 2)->get(2);
    }

    public function testFirstOnEmpty(): void
    {
        self::assertNull(ImmutableList::empty()->firstOrNull());
        $this->expectException(ElementNotFound::class);

        ImmutableList::empty()->first();
    }

    public function testLastOnEmpty(): void
    {
        self::assertNull(ImmutableList::empty()->lastOrNull());
        $this->expectException(ElementNotFound::class);
        $this->expectExceptionMessage(ImmutableList::class . ' is empty.');

        ImmutableList::empty()->last();
    }

    public function testContainsIsStrictAndUsesHashable(): void
    {
        $list = ImmutableList::of(1, '2', new UserId(7));

        self::assertTrue($list->contains(1));
        self::assertFalse($list->contains('1'));
        self::assertTrue($list->contains('2'));
        self::assertTrue($list->contains(new UserId(7)));
        self::assertFalse($list->contains(new UserId(8)));
        self::assertSame(2, $list->indexOf(new UserId(7)));
        self::assertNull($list->indexOf(2));
    }

    public function testFind(): void
    {
        $list = self::ints(1, 2, 3, 4);

        self::assertSame(2, $list->find(static fn(int $value): bool => $value % 2 === 0));
        self::assertSame(3, $list->findOrNull(static fn(int $value, int $index): bool => $index === 2));
        self::assertNull($list->findOrNull(static fn(int $value): bool => $value > 10));

        $this->expectException(ElementNotFound::class);

        $list->find(static fn(int $value): bool => $value > 10);
    }

    public function testPredicates(): void
    {
        $list = self::ints(1, 2, 3);

        self::assertTrue($list->any(static fn(int $value): bool => $value > 2));
        self::assertFalse($list->any(static fn(int $value): bool => $value > 3));
        self::assertTrue($list->all(static fn(int $value): bool => $value > 0));
        self::assertFalse($list->all(static fn(int $value): bool => $value > 1));
        self::assertTrue($list->none(static fn(int $value): bool => $value > 3));
        self::assertFalse($list->none(static fn(int $value): bool => $value > 2));
        self::assertTrue(ImmutableList::empty()->all(static fn(): bool => false));
    }

    public function testReduce(): void
    {
        self::assertSame(
            '0:a1:b',
            ImmutableList::of('a', 'b')->reduce(static fn(string $carry, string $value, int $index): string => $carry . $index . ':' . $value, ''),
        );
    }

    public function testEquals(): void
    {
        $list = ImmutableList::of(1, new UserId(1));

        self::assertTrue($list->equals(ImmutableList::of(1, new UserId(1))));
        self::assertFalse($list->equals(ImmutableList::of(1, new UserId(2))));
        self::assertFalse($list->equals(ImmutableList::of(1)));
        self::assertFalse(Users::empty()->equals(ImmutableList::empty()));
    }

    public function testFilterAndReject(): void
    {
        $list = ImmutableList::of(1, 2, 3, 4);

        self::assertSame([2, 4], $list->filter(static fn(int $value): bool => $value % 2 === 0)->toArray());
        self::assertSame([1, 3], $list->reject(static fn(int $value): bool => $value % 2 === 0)->toArray());
        self::assertSame([1], $list->filter(static fn(int $value, int $index): bool => $index === 0)->toArray());
    }

    public function testOperationsReturnTheSameClass(): void
    {
        $users = self::upcast(Users::of(new User('a'), new User('b')));

        self::assertSame(Users::class, ($users->filter(static fn(): bool => true))::class);
        self::assertSame(Users::class, ($users->reverse())::class);
        self::assertSame(Users::class, ($users->slice(1))::class);
        self::assertSame(Users::class, ($users->sortBy(static fn(User $user): string => $user->name))::class);
    }

    public function testMapReturnsUntypedList(): void
    {
        $names = Users::of(new User('a'), new User('b'))->map(static fn(User $user, int $index): string => $index . $user->name);

        self::assertSame(ImmutableList::class, $names::class);
        self::assertSame(['0a', '1b'], $names->toArray());
    }

    public function testMapIntoChecksTheTargetType(): void
    {
        $users = ImmutableList::of('a', 'b')->mapInto(Users::class, static fn(string $name): User => new User($name));

        self::assertSame('b', $users->get(1)->name);

        $this->expectException(InvalidElementType::class);

        ImmutableList::of('a')->mapInto(Users::class, static fn(string $name): Order => new Order($name));
    }

    public function testFlatMap(): void
    {
        self::assertSame(
            [1, 1, 2, 2],
            ImmutableList::of(1, 2)->flatMap(static fn(int $value): Generator => self::generate($value, $value))->toArray(),
        );
    }

    public function testSort(): void
    {
        $list = ImmutableList::of(3, 1, 2);

        self::assertSame([1, 2, 3], $list->sort()->toArray());
        self::assertSame([3, 2, 1], $list->sort(descending: true)->toArray());
        self::assertSame([3, 2, 1], $list->sortWith(static fn(int $a, int $b): int => $b <=> $a)->toArray());
    }

    public function testSortByIsStable(): void
    {
        $list = ImmutableList::of(['b', 1], ['a', 2], ['b', 0], ['a', 1]);

        self::assertSame(
            [['a', 2], ['a', 1], ['b', 1], ['b', 0]],
            $list->sortBy(static fn(array $pair): string => $pair[0])->toArray(),
        );
        self::assertSame(
            [['b', 1], ['b', 0], ['a', 2], ['a', 1]],
            $list->sortBy(static fn(array $pair): string => $pair[0], descending: true)->toArray(),
        );
    }

    public function testSlicing(): void
    {
        $list = ImmutableList::of(1, 2, 3, 4);

        self::assertSame([4, 3, 2, 1], $list->reverse()->toArray());
        self::assertSame([2, 3], $list->slice(1, 2)->toArray());
        self::assertSame([3, 4], $list->slice(2)->toArray());
        self::assertSame([1, 2], $list->take(2)->toArray());
        self::assertSame([3, 4], $list->drop(2)->toArray());
    }

    public function testUnique(): void
    {
        $user = new User();
        $list = ImmutableList::of(1, '1', 1, 1.0, true, null, null, $user, $user, new UserId(1), new UserId(1), [1], [1], [2]);

        self::assertSame(
            [1, '1', 1.0, true, null, $user, 1, [1], [2]],
            $list->unique()->map(static fn(mixed $value): mixed => $value instanceof UserId ? $value->value : $value)->toArray(),
        );
    }

    public function testUniqueKeepsTheFirstEqualHashable(): void
    {
        $first = new UserId(1);

        self::assertSame([$first], ImmutableList::of($first, new UserId(1))->unique()->toArray());
    }

    public function testUniqueDoesNotConfuseUnhashableWithIntegers(): void
    {
        self::assertSame([[1], 0, 1], ImmutableList::of([1], 0, 1, [1])->unique()->toArray());
    }

    public function testFindIndex(): void
    {
        $list = self::ints(5, 6, 7);

        self::assertSame(1, $list->findIndex(static fn(int $value): bool => $value > 5));
        self::assertSame(2, $list->findIndex(static fn(int $value, int $index): bool => $index === 2));
        self::assertNull($list->findIndex(static fn(int $value): bool => $value > 7));
    }

    public function testUniqueBy(): void
    {
        $alice = new User('alice');
        $users = Users::of($alice, new User('bob'), new User('alice'));

        self::assertSame([$alice, $users->get(1)], $users->uniqueBy(static fn(User $user): string => $user->name)->toArray());
        self::assertCount(2, $users->uniqueBy(static fn(User $user): UserId => new UserId(\strlen($user->name))));
    }

    public function testUniqueByUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableList::of(1)->uniqueBy(static fn(int $value): array => [$value]);
    }

    public function testCountBy(): void
    {
        $counts = self::ints(1, 2, 3, 4, 5)->countBy(static fn(int $value): string => $value % 2 === 0 ? 'even' : 'odd');

        self::assertSame(['odd' => 3, 'even' => 2], $counts->toArray());
        self::assertSame(['a' => 1, 'b' => 1], ImmutableList::of('x', 'y')->countBy(static fn(string $v, int $i): string => $i === 0 ? 'a' : 'b')->toArray());
    }

    public function testCountByKeepsTheFirstEqualKey(): void
    {
        $first = new UserId(1);
        $counts = ImmutableList::of('a', 'b')->countBy(static fn(string $value): UserId => $value === 'a' ? $first : new UserId(1));

        self::assertSame([$first], $counts->keys()->toArray());
        self::assertSame(2, $counts->get($first));
    }

    public function testCountByUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableList::of(1)->countBy(static fn(int $value): array => [$value]);
    }

    public function testFoldBy(): void
    {
        $totals = self::ints(1, 2, 3, 4, 5)->foldBy(
            static fn(int $value): string => $value % 2 === 0 ? 'even' : 'odd',
            0,
            static fn(int $sum, int $value): int => $sum + $value,
        );

        self::assertSame(['odd' => 9, 'even' => 6], $totals->toArray());
        self::assertSame(
            ['a' => 'a:0,1', 'b' => 'b:2'],
            ImmutableList::of('x', 'y', 'z')->foldBy(
                static fn(string $v, int $i): string => $i < 2 ? 'a' : 'b',
                '',
                static fn(string $acc, string $v, int $i): string => ($acc === '' ? ($i < 2 ? 'a:' : 'b:') : $acc . ',') . $i,
            )->toArray(),
            'initial value per key, index passed',
        );
        self::assertSame([], ImmutableList::empty()->foldBy(static fn(): string => 'k', 0, static fn(int $n): int => $n + 1)->toArray());
    }

    public function testFoldByKeepsTheFirstEqualKey(): void
    {
        $first = new UserId(1);
        $totals = ImmutableList::of('a', 'b')->foldBy(static fn(string $value): UserId => $value === 'a' ? $first : new UserId(1), 0, static fn(int $n): int => $n + 1);

        self::assertSame([$first], $totals->keys()->toArray());
        self::assertSame(2, $totals->get($first));
    }

    public function testFoldByUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableList::of(1)->foldBy(static fn(int $value): array => [$value], 0, static fn(int $n): int => $n);
    }

    public function testToSet(): void
    {
        self::assertSame([1, 2], ImmutableList::of(1, 2, 1)->toSet()->toArray());
    }

    public function testAdding(): void
    {
        $list = ImmutableList::of(2, 3);

        self::assertSame([2, 3, 4, 5], $list->append(4, 5)->toArray());
        self::assertSame([2, 3, 4, 5], $list->appendAll(self::generate(4, 5))->toArray());
        self::assertSame([0, 1, 2, 3], $list->prepend(0, 1)->toArray());
        self::assertSame([2, 9, 9, 3], $list->insert(1, 9, 9)->toArray());
        self::assertSame([2, 3, 9], $list->insert(2, 9)->toArray());
        self::assertSame([9, 2, 3], $list->insert(0, 9)->toArray());
        self::assertSame([1, 9, 2, 3], ImmutableList::of(1, 2, 3)->insert(1, 9)->toArray());
        self::assertSame([2, 3, 4, 5, 6, 7], $list->concat([4, 5], self::generate(6, 7))->toArray());
        self::assertSame([2, 3], $list->toArray(), 'the original is unchanged');
    }

    public function testInsertOutOfRange(): void
    {
        $this->expectException(ElementNotFound::class);

        ImmutableList::of(1)->insert(2, 9);
    }

    public function testInsertNegative(): void
    {
        $this->expectException(ElementNotFound::class);

        ImmutableList::of(1)->insert(-1, 9);
    }

    public function testReplaceAndRemove(): void
    {
        $list = ImmutableList::of(1, 2, 3);

        self::assertSame([1, 9, 3], $list->replace(1, 9)->toArray());
        self::assertSame([1, 3], $list->remove(1)->toArray());
    }

    public function testReplaceOutOfRange(): void
    {
        $this->expectException(ElementNotFound::class);

        ImmutableList::of(1)->replace(1, 9);
    }

    public function testRemoveOutOfRange(): void
    {
        $this->expectException(ElementNotFound::class);

        ImmutableList::of(1)->remove(1);
    }

    public function testChunkAndPartition(): void
    {
        $users = Users::of(new User('a'), new User('b'), new User('c'));
        $chunks = $users->chunk(2);

        self::assertCount(2, $chunks);
        self::assertContainsOnlyInstancesOf(Users::class, $chunks);
        self::assertCount(1, $chunks[1]);

        [$a, $rest] = $users->partition(static fn(User $user): bool => $user->name === 'a');

        self::assertSame(['a'], $a->map(static fn(User $user): string => $user->name)->toArray());
        self::assertSame(['b', 'c'], $rest->map(static fn(User $user): string => $user->name)->toArray());
    }

    public function testGroupBy(): void
    {
        $groups = ImmutableList::of(1, 2, 3, 4, 5)->groupBy(static fn(int $value): bool => $value % 2 === 0);

        self::assertSame([false, true], $groups->keys()->toArray());
        self::assertSame([1, 3, 5], $groups->get(false)->toArray());
        self::assertSame([2, 4], $groups->get(true)->toArray());
    }

    public function testGroupByObjectKeys(): void
    {
        $users = self::upcast(Users::of(new User('a'), new User('b'), new User('c')));
        $groups = $users->groupBy(static fn(User $user, int $index): UserId => new UserId($index % 2));

        self::assertCount(2, $groups);
        self::assertSame(Users::class, ($groups->get(new UserId(0)))::class);
        self::assertCount(2, $groups->get(new UserId(0)));
    }

    public function testGroupByKeepsTheFirstEqualKey(): void
    {
        $first = new UserId(1);
        $groups = ImmutableList::of('a', 'b')->groupBy(static fn(string $value): UserId => $value === 'a' ? $first : new UserId(1));

        self::assertSame([$first], $groups->keys()->toArray());
        self::assertSame(['a', 'b'], $groups->get($first)->toArray());
    }

    public function testGroupByUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableList::of(1)->groupBy(static fn(int $value): array => [$value]);
    }

    public function testKeyBy(): void
    {
        $map = ImmutableList::of('a', 'bb', 'cc')->keyBy(static fn(string $value): int => \strlen($value));

        self::assertSame([1 => 'a', 2 => 'cc'], $map->toArray());
    }

    public function testZipStopsAtTheShorterSide(): void
    {
        self::assertSame([[1, 'a'], [2, 'b']], ImmutableList::of(1, 2, 3)->zip(['a', 'b'])->toArray());
        self::assertSame([[1, 'a']], ImmutableList::of(1)->zip(self::generate('a', 'b'))->toArray());
        self::assertSame([[1, 0], [2, 1]], ImmutableList::of(1, 2)->zip(self::naturals())->toArray(), 'stops on an infinite iterable');
    }

    public function testShuffleIsDeterministicWithASeededRandomizer(): void
    {
        $list = ImmutableList::of(1, 2, 3, 4, 5);

        $a = $list->shuffle(new Randomizer(new Mt19937(42)))->toArray();
        $b = $list->shuffle(new Randomizer(new Mt19937(42)))->toArray();

        self::assertSame($a, $b);
        self::assertEqualsCanonicalizing([1, 2, 3, 4, 5], $a);
        self::assertCount(5, $list->shuffle());
    }

    /**
     * Hides the concrete class from PHPStan, so runtime class assertions are meaningful.
     *
     * @template T
     *
     * @param ImmutableList<T> $list
     *
     * @return ImmutableList<T>
     */
    private static function upcast(ImmutableList $list): ImmutableList
    {
        return $list;
    }

    /**
     * @return Generator<int, int>
     */
    private static function naturals(): Generator
    {
        for ($i = 0; ; ++$i) {
            yield $i;
        }
    }

    /**
     * @return ImmutableList<int>
     */
    private static function ints(int ...$values): ImmutableList
    {
        return new ImmutableList($values);
    }

    /**
     * @template T
     *
     * @param T ...$values
     *
     * @return Generator<int, T>
     */
    private static function generate(mixed ...$values): Generator
    {
        foreach ($values as $value) {
            yield $value;
        }
    }
}
