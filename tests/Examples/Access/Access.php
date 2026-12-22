<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Access;

use DomainException;
use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;

enum Permission: string
{
    case ReadPost = 'post.read';
    case WritePost = 'post.write';
    case DeletePost = 'post.delete';
    case ManageUsers = 'users.manage';
}

/**
 * @extends ImmutableSet<Permission>
 */
final readonly class Permissions extends ImmutableSet
{
    protected const TYPE = Permission::class;
}

final readonly class Role implements Hashable
{
    /**
     * @param list<string> $inherits names of parent roles
     */
    public function __construct(public string $name, public Permissions $granted, public array $inherits = []) {}

    public function identity(): string
    {
        return $this->name;
    }
}

/**
 * @extends ImmutableMap<string, Role>
 */
final readonly class Roles extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = Role::class;

    /**
     */
    public static function define(Role ...$roles): self
    {
        return self::fromIterable(ImmutableList::of(...$roles)->keyBy(static fn(Role $r): string => $r->name));
    }

    /**
     * Own and inherited permissions; cycles are rejected.
     *
     * @param list<string> $visiting
     */
    public function effective(string $name, array $visiting = []): Permissions
    {
        if (\in_array($name, $visiting, true)) {
            throw new DomainException(\sprintf('Role cycle: %s.', implode(' > ', [...$visiting, $name])));
        }

        $role = $this->get($name);

        return $role->granted->union(...array_map(
            fn(string $parent): Permissions => $this->effective($parent, [...$visiting, $name]),
            $role->inherits,
        ));
    }
}

final readonly class User
{
    /**
     * @param list<string> $roles
     */
    public function __construct(public string $name, public array $roles) {}
}

final readonly class AccessControl
{
    public function __construct(private Roles $roles) {}

    public function permissionsOf(User $user): Permissions
    {
        return Permissions::empty()->union(...array_map(
            fn(string $role): Permissions => $this->roles->effective($role),
            $user->roles,
        ));
    }

    public function can(User $user, Permission ...$needed): bool
    {
        return $this->permissionsOf($user)->containsAll($needed);
    }

    /**
     * What a user lacks for an action, for an error message.
     */
    public function missing(User $user, Permission ...$needed): Permissions
    {
        return Permissions::of(...$needed)->diff($this->permissionsOf($user));
    }
}
