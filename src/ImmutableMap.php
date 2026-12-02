<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidSerializedData;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\Type;
use Generator;
use ReflectionClass;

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
     * @var non-empty-list<string>|string|null see stubs/ImmutableMap.stub for the PHPStan type
     */
    protected const KEY_TYPE = null;

    /**
     * @var non-empty-list<string>|string|null see stubs/ImmutableMap.stub for the PHPStan type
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
        $this->entries = self::checked($entries);
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * Pairs, not a PHP array, so object and non-string keys survive.
     *
     * @return array{pairs: list<array{TKey, TValue}>}
     */
    public function __serialize(): array
    {
        return ['pairs' => array_values($this->entries)];
    }

    /**
     * Serialized data is checked like constructor input.
     *
     * @param array<mixed> $data
     *
     * @throws InvalidSerializedData
     * @throws InvalidElementType
     * @throws UnsupportedKey
     */
    public function __unserialize(array $data): void
    {
        $pairs = $data['pairs'] ?? null;

        if (!is_array($pairs)) {
            throw InvalidSerializedData::missing(static::class, 'pairs');
        }

        $this->entries = self::checked((static function () use ($pairs): Generator {
            foreach ($pairs as $pair) {
                if (!is_array($pair) || !array_key_exists(0, $pair) || !array_key_exists(1, $pair)) {
                    throw InvalidSerializedData::malformedPair(static::class);
                }

                yield $pair[0] => $pair[1];
            }
        })());
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * What var_dump(), dump() and debuggers show: `key => value` when the keys fit a PHP array,
     * otherwise a list of key/value pairs, so object and non-string keys stay visible.
     *
     * @return array{count: int<0, max>, entries: array<mixed>}
     */
    public function __debugInfo(): array
    {
        try {
            $entries = $this->toArray();
        } catch (UnsupportedKey) {
            $entries = array_map(static fn(array $entry): array => ['key' => $entry[0], 'value' => $entry[1]], array_values($this->entries));
        }

        return ['count' => count($this->entries), 'entries' => $entries];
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
     * Collects pairs one by one in O(n) and validates each as it is put.
     * Use it instead of with() in a loop: every with() copies the whole map.
     *
     * @return MapBuilder<TKey, TValue, static>
     */
    public static function builder(): MapBuilder
    {
        return new MapBuilder(
            static fn(iterable $entries, array $into): array => self::checked($entries, $into),
            static fn(array $entries): static => self::trusted($entries),
        );
    }

    /**
     * What this collection holds: for serializer bridges and other generic code.
     *
     * @throws InvalidTypeDeclaration
     */
    public static function shape(): CollectionShape
    {
        return new CollectionShape(static::class, CollectionKind::Map, static::valueType(), static::keyType());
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

    /**
     * Validates new entries and adds them to $into: an existing key keeps its position, its value is replaced.
     *
     * @param iterable<mixed, mixed> $entries
     * @param array<int|string, array{TKey, TValue}> $into
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     * @throws UnsupportedKey
     *
     * @return array<int|string, array{TKey, TValue}>
     */
    private static function checked(iterable $entries, array $into = []): array
    {
        $keyType = static::keyType();
        $valueType = static::valueType();

        foreach ($entries as $key => $value) {
            if (!$keyType->accepts($key)) {
                throw InvalidElementType::at(static::class, ' key', $keyType, $key);
            }

            if (!$valueType->accepts($value)) {
                throw InvalidElementType::at(static::class, '[' . self::describeKey($key) . ']', $valueType, $value);
            }

            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            /** @var array{TKey, TValue} $entry accepted by the key and value types */
            $entry = [$key, $value];
            $into[$hash] = $entry;
        }

        return $into;
    }

    /**
     * A new instance of entries that are already valid: skips the type check, keeps the invariants.
     *
     * @param array<int|string, array{TKey, TValue}> $entries
     */
    private static function trusted(array $entries): static
    {
        $instance = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $instance->initialize($entries);

        return $instance;
    }

    /**
     * Initializes an instance created by trusted() without the constructor. It is the first and only
     * assignment for that instance, which is what readonly allows; PHPStan cannot see that through reflection.
     *
     * @param array<int|string, array{TKey, TValue}> $entries
     */
    private function initialize(array $entries): void
    {
        // @phpstan-ignore property.readOnlyAssignNotInConstructor
        $this->entries = $entries;
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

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
     * Adds the pair, or combines the value with the one already under that key; the key keeps its position.
     *
     *     $balances->withMerged($account, $amount, fn(Money $old, Money $new) => $old->add($new));
     *
     * @template V of TValue
     *
     * @param TKey $key
     * @param V $value
     * @param callable(V, V): V $combine receives the existing value, then the new one
     */
    public function withMerged(mixed $key, mixed $value, callable $combine): static
    {
        $hash = Hash::of($key);

        if ($hash !== null && isset($this->entries[$hash])) {
            // The caller's $combine states the value type; a value of another type fails loudly in it.
            // @phpstan-ignore argument.type
            $value = $combine($this->entries[$hash][1], $value);
        }

        return self::trusted(self::checked(Pairs::unpair([[$key, $value]]), $this->entries));
    }

    /**
     * @param iterable<array{TKey, TValue}> $pairs
     */
    public function withAll(iterable $pairs): static
    {
        return self::trusted(self::checked(Pairs::unpair($pairs), $this->entries));
    }

    /**
     * @param TKey ...$keys missing keys are ignored
     */
    public function without(mixed ...$keys): static
    {
        $removed = array_map(Hash::of(...), $keys);

        return $this->filterEntries(static fn(mixed $value, mixed $key, int|string $hash): bool => !in_array($hash, $removed, true));
    }

    /**
     * Later maps win on equal keys.
     *
     * @param MapCollection<TKey, TValue> ...$others
     */
    public function merge(MapCollection ...$others): static
    {
        $entries = $this->entries;

        foreach ($others as $other) {
            $entries = self::checked($other, $entries);
        }

        return self::trusted($entries);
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
        if ($comparator === null) {
            NaturalOrder::assertComparable(array_column($this->entries, 0), static::class, 'sortByKey');
            $comparator = static fn(mixed $a, mixed $b): int => $a <=> $b;
        }

        $entries = $this->entries;
        uasort($entries, static fn(array $a, array $b): int => $comparator($a[0], $b[0]));

        return self::trusted($entries);
    }

    /**
     * @param (callable(TValue, TValue): int)|null $comparator natural order (<=>) when null
     */
    public function sortByValue(?callable $comparator = null): static
    {
        if ($comparator === null) {
            NaturalOrder::assertComparable(array_column($this->entries, 1), static::class, 'sortByValue');
            $comparator = static fn(mixed $a, mixed $b): int => $a <=> $b;
        }

        $entries = $this->entries;
        uasort($entries, static fn(array $a, array $b): int => $comparator($a[1], $b[1]));

        return self::trusted($entries);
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
        return self::trusted(array_filter(
            $this->entries,
            static fn(array $entry, int|string $hash): bool => $keep($entry[1], $entry[0], $hash),
            ARRAY_FILTER_USE_BOTH,
        ));
    }


    private static function describeKey(mixed $key): string
    {
        return is_scalar($key) || $key === null ? var_export($key, true) : get_debug_type($key);
    }
}
