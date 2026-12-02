<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Team;

use EugeneErg\Collections\Exception\NotComparable;
use EugeneErg\Collections\StringList;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Team.php';

#[CoversNothing]
final class TeamTest extends TestCase
{
    private Members $members;

    protected function setUp(): void
    {
        $this->members = Members::of(
            new Member(new Email('Ann@example.com'), 'Ann', [Role::Admin, Role::Editor]),
            new Member(new Email('bob@example.com'), 'Bob', [Role::Editor]),
            new Member(new Email('cid@example.com'), 'Cid', [Role::Viewer], active: false),
        );
    }

    public function testFilteringByRole(): void
    {
        $editors = $this->members->withRole(Role::Editor)->active();

        self::assertSame(['Ann', 'Bob'], $editors->map(static fn(Member $m): string => $m->name)->toArray());
    }

    public function testLookupByCaseInsensitiveEmail(): void
    {
        self::assertSame('Ann', $this->members->byEmail()->get(new Email('ann@EXAMPLE.com'))->name);
    }

    public function testCountByRole(): void
    {
        $counts = $this->members->countByRole();

        self::assertSame(2, $counts->get(Role::Editor));
        self::assertSame(1, $counts->get(Role::Admin));
    }

    public function testNamesForAGreeting(): void
    {
        // map() gives ImmutableList<string>; mapInto() gives a StringList with join().
        $names = $this->members->active()->mapInto(StringList::class, static fn(Member $m): string => $m->name);

        self::assertSame('Ann, Bob', $names->join(', '));
    }

    public function testSortingEnumsByTheirValue(): void
    {
        $roles = $this->members->flatMap(static fn(Member $m): array => $m->roles)->unique();

        self::assertSame([Role::Admin, Role::Editor, Role::Viewer], $roles->sortBy(static fn(Role $role): string => $role->value)->toArray());

        // <=> has no order for enum cases, so natural sorting refuses instead of returning garbage.
        $this->expectException(NotComparable::class);

        $roles->sort();
    }
}
