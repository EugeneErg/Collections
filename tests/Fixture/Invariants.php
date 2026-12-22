<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use DomainException;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;

/**
 * Invariant written the natural way: it creates instances of its own class.
 *
 * @extends ImmutableList<string>
 */
final readonly class UniqueWords extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        if ($this->count() !== $this->unique()->count()) {
            throw new DomainException('Duplicate word.');
        }
    }
}

/**
 * Non-empty, and at most two long words. Filtering inside the check creates an instance that
 * may itself be empty, which is fine for a temporary.
 *
 * @extends ImmutableList<string>
 */
final readonly class ShortList extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        if ($this->isEmpty()) {
            throw new DomainException('Empty.');
        }

        if ($this->filter(static fn(string $word): bool => \strlen($word) > 3)->count() > 2) {
            throw new DomainException('Too many long words.');
        }
    }
}

final class Leak
{
    public static ?object $kept = null;
}

/**
 * Keeps a temporary created during its own check: forbidden.
 *
 * @extends ImmutableList<string>
 */
final readonly class LeakyWords extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        Leak::$kept = $this->reverse();
    }
}

final class Node
{
    public ?object $owner = null;
}

/**
 * Creates a temporary that sits in a reference cycle: freed only by the cycle collector.
 *
 * @extends ImmutableList<Node>
 */
final readonly class Nodes extends ImmutableList
{
    protected const TYPE = Node::class;

    protected function assertInvariants(): void
    {
        $node = new Node();
        $node->owner = self::of($node);
    }
}

/**
 * Throws after creating a temporary.
 *
 * @extends ImmutableList<string>
 */
final readonly class NoBanned extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        if ($this->filter(static fn(string $word): bool => $word === 'banned')->count() > 0) {
            throw new DomainException('Banned word.');
        }
    }
}

/**
 * Its invariants create an instance of another class that has invariants of its own.
 *
 * @extends ImmutableList<string>
 */
final readonly class Sentence extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        UniqueWords::fromIterable($this);
    }
}

/**
 * @extends ImmutableMap<string, int>
 */
final readonly class Scores extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = 'int';

    protected function assertInvariants(): void
    {
        if ($this->filter(static fn(int $score): bool => $score < 0)->count() > 0) {
            throw new DomainException('Negative score.');
        }
    }
}

/**
 * @extends ImmutableMap<string, int>
 */
final readonly class LeakyScores extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = 'int';

    protected function assertInvariants(): void
    {
        Leak::$kept = $this->sortByKey();
    }
}

/**
 * Leaks a temporary only for some content, and can also fail after leaking.
 *
 * @extends ImmutableList<string>
 */
final readonly class SometimesLeaky extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        if ($this->contains('leak') || $this->contains('fail')) {
            Leak::$kept = $this->reverse();
        }

        if ($this->contains('fail')) {
            throw new DomainException('Failed after keeping a temporary.');
        }
    }
}

/**
 * Keeps one temporary, then creates another one that is freed.
 *
 * @extends ImmutableList<string>
 */
final readonly class LeakThenTemporary extends ImmutableList
{
    protected const TYPE = 'string';

    protected function assertInvariants(): void
    {
        Leak::$kept = $this->reverse();
        if ($this->unique()->isEmpty()) {
            throw new DomainException('Unreachable for a non-empty list.');
        }
    }
}
