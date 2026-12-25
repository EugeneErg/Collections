<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DomainException;
use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidSerializedData;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\SetBuilder;
use EugeneErg\Collections\Tests\Fixture\AnyId;
use EugeneErg\Collections\Tests\Fixture\OrderId;
use EugeneErg\Collections\Tests\Fixture\SmallSet;
use EugeneErg\Collections\Tests\Fixture\UntypedSet;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use EugeneErg\Collections\Tests\Fixture\UserIds;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImmutableSet::class)]
#[CoversClass(SetBuilder::class)]
#[CoversClass(UnsupportedKey::class)]
#[UsesClass(ImmutableList::class)]
#[UsesClass(Hash::class)]
#[UsesClass(InvariantGuard::class)]
#[CoversClass(Checked::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(InvalidElementType::class)]
#[UsesClass(InvalidTypeDeclaration::class)]
#[UsesClass(InvalidSerializedData::class)]
#[UsesClass(ElementNotFound::class)]
final class ImmutableSetTest extends TestCase
{
    public function testDuplicatesAreDroppedKeepingTheFirst(): void
    {
        $first = new UserId(1);
        $set = UserIds::of($first, new UserId(2), new UserId(1));

        self::assertCount(2, $set);
        self::assertSame($first, $set->toList()->first());
        self::assertSame([1, '1', 1.0, true, null], ImmutableSet::of(1, '1', 1, 1.0, true, null, null)->toArray());
        self::assertSame([1, 2], ImmutableSet::fromIterable(['a' => 1, 'b' => 2, 'c' => 1])->toArray());
        self::assertTrue(ImmutableSet::empty()->isEmpty());
        self::assertFalse(ImmutableSet::of(1)->isEmpty());
    }

    public function testIterationAndJson(): void
    {
        $set = ImmutableSet::of('a', 'b', 'a');

        self::assertSame([0 => 'a', 1 => 'b'], iterator_to_array($set));
        self::assertSame('["a","b"]', json_encode($set));
        self::assertSame(['a', 'b'], $set->toList()->toArray());
    }

    public function testTypeIsChecked(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(UserIds::class . ' element expects ' . UserId::class . ', got int.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UserIds::of(1);
    }

    public function testMissingTypeDeclaration(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);

        UntypedSet::empty();
    }

    public function testArraysCannotBeElements(): void
    {
        $this->expectException(UnsupportedKey::class);
        $this->expectExceptionMessage(ImmutableSet::class . ' cannot hold a value of type array: set elements must be int, string, float, bool, null or objects.');

        ImmutableSet::of([1]);
    }

    public function testContains(): void
    {
        $set = UserIds::of(new UserId(1), new UserId(2));

        self::assertTrue($set->contains(new UserId(1)));
        self::assertFalse($set->contains(new UserId(3)));
        self::assertFalse($set->contains(new OrderId(1)));
        self::assertFalse($set->contains([1]));
        self::assertFalse(ImmutableSet::of(1)->contains('1'));
        self::assertFalse(ImmutableSet::of(new AnyId(1))->contains(new AnyId('1')));
        self::assertTrue($set->containsAll([new UserId(2), new UserId(1)]));
        self::assertFalse($set->containsAll([new UserId(2), new UserId(3)]));
        self::assertTrue($set->containsAll([]));
        self::assertTrue($set->containsAny([new UserId(3), new UserId(2)]));
        self::assertFalse($set->containsAny([new UserId(3)]));
        self::assertFalse($set->containsAny([]));
    }

    public function testSubsetAndEquality(): void
    {
        $small = ImmutableSet::of(1, 2);
        $big = ImmutableSet::of(3, 2, 1);

        self::assertTrue($small->isSubsetOf($big));
        self::assertFalse($big->isSubsetOf($small));
        self::assertTrue(ImmutableSet::empty()->isSubsetOf($small));
        self::assertTrue($small->equals(ImmutableSet::of(2, 1)));
        self::assertFalse($small->equals($big));
        self::assertFalse($small->equals(ImmutableSet::of(1, 3)));
        self::assertFalse(UserIds::empty()->equals(ImmutableSet::empty()));
    }

    public function testWithAndWithout(): void
    {
        $set = ImmutableSet::of(1, 2);

        self::assertSame([1, 2, 3], $set->with(2, 3, 3)->toArray());
        self::assertSame([2], $set->without(1, 5)->toArray());
        self::assertSame([1, 2], $set->toArray(), 'the original is unchanged');
    }

    public function testSetOperations(): void
    {
        $a = ImmutableSet::of(1, 2, 3);

        self::assertSame([1, 2, 3, 4, 5], $a->union([3, 4], ImmutableSet::of(5, 1))->toArray());
        self::assertSame([2, 3], $a->intersect([3, 2, 9], self::generate(2, 3))->toArray());
        self::assertSame([], $a->intersect([4])->toArray());
        self::assertSame([1], $a->diff([2], ImmutableSet::of(3))->toArray());
        self::assertSame([1, 2, 3], $a->diff([[1]])->toArray(), 'unhashable values cannot be in a set');
        self::assertSame([1, 2, 3], $a->intersect()->toArray());
    }

    public function testUnionChecksTheType(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UserIds::empty()->union([1]);
    }

    public function testFilterRejectMap(): void
    {
        $set = ImmutableSet::of(1, 2, 3, 4);

        self::assertSame([2, 4], $set->filter(static fn(int $v): bool => $v % 2 === 0)->toArray());
        self::assertSame([1, 3], $set->reject(static fn(int $v): bool => $v % 2 === 0)->toArray());
        self::assertSame([1, 0], $set->map(static fn(int $v): int => $v % 2)->toArray(), 'equal results collapse');

        $ids = ImmutableSet::of(1, 2, 1)->mapInto(UserIds::class, static fn(int $v): UserId => new UserId($v));

        self::assertCount(2, $ids);
        self::assertTrue($ids->contains(new UserId(2)));
    }

    public function testFindAndPredicates(): void
    {
        $set = self::ints(1, 2, 3);

        self::assertSame(2, $set->find(static fn(int $v): bool => $v > 1));
        self::assertSame(3, $set->findOrNull(static fn(int $v): bool => $v > 2));
        self::assertNull($set->findOrNull(static fn(int $v): bool => $v > 3));
        self::assertTrue($set->any(static fn(int $v): bool => $v === 3));
        self::assertFalse($set->any(static fn(int $v): bool => $v === 4));
        self::assertTrue($set->all(static fn(int $v): bool => $v > 0));
        self::assertFalse($set->all(static fn(int $v): bool => $v > 1));
        self::assertSame(6, $set->reduce(static fn(int $sum, int $v): int => $sum + $v, 0));

        $this->expectException(ElementNotFound::class);

        $set->find(static fn(int $v): bool => $v > 3);
    }

    public function testInvariants(): void
    {
        self::assertCount(3, SmallSet::of(1, 2, 3, 3));
        self::assertCount(3, SmallSet::of(1, 2, 3)->with(1));

        $this->expectException(DomainException::class);

        SmallSet::of(1, 2, 3)->with(4);
    }

    public function testInvariantsOnCreation(): void
    {
        $this->expectException(DomainException::class);

        new SmallSet([1, 2, 3, 4]);
    }

    public function testBuilder(): void
    {
        $builder = UserIds::builder()->add(new UserId(1), new UserId(1))->addAll([new UserId(2)]);

        self::assertCount(2, $builder);
        self::assertTrue($builder->build()->contains(new UserId(2)));
        self::assertCount(3, $builder->add(new UserId(3))->build(), 'usable after build()');
    }

    public function testBuilderKeepsTheFirstOfEqualElements(): void
    {
        $first = new UserId(1);
        $set = UserIds::builder()->add($first)->add(new UserId(1))->addAll([new UserId(1)])->build();

        self::assertCount(1, $set);
        self::assertSame([$first], $set->toArray());
        self::assertSame([$first], UserIds::builder()->add($first, new UserId(1))->build()->toArray());
    }

    public function testBuilderAddsNothingFromARejectedBatch(): void
    {
        $builder = UserIds::builder()->add(new UserId(1));

        try {
            /** @phpstan-ignore argument.type (the runtime check is what is tested) */
            $builder->addAll([new UserId(2), 'x']);
            self::fail('No exception.');
        } catch (InvalidElementType) {
        }

        self::assertCount(1, $builder);
    }

    public function testBuilderChecksType(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UserIds::builder()->add(1);
    }

    public function testBuilderChecksInvariants(): void
    {
        $this->expectException(DomainException::class);

        SmallSet::builder()->add(1, 2, 3, 4)->build();
    }

    public function testSerialization(): void
    {
        $set = UserIds::of(new UserId(1), new UserId(2));

        self::assertSame(['elements' => $set->toArray()], $set->__serialize());

        $restored = unserialize(serialize($set));

        self::assertInstanceOf(UserIds::class, $restored);
        self::assertTrue($restored->equals($set));
    }

    public function testTamperedSerializationIsRejected(): void
    {
        $this->expectException(InvalidElementType::class);

        unserialize(str_replace('i:1;', 's:1:"x";', serialize(SmallSet::of(1))));
    }

    public function testSerializationWithoutElements(): void
    {
        $this->expectException(InvalidSerializedData::class);
        $this->expectExceptionMessage('Serialized ' . SmallSet::class . ' has no "elements" array.');

        unserialize(\sprintf('O:%d:"%s":0:{}', \strlen(SmallSet::class), SmallSet::class));
    }

    public function testSerializationChecksInvariants(): void
    {
        $this->expectException(DomainException::class);

        unserialize(\sprintf('O:%d:"%s":1:{s:8:"elements";a:4:{i:0;i:1;i:1;i:2;i:2;i:3;i:3;i:4;}}', \strlen(SmallSet::class), SmallSet::class));
    }

    public function testObjectsByInstance(): void
    {
        $user = new User();

        self::assertCount(2, ImmutableSet::of($user, $user, new User()));
    }

    /**
     * @return ImmutableSet<int>
     */
    private static function ints(int ...$values): ImmutableSet
    {
        return new ImmutableSet($values);
    }

    /**
     * @template T
     *
     * @param T ...$values
     *
     * @return Generator<T>
     */
    private static function generate(mixed ...$values): Generator
    {
        foreach ($values as $key => $value) {
            yield $key => $value;
        }
    }
}
