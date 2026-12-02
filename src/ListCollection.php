<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;

/**
 * Ordered sequence indexed 0..count-1.
 *
 * @template-covariant T
 *
 * @extends Collection<int, T>
 */
interface ListCollection extends Collection
{
    /**
     * @throws ElementNotFound
     *
     * @return T
     */
    public function get(int $index): mixed;

    /**
     * @return T|null
     */
    public function getOrNull(int $index): mixed;

    /**
     * @throws ElementNotFound
     *
     * @return T
     */
    public function first(): mixed;

    /**
     * @return T|null
     */
    public function firstOrNull(): mixed;

    /**
     * @throws ElementNotFound
     *
     * @return T
     */
    public function last(): mixed;

    /**
     * @return T|null
     */
    public function lastOrNull(): mixed;

    public function contains(mixed $value): bool;

    public function indexOf(mixed $value): ?int;

    /**
     * @return list<T>
     */
    public function toArray(): array;
}
