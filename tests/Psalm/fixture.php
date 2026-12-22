<?php

declare(strict_types=1);

// Psalm must analyse typical library usage without errors and infer these exact types.
// Psalm does not compare TYPE with @extends (PHPStan does, via extension.neon); the runtime check covers it.

namespace EugeneErg\Collections\Tests\Psalm;

use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\IntList;

final class User
{
    public function __construct(public string $name = '') {}
}

final class Cat {}

final class Dog {}

/** @extends ImmutableList<User> */
final readonly class Users extends ImmutableList
{
    protected const TYPE = User::class;
}

/** @extends ImmutableList<Cat|Dog> */
final readonly class Pets extends ImmutableList
{
    protected const TYPE = [Cat::class, Dog::class];
}

/** @extends ImmutableList<int|string> */
final readonly class Keys extends ImmutableList
{
    protected const TYPE = ['int', 'string'];
}

/** @extends ImmutableMap<string, User> */
final readonly class UsersByName extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = User::class;
}

/** @extends ImmutableSet<User> */
final readonly class UserSet extends ImmutableSet
{
    protected const TYPE = User::class;
}

function sets(UserSet $set, User $user): void
{
    $union = $set->union([$user]);
    /** @psalm-check-type $union = UserSet */

    $built = UserSet::builder()->add($user)->build();
    /** @psalm-check-type-exact $built = UserSet */

    foreach ($set as $each) {
        /** @psalm-check-type-exact $each = User */
    }
}

function usage(Users $users, User $user, IntList $ints, UsersByName $byName, Pets $pets, Keys $keys): void
{
    $first = $users->first();
    /** @psalm-check-type-exact $first = User */

    $maybe = $users->firstOrNull();
    /** @psalm-check-type-exact $maybe = User|null */

    $built = Users::builder()->add($user)->build();
    /** @psalm-check-type-exact $built = Users */

    foreach ($users as $index => $each) {
        /** @psalm-check-type-exact $index = int */
        /** @psalm-check-type-exact $each = User */
    }

    $sum = $ints->sum();
    /** @psalm-check-type-exact $sum = float|int */

    $found = $byName->get('alice');
    /** @psalm-check-type-exact $found = User */

    $pet = $pets->first();
    /** @psalm-check-type-exact $pet = Cat|Dog */

    $byName = $users->foldBy(static fn(User $u): string => $u->name, 0, static fn(int $n, User $u): int => $n + 1);
    /** @psalm-check-type-exact $byName = ImmutableMap<string, int> */

    $key = $keys->first();
    /** @psalm-check-type-exact $key = int|string */

    $hydrated = Hydrator::hydrate(Users::class, [], static fn(mixed $raw): mixed => $raw);
    /** @psalm-check-type-exact $hydrated = Users */

    $lazy = $users->lazy()->filter(static fn(User $user): bool => true)->take(3)->into(Users::class);
    /** @psalm-check-type-exact $lazy = Users */
}
