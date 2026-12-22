<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DateTimeImmutable;
use EugeneErg\Collections\Exception\NotComparable;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Tests\Fixture\Status;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Type\BuiltinType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NaturalOrder::class)]
#[CoversClass(NotComparable::class)]
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
#[UsesClass(BuiltinType::class)]
final class NaturalOrderTest extends TestCase
{
    public function testEnumsCannotBeSortedNaturally(): void
    {
        $this->expectException(NotComparable::class);
        $this->expectExceptionMessage(ImmutableList::class . '::sort() orders values with <=>, which has no meaningful order for ' . Status::class . '. Use sortBy()');

        ImmutableList::of(Status::Blocked, Status::Active)->sort();
    }

    public function testPlainObjectsCannotBeSortedNaturally(): void
    {
        $this->expectException(NotComparable::class);

        ImmutableList::of(new User('b'), new User('a'))->sort();
    }

    public function testDatesSortNaturally(): void
    {
        $early = new DateTimeImmutable('2020-01-01');
        $late = new DateTimeImmutable('2021-01-01');

        self::assertSame([$early, $late], ImmutableList::of($late, $early)->sort()->toArray());
    }

    public function testSortByEnumKeyFails(): void
    {
        $this->expectException(NotComparable::class);
        $this->expectExceptionMessage('::sortBy() orders values with <=>');

        ImmutableList::of(Status::Blocked, Status::Active)->sortBy(static fn(Status $status): Status => $status);
    }

    public function testSortByEnumValueWorks(): void
    {
        self::assertSame(
            [Status::Active, Status::Blocked],
            ImmutableList::of(Status::Blocked, Status::Active)->sortBy(static fn(Status $status): string => $status->value)->toArray(),
        );
    }

    public function testMultiKeySortWithArrays(): void
    {
        $users = ImmutableList::of(['smith', 'bob'], ['adams', 'zoe'], ['smith', 'ann']);

        self::assertSame(
            [['adams', 'zoe'], ['smith', 'ann'], ['smith', 'bob']],
            $users->sortBy(static fn(array $name): array => [$name[0], $name[1]])->toArray(),
        );
    }

    public function testArrayKeysAreCheckedInside(): void
    {
        $this->expectException(NotComparable::class);

        ImmutableList::of(1, 2)->sortBy(static fn(int $value): array => [$value, Status::Active]);
    }

    public function testMapSortByObjectKeyNeedsAComparator(): void
    {
        $a = new User('a');
        $b = new User('b');
        $map = ImmutableMap::fromPairs([[$b, 2], [$a, 1]]);

        self::assertSame([$a, $b], $map->sortByKey(static fn(User $x, User $y): int => $x->name <=> $y->name)->keys()->toArray());

        $this->expectException(NotComparable::class);
        $this->expectExceptionMessage('::sortByKey() orders values with <=>');

        $map->sortByKey();
    }

    public function testMapSortByKeyChecksOnlyKeys(): void
    {
        $user = new User('a');

        self::assertSame(['a' => $user, 'b' => $user], ImmutableMap::fromIterable(['b' => $user, 'a' => $user])->sortByKey()->toArray());
    }

    public function testMapSortByValueChecksOnlyValues(): void
    {
        $a = new User('a');
        $b = new User('b');

        self::assertSame([$a, $b], ImmutableMap::fromPairs([[$b, 2], [$a, 1]])->sortByValue()->keys()->toArray());
    }

    public function testMapSortByEnumValueNeedsAComparator(): void
    {
        $map = ImmutableMap::fromIterable(['a' => Status::Blocked, 'b' => Status::Active]);

        $this->expectException(NotComparable::class);
        $this->expectExceptionMessage('::sortByValue() orders values with <=>');

        $map->sortByValue();
    }
}
