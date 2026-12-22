<?php

declare(strict_types=1);

// Every assertType() here must hold; PHPStan reports a failed assertion as an error.

namespace EugeneErg\Collections\Tests\PHPStan\Fixtures\Inference;

use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\LazyList;

use function PHPStan\Testing\assertType;

final class User
{
    public string $name = '';
}

/** @extends ImmutableList<User> */
final readonly class Users extends ImmutableList
{
    protected const TYPE = User::class;
}

function inference(Users $users, IntList $ints, int $n): void
{
    assertType(Users::class . '', Users::of(new User()));
    assertType('EugeneErg\Collections\ImmutableList<int>', ImmutableList::of($n, $n));
    assertType('EugeneErg\Collections\ImmutableList<1|2>', new ImmutableList([1, 2]));
    assertType(User::class, $users->first());
    assertType(User::class . '|null', $users->firstOrNull());
    assertType(Users::class, Hydrator::hydrate(Users::class, [], static fn(mixed $raw): mixed => $raw));
    assertType(IntList::class, Hydrator::hydrate(IntList::class, [1]));
    assertType(CollectionShape::class, Users::shape());
    assertType(User::class, $users->get(0));
    assertType('list<' . User::class . '>', $users->toArray());

    foreach ($users as $index => $user) {
        assertType('int', $index);
        assertType(User::class, $user);
    }

    assertType(Users::class, $users->filter(static fn(User $user): bool => $user->name !== ''));
    assertType(Users::class, $users->sortBy(static fn(User $user): string => $user->name));
    assertType('EugeneErg\Collections\ImmutableList<string>', $users->map(static fn(User $user): string => $user->name));
    assertType(Users::class, ImmutableList::of('a')->mapInto(Users::class, static fn(string $name): User => new User()));
    assertType('list<' . Users::class . '>', $users->chunk(2));
    assertType('array{' . Users::class . ', ' . Users::class . '}', $users->partition(static fn(): bool => true));
    assertType('EugeneErg\Collections\ImmutableMap<string, ' . Users::class . '>', $users->groupBy(static fn(User $user): string => $user->name));
    assertType('EugeneErg\Collections\ImmutableMap<string, ' . User::class . '>', $users->keyBy(static fn(User $user): string => $user->name));
    assertType('EugeneErg\Collections\ImmutableList<array{' . User::class . ', 1|2}>', $users->zip([1, 2]));
    assertType('string', $users->reduce(static fn(string $carry, User $user): string => $carry . $user->name, ''));

    assertType('float|int', $ints->sum());
    assertType('int', $ints->max());

    $map = ImmutableMap::fromPairs([[new User(), $n]]);
    assertType('EugeneErg\Collections\ImmutableMap<' . User::class . ', int>', $map);
    assertType('int', $map->get(new User()));
    assertType('EugeneErg\Collections\ImmutableList<' . User::class . '>', $map->keys());
    assertType('EugeneErg\Collections\ImmutableMap<' . User::class . ', string>', $map->map(static fn(int $value, User $user): string => $user->name));

    foreach ($map as $key => $value) {
        assertType(User::class, $key);
        assertType('int', $value);
    }
}

function builders(User $user, int $n): void
{
    assertType('EugeneErg\\Collections\\ListBuilder<' . User::class . ', ' . Users::class . '>', Users::builder());
    assertType(Users::class, Users::builder()->add($user)->build());
    Users::builder()->add($n); // error: argument.type
}

/** @extends ImmutableSet<User> */
final readonly class UserSet extends ImmutableSet
{
    protected const TYPE = User::class;
}

function sets(UserSet $set, Users $users, User $user): void
{
    assertType(UserSet::class, UserSet::of($user));
    assertType(UserSet::class, $set->union([$user])->intersect($set)->diff([]));
    assertType(UserSet::class, UserSet::builder()->add($user)->build());
    assertType('EugeneErg\\Collections\\ImmutableSet<string>', $set->map(static fn(User $u): string => $u->name));
    assertType('EugeneErg\\Collections\\ImmutableSet<' . User::class . '>', $users->toSet());
    assertType('EugeneErg\\Collections\\ImmutableMap<string, int<1, max>>', $users->countBy(static fn(User $u): string => $u->name));
    assertType('int<0, max>|null', $users->findIndex(static fn(User $u): bool => true));
    assertType('EugeneErg\\Collections\\ImmutableMap<string, int>', $users->foldBy(static fn(User $u): string => $u->name, 0, static fn(int $n, User $u): int => $n + 1));
    assertType('EugeneErg\\Collections\\MapBuilder<mixed, mixed, EugeneErg\\Collections\\ImmutableMap>', ImmutableMap::builder()->putMerged('a', 1, static fn(int $old, int $new): int => $old + $new));

    foreach ($set as $index => $each) {
        assertType('int', $index);
        assertType(User::class, $each);
    }

    UserSet::of(1); // error: argument.type
}

function domainListRejectsWrongElements(): void
{
    Users::of(1); // error: argument.type
}

function hydratorRejectsNonCollections(): void
{
    Hydrator::hydrate(User::class, []); // error: argument.type error: argument.templateType
}

function lazyKeepsTypes(Users $users): void
{
    assertType(LazyList::class . '<' . User::class . '>', $users->lazy());
    assertType(LazyList::class . '<' . User::class . '>', $users->lazy()->filter(fn(User $user) => true)->take(3)->drop(1));
    assertType(LazyList::class . '<int>', $users->lazy()->map(fn(User $user): int => random_int(PHP_INT_MIN, PHP_INT_MAX)));
    assertType(LazyList::class . '<int<0, 9>>', $users->lazy()->flatMap(fn(User $user): array => [random_int(0, 9)]));
    assertType(User::class, $users->lazy()->first());
    assertType(User::class . '|null', $users->lazy()->firstOrNull());
    assertType(Users::class, $users->lazy()->into(Users::class));
    assertType(ImmutableList::class . '<' . User::class . '>', $users->lazy()->toList());
    assertType('list<' . User::class . '>', $users->lazy()->toArray());
    assertType(LazyList::class . '<int<0, 9>>', LazyList::from([random_int(0, 9)]));
    assertType(LazyList::class . '<int<0, 9>>', LazyList::from(static function (): \Generator {
        yield random_int(0, 9);
    }));

    $users->lazy()->into(User::class); // error: argument.type error: argument.templateType
}
