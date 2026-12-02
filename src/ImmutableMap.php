<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\Type;
use Generator;

/**
 * Immutable ordered map whose key and value types are checked at runtime and by PHPStan.
 * Keys keep their exact type: "1", 1, 1.0 and true are different keys; objects can be keys
 * (compared by instance, or by identity() when they implement Hashable).
 *
 *     /** @extends ImmutableMap<UserId, User> *\/
 *     final readonly class UsersById extends ImmutableMap
 *     {
 *         protected const KEY_TYPE = UserId::class;
 *         protected const VALUE_TYPE = User::class;
 *     }
 *
 * @template TKey
 * @template TValue
 *
 * @implements MapCollection<TKey, TValue>
 */
readonly class ImmutableMap implements MapCollection
{
    /**
     * @var non-empty-list<(TKey is bool ? 'bool' : never)|(TKey is float ? 'float' : never)|(TKey is int ? 'int' : never)|(TKey is null ? 'null' : never)|(TKey is object ? class-string<TKey> : never)|(TKey is string ? 'string' : never)>|(TKey is bool ? 'bool' : never)|(TKey is float ? 'float' : never)|(TKey is int ? 'int' : never)|(TKey is null ? 'null' : never)|(TKey is object ? class-string<TKey> : never)|(TKey is string ? 'string' : never)|null
     */
    protected const KEY_TYPE = null;

    /**
     * @var non-empty-list<(TValue is bool ? 'bool' : never)|(TValue is float ? 'float' : never)|(TValue is int ? 'int' : never)|(TValue is null ? 'null' : never)|(TValue is object ? class-string<TValue> : never)|(TValue is string ? 'string' : never)>|(TValue is bool ? 'bool' : never)|(TValue is float ? 'float' : never)|(TValue is int ? 'int' : never)|(TValue is null ? 'null' : never)|(TValue is object ? class-string<TValue> : never)|(TValue is string ? 'string' : never)|null
     */
    protected const VALUE_TYPE = null;

    /** @var array<int|string, array{TKey, TValue}> pairs by key hash, in insertion order */
    private array $entries;

    /**
     * @param iterable<TKey, TValue> $entries a generator may yield any keys, including objects;
     *                                        later duplicates win
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     * @throws UnsupportedKey
     */
    final public function __construct(iterable $entries = [])
    {
        $keyType = static::keyType();
        $valueType = static::valueType();
        $result = [];

        foreach ($entries as $key => $value) {
            if (!$keyType->accepts($key)) {
                throw InvalidElementType::at(static::class, ' key', $keyType, $key);
            }

            if (!$valueType->accepts($value)) {
                throw InvalidElementType::at(static::class, '[' . self::describeKey($key) . ']', $valueType, $value);
            }

            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            $result[$hash] = [$key, $value];
        }

        $this->entries = $result;
        $this->assertInvariants();
    }

    /**
     * @template K of TKey
     * @template V of TValue
     *
     * @param iterable<K, V> $entries
     *
     * @return static<K, V>
     */
    public static function fromIterable(iterable $entries): static
    {
        return new static($entries);
    }

    /**
     * @template K of TKey
     * @template V of TValue
     *
     * @param iterable<array{K, V}> $pairs
     *
     * @return static<K, V>
     */
    public static function fromPairs(iterable $pairs): static
    {
        return new static(Pairs::unpair($pairs));
    }

    public static function empty(): static
    {
        return new static();
    }

    /**
     * Runtime type of the keys. Override for what KEY_TYPE cannot express.
     *
     * @throws InvalidTypeDeclaration
     */
    protected static function keyType(): Type
    {
        if (static::KEY_TYPE === null && static::class === self::class) {
            return BuiltinType::Mixed;
        }

        return DeclaredType::of(static::class, 'KEY_TYPE', static::KEY_TYPE);
    }

    /**
     * Runtime type of the values. Override for what VALUE_TYPE cannot express.
     *
     * @throws InvalidTypeDeclaration
     */
    protected static function valueType(): Type
    {
        if (static::VALUE_TYPE === null && static::class === self::class) {
            return BuiltinType::Mixed;
        }

        return DeclaredType::of(static::class, 'VALUE_TYPE', static::VALUE_TYPE);
    }

    /**
     * Domain invariants, checked on every new instance. Throw your own domain exception.
     */
    protected function assertInvariants(): void {}

    public function count(): int
    {
        return count($this->entries);
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    /**
     * @return Generator<TKey, TValue>
     */
    public function getIterator(): Generator
    {
        foreach ($this->entries as [$key, $value]) {
            yield $key => $value;
        }
    }

    public function toArray(): array
    {
        $result = [];

        foreach ($this->entries as [$key, $value]) {
            if (!is_int($key) && !is_string($key)) {
                throw UnsupportedKey::notArrayKey(static::class, $key);
            }

            if (array_key_exists($key, $result)) {
                throw UnsupportedKey::collision(static::class, $key);
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @throws UnsupportedKey
     *
     * @return array<TValue>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function get(mixed $key): mixed
    {
        $hash = Hash::of($key);

        if ($hash === null || !isset($this->entries[$hash])) {
            throw ElementNotFound::key(static::class, $key);
        }

        return $this->entries[$hash][1];
    }

    public function getOrNull(mixed $key): mixed
    {
        $hash = Hash::of($key);

        return $hash === null ? null : ($this->entries[$hash][1] ?? null);
    }

    public function has(mixed $key): bool
    {
        $hash = Hash::of($key);

        return $hash !== null && isset($this->entries[$hash]);
    }

    /**
     * @return ImmutableList<TKey>
     */
    public function keys(): ImmutableList
    {
        return new ImmutableList(array_column($this->entries, 0));
    }

    /**
     * @return ImmutableList<TValue>
     */
    public function values(): ImmutableList
    {
        return new ImmutableList(array_column($this->entries, 1));
    }

    /**
     * @return ImmutableList<array{TKey, TValue}>
     */
    public function pairs(): ImmutableList
    {
        return new ImmutableList($this->entries);
    }

    /**
     * Adds the pair or replaces the value; an existing key keeps its position.
     *
     * @param TKey $key
     * @param TValue $value
     */
    public function with(mixed $key, mixed $value): static
    {
        return $this->withAll([[$key, $value]]);
    }

    /**
     * @param iterable<array{TKey, TValue}> $pairs
     */
    public function withAll(iterable $pairs): static
    {
        return new static(Pairs::unpair((function () use ($pairs): Generator {
            yield from $this->entries;
            yield from $pairs;
        })()));
    }

    /**
     * @param TKey ...$keys missing keys are ignored
     */
    public function without(mixed ...$keys): static
    {
        $removed = [];

        foreach ($keys as $key) {
            $hash = Hash::of($key);

            if ($hash !== null) {
                $removed[$hash] = true;
            }
        }

        return $this->filterEntries(static fn(mixed $value, mixed $key, int|string $hash): bool => !isset($removed[$hash]));
    }

    /**
     * Later maps win on equal keys.
     *
     * @param MapCollection<TKey, TValue> ...$others
     */
    public function merge(MapCollection ...$others): static
    {
        $pairs = [];

        foreach ($others as $other) {
            foreach ($other as $key => $value) {
                $pairs[] = [$key, $value];
            }
        }

        return $this->withAll($pairs);
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function filter(callable $predicate): static
    {
        return $this->filterEntries(static fn(mixed $value, mixed $key): bool => $predicate($value, $key));
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function reject(callable $predicate): static
    {
        return $this->filterEntries(static fn(mixed $value, mixed $key): bool => !$predicate($value, $key));
    }

    /**
     * @template U
     *
     * @param callable(TValue, TKey): U $mapper
     *
     * @return ImmutableMap<TKey, U>
     */
    public function map(callable $mapper): self
    {
        $pairs = [];

        foreach ($this->entries as [$key, $value]) {
            $pairs[] = [$key, $mapper($value, $key)];
        }

        return new self(Pairs::unpair($pairs));
    }

    /**
     * Maps values into a typed map, so the result is checked at runtime.
     *
     * @template C of ImmutableMap<mixed, mixed>
     *
     * @param class-string<C> $class
     * @param callable(TValue, TKey): mixed $mapper
     *
     * @return C
     */
    public function mapInto(string $class, callable $mapper): self
    {
        $pairs = [];

        foreach ($this->entries as [$key, $value]) {
            $pairs[] = [$key, $mapper($value, $key)];
        }

        return new $class(Pairs::unpair($pairs));
    }

    /**
     * Later pairs win when the new keys are equal.
     *
     * @template K
     *
     * @param callable(TKey, TValue): K $mapper
     *
     * @return ImmutableMap<K, TValue>
     */
    public function mapKeys(callable $mapper): self
    {
        $pairs = [];

        foreach ($this->entries as [$key, $value]) {
            $pairs[] = [$mapper($key, $value), $value];
        }

        return new self(Pairs::unpair($pairs));
    }

    /**
     * @param (callable(TKey, TKey): int)|null $comparator natural order (<=>) when null
     */
    public function sortByKey(?callable $comparator = null): static
    {
        $comparator ??= static fn(mixed $a, mixed $b): int => $a <=> $b;
        $pairs = array_values($this->entries);
        usort($pairs, static fn(array $a, array $b): int => $comparator($a[0], $b[0]));

        return new static(Pairs::unpair($pairs));
    }

    /**
     * @param (callable(TValue, TValue): int)|null $comparator natural order (<=>) when null
     */
    public function sortByValue(?callable $comparator = null): static
    {
        $comparator ??= static fn(mixed $a, mixed $b): int => $a <=> $b;
        $pairs = array_values($this->entries);
        usort($pairs, static fn(array $a, array $b): int => $comparator($a[1], $b[1]));

        return new static(Pairs::unpair($pairs));
    }

    /**
     * @template R
     *
     * @param callable(R, TValue, TKey): R $reducer
     * @param R $initial
     *
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        $carry = $initial;

        foreach ($this->entries as [$key, $value]) {
            $carry = $reducer($carry, $value, $key);
        }

        return $carry;
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function any(callable $predicate): bool
    {
        foreach ($this->entries as [$key, $value]) {
            if ($predicate($value, $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(TValue, TKey): bool $predicate
     */
    public function all(callable $predicate): bool
    {
        foreach ($this->entries as [$key, $value]) {
            if (!$predicate($value, $key)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Same class and the same pairs, order ignored.
     *
     * @param MapCollection<mixed, mixed> $other
     */
    public function equals(MapCollection $other): bool
    {
        if ($other::class !== static::class || $other->count() !== count($this->entries)) {
            return false;
        }

        foreach ($other as $key => $value) {
            $hash = Hash::of($key);

            if ($hash === null || !isset($this->entries[$hash]) || !Hash::equals($this->entries[$hash][1], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param callable(TValue, TKey, int|string): bool $keep
     */
    private function filterEntries(callable $keep): static
    {
        return new static(Pairs::unpair(array_filter(
            $this->entries,
            static fn(array $entry, int|string $hash): bool => $keep($entry[1], $entry[0], $hash),
            ARRAY_FILTER_USE_BOTH,
        )));
    }


    private static function describeKey(mixed $key): string
    {
        return is_scalar($key) || $key === null ? var_export($key, true) : get_debug_type($key);
    }
}
