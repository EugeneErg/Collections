<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use Generator;

/**
 * Mutable collector for an immutable map: put() validates the pair and stores it in O(1),
 * build() creates the map without checking the pairs again. A repeated key keeps its first
 * position and takes the last value, as in ImmutableMap::with().
 *
 * Get one from ImmutableMap::builder(). The builder stays usable after build().
 *
 * @template TKey
 * @template TValue
 *
 * @template-covariant C of ImmutableMap<TKey, TValue>
 */
final class MapBuilder implements Countable
{
    /** @var array<int|string, array{TKey, TValue}> */
    private array $entries = [];

    /**
     * @internal use ImmutableMap::builder()
     *
     * @param Closure(iterable<mixed, mixed>, array<int|string, array{TKey, TValue}>): array<int|string, array{TKey, TValue}> $check
     * @param Closure(array<int|string, array{TKey, TValue}>): C $build
     */
    public function __construct(private readonly Closure $check, private readonly Closure $build) {}

    /**
     * @param TKey $key
     * @param TValue $value
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     *
     * @return self<TKey, TValue, C>
     */
    public function put(mixed $key, mixed $value): self
    {
        $this->entries = ($this->check)((static function () use ($key, $value): Generator {
            yield $key => $value;
        })(), $this->entries);

        return $this;
    }

    /**
     * @param iterable<TKey, TValue> $entries
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     *
     * @return self<TKey, TValue, C>
     */
    public function putAll(iterable $entries): self
    {
        $this->entries = ($this->check)($entries, $this->entries);

        return $this;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return C
     */
    public function build(): ImmutableMap
    {
        return ($this->build)($this->entries);
    }
}
