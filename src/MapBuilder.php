<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\Pairs;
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
        $this->merge(($this->check)((static function () use ($key, $value): Generator {
            yield $key => $value;
        })(), []));

        return $this;
    }

    /**
     * Puts the pair, or combines the value with the one already under that key:
     * per-key totals in one pass.
     *
     *     $builder->putMerged($posting->account, $posting->amount, fn(Money $old, Money $new) => $old->add($new));
     *
     * @template V of TValue
     *
     * @param TKey $key
     * @param V $value
     * @param callable(V, V): V $combine receives the existing value, then the new one
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     *
     * @return self<TKey, TValue, C>
     */
    public function putMerged(mixed $key, mixed $value, callable $combine): self
    {
        $hash = Hash::of($key);

        if ($hash !== null && isset($this->entries[$hash])) {
            // The caller's $combine states the value type; a value of another type fails loudly in it.
            // @phpstan-ignore argument.type
            $value = $combine($this->entries[$hash][1], $value);
        }

        $this->merge(($this->check)(Pairs::unpair([[$key, $value]]), []));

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
        $this->merge(($this->check)($entries, []));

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

    /**
     * Adds checked entries in place. Passing $this->entries to the check instead would copy the whole
     * array on every put(), which made building a map O(n²).
     *
     * @param array<int|string, array{TKey, TValue}> $checked
     */
    private function merge(array $checked): void
    {
        foreach ($checked as $hash => $entry) {
            $this->entries[$hash] = $entry;
        }
    }
}
