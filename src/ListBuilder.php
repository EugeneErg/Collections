<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Closure;
use Countable;
use EugeneErg\Collections\Exception\InvalidElementType;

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
     * @param Closure(iterable<mixed>, int): list<T> $check
     * @param Closure(list<T>): C $build
     */
    public function __construct(private readonly Closure $check, private readonly Closure $build) {}

    /**
     * @param T ...$values
     *
     * @throws InvalidElementType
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
     *
     * @return self<T, C>
     */
    public function addAll(iterable $values): self
    {
        foreach (($this->check)($values, count($this->items)) as $value) {
            $this->items[] = $value;
        }

        return $this;
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return C
     */
    public function build(): ImmutableList
    {
        return ($this->build)($this->items);
    }
}
