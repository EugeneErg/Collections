<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Type\Type;

/**
 * Mutable collector for an immutable set: add() validates new elements and drops duplicates in O(1),
 * build() creates the set without checking the elements again.
 *
 * Get one from ImmutableSet::builder(). The builder stays usable after build().
 *
 * @template T
 *
 * @template-covariant C of ImmutableSet<T>
 */
final class SetBuilder implements Countable
{
    /** @var array<int|string, T> */
    private array $elements = [];

    /**
     * @internal use ImmutableSet::builder()
     *
     * @param class-string $class
     * @param Closure(array<int|string, T>): C $build
     */
    public function __construct(private readonly string $class, private readonly Type $type, private readonly Closure $build) {}

    /**
     * @param T ...$values
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     *
     * @return self<T, C>
     */
    public function add(mixed ...$values): self
    {
        return $this->addAll($values);
    }

    /**
     * @param iterable<T> $values
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     *
     * @return self<T, C>
     */
    public function addAll(iterable $values): self
    {
        $checked = [];

        foreach ($values as $value) {
            $hash = Hash::of($value);

            if ($hash === null || !$this->type->accepts($value)) {
                throw Checked::elementError($this->class, $this->type, $value);
            }

            $checked[$hash] ??= $value;
        }

        // Added only when all of them are valid, and in place: copying $this->elements on every add()
        // would make building a set O(n²).
        foreach ($checked as $hash => $value) {
            $this->elements[$hash] ??= $value;
        }

        return $this;
    }

    public function count(): int
    {
        return \count($this->elements);
    }

    /**
     * @return C
     */
    public function build(): ImmutableSet
    {
        return ($this->build)($this->elements);
    }
}
