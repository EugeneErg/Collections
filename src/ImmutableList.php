<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use ArrayIterator;
use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidSerializedData;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\Type;
use Random\Randomizer;
use ReflectionClass;

/**
 * Immutable list whose element type is checked at runtime and by PHPStan.
 *
 * A domain list declares its type twice, and PHPStan verifies that both agree:
 *
 *     /** @extends ImmutableList<User> *\/
 *     final readonly class Users extends ImmutableList
 *     {
 *         protected const TYPE = User::class;
 *     }
 *
 * TYPE is a class/interface/enum name, one of "int", "float", "string", "bool", "null",
 * or a non-empty list of them for a union: [Cat::class, Dog::class], [User::class, 'null'].
 * ImmutableList itself has no TYPE and accepts anything.
 *
 * @template T
 *
 * @implements ListCollection<T>
 */
readonly class ImmutableList implements ListCollection
{
    /**
     * @var non-empty-list<string>|string|null see stubs/ImmutableList.stub for the PHPStan type
     */
    protected const TYPE = null;

    /** @var list<T> */
    private array $items;

    /**
     * @param iterable<T> $items keys are discarded
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     */
    final public function __construct(iterable $items = [])
    {
        $this->items = self::checked($items);
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * @return array{items: list<T>}
     */
    public function __serialize(): array
    {
        return ['items' => $this->items];
    }

    /**
     * Serialized data is checked like constructor input: a payload from a cache or a queue
     * cannot smuggle in elements of the wrong type.
     *
     * @param array<mixed> $data
     *
     * @throws InvalidSerializedData
     * @throws InvalidElementType
     */
    public function __unserialize(array $data): void
    {
        $items = $data['items'] ?? null;

        if (!\is_array($items)) {
            throw InvalidSerializedData::missing(static::class, 'items');
        }

        $this->items = self::checked($items);
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * What var_dump(), dump() and debuggers show.
     *
     * @return array{count: int<0, max>, items: list<T>}
     */
    public function __debugInfo(): array
    {
        return ['count' => \count($this->items), 'items' => $this->items];
    }

    /**
     * @template TItem of T
     *
     * @param TItem ...$items
     *
     * @return static<TItem>
     */
    public static function of(mixed ...$items): static
    {
        return new static($items);
    }

    /**
     * @template TItem of T
     *
     * @param iterable<TItem> $items
     *
     * @return static<TItem>
     */
    public static function fromIterable(iterable $items): static
    {
        return new static($items);
    }

    public static function empty(): static
    {
        return new static();
    }

    /**
     * Collects elements one by one in O(n) and validates each as it is added.
     * Use it instead of append() in a loop: every append() copies the whole list.
     *
     * @return ListBuilder<T, static>
     */
    public static function builder(): ListBuilder
    {
        return new ListBuilder(
            static::class,
            static::elementType(),
            static fn(array $items): static => self::trusted($items),
        );
    }

    /**
     * What this collection holds: for serializer bridges and other generic code.
     *
     * @throws InvalidTypeDeclaration
     */
    public static function shape(): CollectionShape
    {
        return new CollectionShape(static::class, CollectionKind::List, static::elementType());
    }

    /**
     * Runtime type of the elements. Override for what TYPE cannot express.
     *
     * @throws InvalidTypeDeclaration
     */
    protected static function elementType(): Type
    {
        if (static::TYPE === null && static::class === self::class) {
            return BuiltinType::Mixed;
        }

        return DeclaredType::of(static::class, 'TYPE', static::TYPE);
    }

    /**
     * Domain invariants, checked on every new instance, including results of filter(), slice() etc.
     * Throw your own domain exception when the list is invalid.
     */
    protected function assertInvariants(): void {}

    /**
     * Validates new elements; positions in error messages start at $offset.
     *
     * @param iterable<mixed> $values
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     *
     * @return list<T>
     */
    private static function checked(iterable $values, int $offset = 0): array
    {
        /** @var list<T> accepted by the element type */
        return Checked::items(static::class, static::elementType(), $values, $offset);
    }

    /**
     * A new instance of elements that are already valid: skips the type check, keeps the invariants.
     *
     * @param list<T> $items
     */
    private static function trusted(array $items): static
    {
        $instance = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $instance->initialize($items);

        return $instance;
    }

    /**
     * A base list, which takes any elements.
     *
     * @template U
     *
     * @param list<U> $items
     *
     * @return self<U>
     */
    private static function untyped(array $items): self
    {
        // @phpstan-ignore argument.type, return.type (PHPStan binds the call to the template of this class)
        return ImmutableList::trusted($items);
    }

    /**
     * Initializes an instance created by trusted() without the constructor. It is the first and only
     * assignment for that instance, which is what readonly allows; PHPStan cannot see that through reflection.
     *
     * @param list<T> $items
     */
    private function initialize(array $items): void
    {
        // @phpstan-ignore property.readOnlyAssignNotInConstructor
        $this->items = $items;
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    public function count(): int
    {
        return \count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    /**
     * @return list<T>
     */
    public function toArray(): array
    {
        return $this->items;
    }

    /**
     * A chain that runs one element at a time and stops as soon as its result is known.
     *
     * @return LazyList<T>
     */
    public function lazy(): LazyList
    {
        return LazyList::from($this->items);
    }

    /**
     * @return list<T>
     */
    public function jsonSerialize(): array
    {
        return $this->items;
    }

    public function get(int $index): mixed
    {
        if (!\array_key_exists($index, $this->items)) {
            throw ElementNotFound::index(static::class, $index, \count($this->items));
        }

        return $this->items[$index];
    }

    public function getOrNull(int $index): mixed
    {
        return $this->items[$index] ?? null;
    }

    public function first(): mixed
    {
        if ($this->items === []) {
            throw ElementNotFound::empty(static::class);
        }

        return $this->items[0];
    }

    public function firstOrNull(): mixed
    {
        return $this->items[0] ?? null;
    }

    public function last(): mixed
    {
        if ($this->items === []) {
            throw ElementNotFound::empty(static::class);
        }

        return $this->get(\count($this->items) - 1);
    }

    public function lastOrNull(): mixed
    {
        return $this->items[\count($this->items) - 1] ?? null;
    }

    /**
     * Strict comparison; objects implementing Hashable are compared by identity().
     */
    public function contains(mixed $value): bool
    {
        return $this->indexOf($value) !== null;
    }

    /**
     * @return int<0, max>|null
     */
    public function indexOf(mixed $value): ?int
    {
        foreach ($this->items as $index => $item) {
            if (Hash::equals($item, $value)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param callable(T, int): bool $predicate
     *
     * @throws ElementNotFound
     *
     * @return T
     */
    public function find(callable $predicate): mixed
    {
        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                return $item;
            }
        }

        throw ElementNotFound::noMatch(static::class);
    }

    /**
     * @param callable(T, int): bool $predicate
     *
     * @return T|null
     */
    public function findOrNull(callable $predicate): mixed
    {
        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Index of the first element matching the predicate.
     *
     * @param callable(T, int): bool $predicate
     *
     * @return int<0, max>|null
     */
    public function findIndex(callable $predicate): ?int
    {
        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param callable(T, int): bool $predicate
     */
    public function any(callable $predicate): bool
    {
        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(T, int): bool $predicate
     */
    public function all(callable $predicate): bool
    {
        foreach ($this->items as $index => $item) {
            if (!$predicate($item, $index)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param callable(T, int): bool $predicate
     */
    public function none(callable $predicate): bool
    {
        return !$this->any($predicate);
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

        foreach ($this->items as $index => $item) {
            $carry = $reducer($carry, $item, $index);
        }

        return $carry;
    }

    /**
     * Same class and the same elements in the same order.
     *
     * @param ListCollection<mixed> $other
     */
    public function equals(ListCollection $other): bool
    {
        if ($other::class !== static::class || $other->count() !== \count($this->items)) {
            return false;
        }

        return !\in_array(false, array_map(Hash::equals(...), $this->items, $other->toArray()), true);
    }

    /**
     * @param callable(T, int): bool $predicate
     */
    public function filter(callable $predicate): static
    {
        $result = [];

        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                $result[] = $item;
            }
        }

        return self::trusted($result);
    }

    /**
     * @param callable(T, int): bool $predicate
     */
    public function reject(callable $predicate): static
    {
        return $this->filter(static fn(mixed $item, int $index): bool => !$predicate($item, $index));
    }

    /**
     * @template U
     *
     * @param callable(T, int): U $mapper
     *
     * @return ImmutableList<U>
     */
    public function map(callable $mapper): self
    {
        $result = [];

        foreach ($this->items as $index => $item) {
            $result[] = $mapper($item, $index);
        }

        return self::untyped($result);
    }

    /**
     * Maps into a typed list, so the result is checked at runtime.
     *
     * @template C of ImmutableList<mixed>
     *
     * @param class-string<C> $class
     * @param callable(T, int): mixed $mapper
     *
     * @return C
     */
    public function mapInto(string $class, callable $mapper): self
    {
        $result = [];

        foreach ($this->items as $index => $item) {
            $result[] = $mapper($item, $index);
        }

        return new $class($result);
    }

    /**
     * @template U
     *
     * @param callable(T, int): iterable<U> $mapper
     *
     * @return ImmutableList<U>
     */
    public function flatMap(callable $mapper): self
    {
        $result = [];

        foreach ($this->items as $index => $item) {
            foreach ($mapper($item, $index) as $value) {
                $result[] = $value;
            }
        }

        return self::untyped($result);
    }

    /**
     * Natural order of the values (<=>); stable.
     */
    public function sort(bool $descending = false): static
    {
        NaturalOrder::assertComparable($this->items, static::class, 'sort');

        return $this->sortWith($descending
            ? static fn(mixed $a, mixed $b): int => $b <=> $a
            : static fn(mixed $a, mixed $b): int => $a <=> $b);
    }

    /**
     * @param callable(T): mixed $selector the values it returns are compared with <=>
     */
    public function sortBy(callable $selector, bool $descending = false): static
    {
        $keys = array_map($selector, $this->items);
        NaturalOrder::assertComparable($keys, static::class, 'sortBy');
        $positions = array_keys($this->items);
        $items = $this->items;
        // Positions break ties, so the sort is stable and never compares the elements themselves.
        array_multisort($keys, $descending ? SORT_DESC : SORT_ASC, SORT_REGULAR, $positions, SORT_ASC, SORT_NUMERIC, $items);

        return self::trusted($items);
    }

    /**
     * @param callable(T, T): int $comparator
     */
    public function sortWith(callable $comparator): static
    {
        $items = $this->items;
        usort($items, $comparator);

        return self::trusted($items);
    }

    public function reverse(): static
    {
        return self::trusted(array_reverse($this->items));
    }

    public function slice(int $offset, ?int $length = null): static
    {
        return self::trusted(\array_slice($this->items, $offset, $length));
    }

    /**
     * @param int<0, max> $count
     */
    public function take(int $count): static
    {
        return $this->slice(0, $count);
    }

    /**
     * @param int<0, max> $count
     */
    public function drop(int $count): static
    {
        return $this->slice($count);
    }

    /**
     * Keeps the first occurrence of each element; equality as in contains().
     */
    public function unique(): static
    {
        $result = [];

        foreach ($this->items as $position => $item) {
            $hash = Hash::of($item);

            if ($hash !== null) {
                $result[$hash] ??= $item;
            } elseif (!\in_array($item, $result, true)) {
                $result["\0unhashable:{$position}"] = $item;
            }
        }

        return self::trusted(array_values($result));
    }

    /**
     * Keeps the first element for each key; keys are compared as in contains().
     *
     * @param callable(T): mixed $keySelector
     *
     * @throws UnsupportedKey when a key is an array
     */
    public function uniqueBy(callable $keySelector): static
    {
        $result = [];

        foreach ($this->items as $item) {
            $key = $keySelector($item);
            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            $result[$hash] ??= $item;
        }

        return self::trusted(array_values($result));
    }

    /**
     * @return ImmutableSet<T> duplicates dropped, order of first appearance
     */
    public function toSet(): ImmutableSet
    {
        return new ImmutableSet($this->items);
    }

    /**
     * @param T ...$values
     */
    public function append(mixed ...$values): static
    {
        return self::trusted([...$this->items, ...self::checked($values, \count($this->items))]);
    }

    /**
     * @param iterable<T> $values
     */
    public function appendAll(iterable $values): static
    {
        return self::trusted([...$this->items, ...self::checked($values, \count($this->items))]);
    }

    /**
     * @param T ...$values
     */
    public function prepend(mixed ...$values): static
    {
        return self::trusted([...self::checked($values), ...$this->items]);
    }

    /**
     * @param T ...$values
     *
     * @throws ElementNotFound when $index is outside 0..count
     */
    public function insert(int $index, mixed ...$values): static
    {
        if ($index < 0 || $index > \count($this->items)) {
            throw ElementNotFound::index(static::class, $index, \count($this->items));
        }

        $items = $this->items;
        array_splice($items, $index, 0, self::checked($values, $index));

        return self::trusted($items);
    }

    /**
     * @param T $value
     *
     * @throws ElementNotFound
     */
    public function replace(int $index, mixed $value): static
    {
        $this->get($index);
        $items = $this->items;
        array_splice($items, $index, 1, self::checked([$value], $index));

        return self::trusted($items);
    }

    /**
     * @throws ElementNotFound
     */
    public function remove(int $index): static
    {
        $this->get($index);
        $items = $this->items;
        array_splice($items, $index, 1);

        return self::trusted($items);
    }

    /**
     * @param iterable<T> ...$others
     */
    public function concat(iterable ...$others): static
    {
        $items = $this->items;

        foreach ($others as $other) {
            $items = [...$items, ...self::checked($other, \count($items))];
        }

        return self::trusted($items);
    }

    /**
     * @param positive-int $size
     *
     * @return list<static>
     */
    public function chunk(int $size): array
    {
        $chunks = [];

        foreach (array_chunk($this->items, $size) as $chunk) {
            $chunks[] = self::trusted($chunk);
        }

        return $chunks;
    }

    /**
     * @param callable(T, int): bool $predicate
     *
     * @return array{static, static} matching, then the rest
     */
    public function partition(callable $predicate): array
    {
        $matching = [];
        $rest = [];

        foreach ($this->items as $index => $item) {
            if ($predicate($item, $index)) {
                $matching[] = $item;
            } else {
                $rest[] = $item;
            }
        }

        return [self::trusted($matching), self::trusted($rest)];
    }

    /**
     * @template K
     *
     * @param callable(T, int): K $keySelector
     *
     * @return ImmutableMap<K, static>
     */
    public function groupBy(callable $keySelector): ImmutableMap
    {
        $keys = [];
        $groups = [];

        foreach ($this->items as $index => $item) {
            $key = $keySelector($item, $index);
            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            $keys[$hash] ??= $key;
            $groups[$hash][] = $item;
        }

        $pairs = [];

        foreach ($keys as $hash => $key) {
            $pairs[] = [$key, self::trusted($groups[$hash] ?? [])];
        }

        return new ImmutableMap(Pairs::unpair($pairs));
    }

    /**
     * How many elements fall under each key, in order of first appearance.
     *
     * @template K
     *
     * @param callable(T, int): K $keySelector
     *
     * @return ImmutableMap<K, int<1, max>>
     */
    public function countBy(callable $keySelector): ImmutableMap
    {
        $entries = [];

        foreach ($this->items as $index => $item) {
            $key = $keySelector($item, $index);
            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            $entries[$hash] ??= [$key, 0];
            ++$entries[$hash][1];
        }

        return new ImmutableMap(Pairs::unpair($entries));
    }

    /**
     * Folds the elements of each key into one value, in one pass: per-key totals.
     *
     *     $totals = $postings->foldBy(
     *         fn(Posting $p) => $p->amount->currency,
     *         0,
     *         fn(int $sum, Posting $p) => $sum + $p->amount->cents,
     *     ); // ImmutableMap<Currency, int>
     *
     * @template K
     * @template I
     * @template R
     *
     * @param callable(T, int): K $keySelector
     * @param I $initial starting value for every key
     * @param callable(I|R, T, int): R $fold
     *
     * @throws UnsupportedKey when a key is an array
     *
     * @return ImmutableMap<K, R> keys in order of first appearance; every key has been folded at least once
     */
    public function foldBy(callable $keySelector, mixed $initial, callable $fold): ImmutableMap
    {
        $entries = [];

        foreach ($this->items as $index => $item) {
            $key = $keySelector($item, $index);
            $hash = Hash::of($key) ?? throw UnsupportedKey::notHashable(static::class, $key);
            $entries[$hash] = isset($entries[$hash])
                ? [$entries[$hash][0], $fold($entries[$hash][1], $item, $index)]
                : [$key, $fold($initial, $item, $index)];
        }

        return new ImmutableMap(Pairs::unpair($entries));
    }

    /**
     * Later elements win on duplicate keys.
     *
     * @template K
     *
     * @param callable(T, int): K $keySelector
     *
     * @return ImmutableMap<K, T>
     */
    public function keyBy(callable $keySelector): ImmutableMap
    {
        $builder = ImmutableMap::builder();

        foreach ($this->items as $index => $item) {
            $builder->put($keySelector($item, $index), $item);
        }

        /** @var ImmutableMap<K, T> */
        return $builder->build();
    }

    /**
     * Pairs elements by position; stops at the shorter side.
     *
     * @template U
     *
     * @param iterable<U> $other
     *
     * @return ImmutableList<array{T, U}>
     */
    public function zip(iterable $other): self
    {
        $values = [];

        foreach ($other as $value) {
            if (\count($values) === \count($this->items)) {
                break;
            }

            $values[] = $value;
        }

        return self::untyped(array_map(
            static fn(mixed $mine, mixed $theirs): array => [$mine, $theirs],
            \array_slice($this->items, 0, \count($values)),
            $values,
        ));
    }

    public function shuffle(Randomizer $randomizer = new Randomizer()): static
    {
        return self::trusted($randomizer->shuffleArray($this->items));
    }
}
