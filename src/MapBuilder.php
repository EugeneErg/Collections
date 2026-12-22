<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Type\Type;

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
    /** @var array<int|string, TValue> values by key hash */
    private array $values = [];

    /** @var array<int|string, TKey> keys that differ from their hash */
    private array $keys = [];

    /**
     * @internal use ImmutableMap::builder()
     *
     * @param class-string $class
     * @param Closure(array<int|string, TValue>, array<int|string, TKey>): C $build
     */
    public function __construct(
        private readonly string $class,
        private readonly Type $keyType,
        private readonly Type $valueType,
        private readonly Closure $build,
    ) {}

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
        $this->set($this->hash($key, $value), $key, $value);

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

        if ($hash !== null && \array_key_exists($hash, $this->values)) {
            // The caller's $combine states the value type; a value of another type fails loudly in it.
            // @phpstan-ignore argument.type
            $value = $combine($this->values[$hash], $value);
        }

        $this->set($this->hash($key, $value), $key, $value);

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
        $checked = [];

        foreach ($entries as $key => $value) {
            $checked[$this->hash($key, $value)] = [$key, $value];
        }

        // Added only when all of them are valid, and in place: copying the entries on every call
        // would make building a map O(n²).
        foreach ($checked as $hash => $entry) {
            $this->set($hash, ...$entry);
        }

        return $this;
    }

    public function count(): int
    {
        return \count($this->values);
    }

    /**
     * @return C
     */
    public function build(): ImmutableMap
    {
        return ($this->build)($this->values, $this->keys);
    }

    /**
     * @throws InvalidElementType
     * @throws UnsupportedKey
     */
    private function hash(mixed $key, mixed $value): int|string
    {
        $hash = Hash::of($key);

        if ($hash === null || !$this->keyType->accepts($key) || !$this->valueType->accepts($value)) {
            throw Checked::entryError($this->class, $this->keyType, $this->valueType, $key, $value);
        }

        return $hash;
    }

    /**
     * @param mixed $key a TKey, already checked
     * @param mixed $value a TValue, already checked
     */
    private function set(int|string $hash, mixed $key, mixed $value): void
    {
        /** @var TValue $value */
        $this->values[$hash] = $value;

        if ($hash !== $key) {
            /** @var TKey $key */
            $this->keys[$hash] = $key;
        }
    }
}
