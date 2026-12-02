<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

/**
 * Unique elements in insertion order. Equality as everywhere in the library: strict, and by
 * identity() for objects implementing Hashable.
 *
 * @template-covariant T
 *
 * @extends Collection<int, T>
 */
interface SetCollection extends Collection
{
    public function contains(mixed $value): bool;

    /**
     * @return list<T>
     */
    public function toArray(): array;
}
