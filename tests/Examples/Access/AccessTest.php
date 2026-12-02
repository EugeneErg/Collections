<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Access;

use DomainException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Access.php';

#[CoversNothing]
final class AccessTest extends TestCase
{
    private AccessControl $access;

    protected function setUp(): void
    {
        $this->access = new AccessControl(Roles::define(
            new Role('reader', Permissions::of(Permission::ReadPost)),
            new Role('editor', Permissions::of(Permission::WritePost), ['reader']),
            new Role('admin', Permissions::of(Permission::DeletePost, Permission::ManageUsers), ['editor']),
        ));
    }

    public function testInheritedPermissions(): void
    {
        $admin = new User('ann', ['admin']);
        $editor = new User('bob', ['editor']);

        self::assertTrue($this->access->can($admin, Permission::ReadPost, Permission::ManageUsers));
        self::assertTrue($this->access->can($editor, Permission::ReadPost, Permission::WritePost));
        self::assertFalse($this->access->can($editor, Permission::DeletePost));
        self::assertSame([Permission::DeletePost], $this->access->missing($editor, Permission::WritePost, Permission::DeletePost)->toArray());
    }

    public function testSeveralRolesAreUnited(): void
    {
        $user = new User('cid', ['reader', 'editor']);

        self::assertCount(2, $this->access->permissionsOf($user));
    }

    public function testNoRolesNoPermissions(): void
    {
        self::assertTrue($this->access->permissionsOf(new User('dan', []))->isEmpty());
    }

    public function testCyclesAreRejected(): void
    {
        $roles = Roles::define(
            new Role('a', Permissions::empty(), ['b']),
            new Role('b', Permissions::empty(), ['a']),
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Role cycle: a > b > a.');

        $roles->effective('a');
    }

    public function testPermissionsSortForDisplay(): void
    {
        $all = $this->access->permissionsOf(new User('ann', ['admin']));

        // Sets keep insertion order; sorting goes through a list, by the enum value.
        self::assertSame(
            ['post.delete', 'post.read', 'post.write', 'users.manage'],
            $all->toList()->map(static fn(Permission $p): string => $p->value)->sort()->toArray(),
        );
    }
}
