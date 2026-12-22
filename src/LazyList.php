<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use EugeneErg\Collections\Exception\CollectionException;
use EugeneErg\Collections\Exception\ElementNotFound;
use Generator;
use IteratorAggregate;

/**
 * A chain of operations that runs only when its result is read, one element at a time.
 *
 * It stops as soon as the result is known, and keeps no intermediate lists:
 *
 *     $users->lazy()->filter($isActive)->map($toEmail)->first();
 *     $users->lazy()->filter($isActive)->take(10)->into(Users::class);
 *
 * It checks no types: into() builds a collection, which does. Reading it again runs the chain again.
 *
 * @template T
 *
 * @implements IteratorAggregate<int, T>
 */
final readonly class LazyList implements IteratorAggregate
{
    /**
     * @param Closure(): Generator<int, T> $elements
     */
    private function __construct(private Closure $elements) {}

    /**
     * Keys are dropped. A generator can be read only once; to read it again, pass a closure that makes a new one.
     *
     * @template TItem
     *
     * @param Closure(): iterable<TItem>|iterable<TItem> $source
     *
     * @return self<TItem>
     */
    public static function from(iterable|Closure $source): self
    {
        return new self(static function () use ($source): Generator {
            foreach ($source instanceof Closure ? $source() : $source as $item) {
                yield $item;
            }
        });
    }

    /**
     * @return Generator<int, T>
     */
    public function getIterator(): Generator
    {
        return ($this->elements)();
    }

    /**
     * @param callable(T, int): bool $predicate
     *
     * @return self<T>
     */
    public function filter(callable $predicate): self
    {
        return new self(function () use ($predicate): Generator {
            foreach ($this as $index => $item) {
                if ($predicate($item, $index)) {
                    yield $item;
                }
            }
        });
    }

    /**
     * @param callable(T, int): bool $predicate
     *
     * @return self<T>
     */
    public function reject(callable $predicate): self
    {
        return $this->filter(static fn(mixed $item, int $index): bool => !$predicate($item, $index));
    }

    /**
     * @template U
     *
     * @param callable(T, int): U $mapper
     *
     * @return self<U>
     */
    public function map(callable $mapper): self
    {
        return new self(function () use ($mapper): Generator {
            foreach ($this as $index => $item) {
                yield $mapper($item, $index);
            }
        });
    }

    /**
     * @template U
     *
     * @param callable(T, int): iterable<U> $mapper
     *
     * @return self<U>
     */
    public function flatMap(callable $mapper): self
    {
        return new self(function () use ($mapper): Generator {
            foreach ($this as $index => $item) {
                foreach ($mapper($item, $index) as $value) {
                    yield $value;
                }
            }
        });
    }

    /**
     * Never reads more than $count elements.
     *
     * @param int<0, max> $count
     *
     * @return self<T>
     */
    public function take(int $count): self
    {
        return new self(function () use ($count): Generator {
            if ($count === 0) {
                return;
            }

            foreach ($this as $index => $item) {
                yield $item;

                if ($index + 1 >= $count) {
                    return;
                }
            }
        });
    }

    /**
     * Stops at the first element that does not match.
     *
     * @param callable(T, int): bool $predicate
     *
     * @return self<T>
     */
    public function takeWhile(callable $predicate): self
    {
        return new self(function () use ($predicate): Generator {
            foreach ($this as $index => $item) {
                if (!$predicate($item, $index)) {
                    return;
                }

                yield $item;
            }
        });
    }

    /**
     * @param int<0, max> $count
     *
     * @return self<T>
     */
    public function drop(int $count): self
    {
        return $this->filter(static fn(mixed $item, int $index): bool => $index >= $count);
    }

    /**
     * @throws ElementNotFound
     *
     * @return T
     */
    public function first(): mixed
    {
        foreach ($this as $item) {
            return $item;
        }

        throw ElementNotFound::empty(self::class);
    }

    /**
     * @return T|null
     */
    public function firstOrNull(): mixed
    {
        foreach ($this as $item) {
            return $item;
        }

        return null;
    }

    /**
     * @template R
     *
     * @param callable(R, T, int): R $reducer
     * @param R $initial
     *
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        $carry = $initial;

        foreach ($this as $index => $item) {
            $carry = $reducer($carry, $item, $index);
        }

        return $carry;
    }

    /**
     * Runs the chain into a typed collection, which checks the elements and its invariants.
     *
     * @template C of ImmutableList|ImmutableSet
     *
     * @param class-string<C> $class
     *
     * @throws CollectionException
     *
     * @return C
     */
    public function into(string $class): ImmutableList|ImmutableSet
    {
        return $class::fromIterable($this);
    }

    /**
     * @return ImmutableList<T>
     */
    public function toList(): ImmutableList
    {
        return new ImmutableList($this);
    }

    /**
     * @return list<T>
     */
    public function toArray(): array
    {
        $items = [];

        foreach ($this as $item) {
            $items[] = $item;
        }

        return $items;
    }
}
