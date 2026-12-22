<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Type\Type;

/**
 * Mutable collector for an immutable list: add() validates the new elements and appends them in O(1),
 * build() creates the list without checking them again.
 *
 *     $builder = Users::builder();
 *     foreach ($rows as $row) {
 *         $builder->add(User::fromRow($row));
 *     }
 *     $users = $builder->build();
 *
 * Get one from ImmutableList::builder(). The builder stays usable after build().
 *
 * @template T
 *
 * @template-covariant C of ImmutableList<T>
 */
final class ListBuilder implements Countable
{
    /** @var list<T> */
    private array $items = [];

    /**
     * @internal use ImmutableList::builder()
     *
     * @param class-string $class
     * @param Closure(list<T>): C $build
     */
    public function __construct(private readonly string $class, private readonly Type $type, private readonly Closure $build) {}

    /**
     * @param T ...$values
     *
     * @throws InvalidElementType
     *
     * @return self<T, C>
     */
    public function add(mixed ...$values): self
    {
        foreach (array_values($values) as $index => $value) {
            if (!$this->type->accepts($value)) {
                throw InvalidElementType::at($this->class, '[' . (\count($this->items) + $index) . ']', $this->type, $value);
            }
        }

        foreach ($values as $value) {
            $this->items[] = $value;
        }

        return $this;
    }

    /**
     * @param iterable<T> $values
     *
     * @throws InvalidElementType
     *
     * @return self<T, C>
     */
    public function addAll(iterable $values): self
    {
        /** @var T $value accepted by the element type */
        foreach (Checked::items($this->class, $this->type, $values, \count($this->items)) as $value) {
            $this->items[] = $value;
        }

        return $this;
    }

    public function count(): int
    {
        return \count($this->items);
    }

    /**
     * @return C
     */
    public function build(): ImmutableList
    {
        return ($this->build)($this->items);
    }
}
