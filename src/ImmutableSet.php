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
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\Type;
use ReflectionClass;

/**
 * Immutable set: unique elements in order of first appearance, type checked at runtime and by PHPStan.
 * Adding an element that is already there changes nothing; equality is strict, and by identity() for
 * objects implementing Hashable. Membership, union, intersection and difference are O(1) per element.
 *
 *     /** @extends ImmutableSet<Tag> *\/
 *     final readonly class Tags extends ImmutableSet
 *     {
 *         protected const TYPE = Tag::class;
 *     }
 *
 * Elements must be hashable: int, string, float, bool, null or objects (not arrays).
 *
 * @template T
 *
 * @implements SetCollection<T>
 */
readonly class ImmutableSet implements SetCollection
{
    /**
     * @var non-empty-list<string>|string|null see stubs/ImmutableSet.stub for the PHPStan type
     */
    protected const TYPE = null;

    /** @var array<int|string, T> elements by hash, in order of first appearance */
    private array $elements;

    /**
     * @param iterable<T> $elements duplicates are dropped, the first occurrence stays; keys are discarded
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     * @throws UnsupportedKey
     */
    final public function __construct(iterable $elements = [])
    {
        $this->elements = self::checked($elements);
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * @return array{elements: list<T>}
     */
    public function __serialize(): array
    {
        return ['elements' => array_values($this->elements)];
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
        $elements = $data['elements'] ?? null;

        if (!\is_array($elements)) {
            throw InvalidSerializedData::missing(static::class, 'elements');
        }

        $this->elements = self::checked($elements);
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    /**
     * What var_dump(), dump() and debuggers show: the elements, without the internal hashes.
     *
     * @return array{count: int<0, max>, elements: list<T>}
     */
    public function __debugInfo(): array
    {
        return ['count' => \count($this->elements), 'elements' => array_values($this->elements)];
    }

    /**
     * @template TItem of T
     *
     * @param TItem ...$elements
     *
     * @return static<TItem>
     */
    public static function of(mixed ...$elements): static
    {
        return new static($elements);
    }

    /**
     * @template TItem of T
     *
     * @param iterable<TItem> $elements
     *
     * @return static<TItem>
     */
    public static function fromIterable(iterable $elements): static
    {
        return new static($elements);
    }

    public static function empty(): static
    {
        return new static();
    }

    /**
     * Collects elements one by one in O(n); duplicates are dropped as they are added.
     *
     * @return SetBuilder<T, static>
     */
    public static function builder(): SetBuilder
    {
        return new SetBuilder(
            static::class,
            static::elementType(),
            static fn(array $elements): static => self::trusted($elements),
        );
    }

    /**
     * What this collection holds: for serializer bridges and other generic code.
     *
     * @throws InvalidTypeDeclaration
     */
    public static function shape(): CollectionShape
    {
        return new CollectionShape(static::class, CollectionKind::Set, static::elementType());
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
     * Domain invariants, checked on every new instance. Throw your own domain exception.
     */
    protected function assertInvariants(): void {}

    /**
     * Validates new elements and adds those not yet in $into.
     *
     * @param iterable<mixed> $values
     * @param array<int|string, T> $into
     *
     * @throws InvalidElementType
     * @throws InvalidTypeDeclaration
     * @throws UnsupportedKey
     *
     * @return array<int|string, T>
     */
    private static function checked(iterable $values, array $into = []): array
    {
        $type = static::elementType();

        foreach ($values as $value) {
            $hash = Hash::of($value);

            if ($hash === null || !$type->accepts($value)) {
                throw Checked::elementError(static::class, $type, $value);
            }

            /** @var T $value accepted by the element type */
            $into[$hash] ??= $value;
        }

        return $into;
    }

    /**
     * A new instance of elements that are already valid: skips the type check, keeps the invariants.
     *
     * @param array<int|string, T> $elements
     */
    private static function trusted(array $elements): static
    {
        $instance = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $instance->initialize($elements);

        return $instance;
    }

    /**
     * Initializes an instance created by trusted() without the constructor. It is the first and only
     * assignment for that instance, which is what readonly allows; PHPStan cannot see that through reflection.
     *
     * @param array<int|string, T> $elements
     */
    private function initialize(array $elements): void
    {
        // @phpstan-ignore property.readOnlyAssignNotInConstructor
        $this->elements = $elements;
        InvariantGuard::check($this, $this->assertInvariants(...));
    }

    public function count(): int
    {
        return \count($this->elements);
    }

    public function isEmpty(): bool
    {
        return $this->elements === [];
    }

    /**
     * @return ArrayIterator<int, T>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator(array_values($this->elements));
    }

    /**
     * @return list<T>
     */
    public function toArray(): array
    {
        return array_values($this->elements);
    }

    /**
     * A chain that runs one element at a time and stops as soon as its result is known.
     *
     * @return LazyList<T>
     */
    public function lazy(): LazyList
    {
        return LazyList::from($this->elements);
    }

    /**
     * @return list<T>
     */
    public function jsonSerialize(): array
    {
        return array_values($this->elements);
    }

    /**
     * @return ImmutableList<T>
     */
    public function toList(): ImmutableList
    {
        return new ImmutableList($this->elements);
    }

    /**
     * O(1).
     */
    public function contains(mixed $value): bool
    {
        $hash = Hash::of($value);

        return $hash !== null && \array_key_exists($hash, $this->elements);
    }

    /**
     * @param iterable<mixed> $values
     */
    public function containsAll(iterable $values): bool
    {
        foreach ($values as $value) {
            if (!$this->contains($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param iterable<mixed> $values
     */
    public function containsAny(iterable $values): bool
    {
        foreach ($values as $value) {
            if ($this->contains($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every element of this set is in $other.
     *
     * @param SetCollection<mixed> $other
     */
    public function isSubsetOf(SetCollection $other): bool
    {
        foreach ($this->elements as $element) {
            if (!$other->contains($element)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Same class and the same elements, order ignored.
     *
     * @param SetCollection<mixed> $other
     */
    public function equals(SetCollection $other): bool
    {
        return $other::class === static::class && $other->count() === \count($this->elements) && $this->isSubsetOf($other);
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @throws ElementNotFound
     *
     * @return T
     */
    public function find(callable $predicate): mixed
    {
        foreach ($this->elements as $element) {
            if ($predicate($element)) {
                return $element;
            }
        }

        throw ElementNotFound::noMatch(static::class);
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @return T|null
     */
    public function findOrNull(callable $predicate): mixed
    {
        foreach ($this->elements as $element) {
            if ($predicate($element)) {
                return $element;
            }
        }

        return null;
    }

    /**
     * @param callable(T): bool $predicate
     */
    public function any(callable $predicate): bool
    {
        foreach ($this->elements as $element) {
            if ($predicate($element)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(T): bool $predicate
     */
    public function all(callable $predicate): bool
    {
        foreach ($this->elements as $element) {
            if (!$predicate($element)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @template R
     *
     * @param callable(R, T): R $reducer
     * @param R $initial
     *
     * @return R
     */
    public function reduce(callable $reducer, mixed $initial): mixed
    {
        $carry = $initial;

        foreach ($this->elements as $element) {
            $carry = $reducer($carry, $element);
        }

        return $carry;
    }

    /**
     * Adds elements that are not there yet; existing ones keep their position.
     *
     * @param T ...$values
     */
    public function with(mixed ...$values): static
    {
        return self::trusted(self::checked($values, $this->elements));
    }

    /**
     * @param mixed ...$values missing values are ignored
     */
    public function without(mixed ...$values): static
    {
        return $this->diff($values);
    }

    /**
     * Elements of this set, then those of the others that are not there yet.
     *
     * @param iterable<T> ...$others
     */
    public function union(iterable ...$others): static
    {
        $elements = $this->elements;

        foreach ($others as $other) {
            $elements = self::checked($other, $elements);
        }

        return self::trusted($elements);
    }

    /**
     * Elements of this set that are in every one of the others; order of this set.
     *
     * @param iterable<mixed> ...$others
     */
    public function intersect(iterable ...$others): static
    {
        $elements = $this->elements;

        foreach ($others as $other) {
            $elements = array_intersect_key($elements, self::hashes($other));
        }

        return self::trusted($elements);
    }

    /**
     * Elements of this set that are in none of the others.
     *
     * @param iterable<mixed> ...$others
     */
    public function diff(iterable ...$others): static
    {
        $elements = $this->elements;

        foreach ($others as $other) {
            $elements = array_diff_key($elements, self::hashes($other));
        }

        return self::trusted($elements);
    }

    /**
     * @param callable(T): bool $predicate
     */
    public function filter(callable $predicate): static
    {
        return self::trusted(array_filter($this->elements, static fn(mixed $element): bool => $predicate($element)));
    }

    /**
     * @param callable(T): bool $predicate
     */
    public function reject(callable $predicate): static
    {
        return self::trusted(array_filter($this->elements, static fn(mixed $element): bool => !$predicate($element)));
    }

    /**
     * Results that are equal collapse into one.
     *
     * @template U
     *
     * @param callable(T): U $mapper
     *
     * @return ImmutableSet<U>
     */
    public function map(callable $mapper): self
    {
        return new self(array_map($mapper, $this->elements));
    }

    /**
     * Maps into a typed set, so the result is checked at runtime.
     *
     * @template C of ImmutableSet<mixed>
     *
     * @param class-string<C> $class
     * @param callable(T): mixed $mapper
     *
     * @return C
     */
    public function mapInto(string $class, callable $mapper): self
    {
        return new $class(array_map($mapper, $this->elements));
    }

    /**
     * @param iterable<mixed> $values
     *
     * @return array<int|string, mixed> the hashable values by hash; others cannot be in a set
     */
    private static function hashes(iterable $values): array
    {
        $hashes = [];

        foreach ($values as $value) {
            $hash = Hash::of($value);

            if ($hash !== null) {
                $hashes[$hash] = $value;
            }
        }

        return $hashes;
    }
}
