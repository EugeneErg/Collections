<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;

/**
 * @extends ImmutableList<int>
 */
readonly class IntList extends ImmutableList
{
    protected const TYPE = 'int';

    /**
     * @return float|int float only on integer overflow
     */
    public function sum(): int|float
    {
        return array_sum($this->toArray());
    }

    /**
     * @throws ElementNotFound on an empty list
     */
    public function average(): float
    {
        if ($this->isEmpty()) {
            throw ElementNotFound::empty(static::class);
        }

        return $this->sum() / $this->count();
    }

    /**
     * @throws ElementNotFound on an empty list
     */
    public function min(): int
    {
        $items = $this->toArray();

        return $items === [] ? throw ElementNotFound::empty(static::class) : min($items);
    }

    /**
     * @throws ElementNotFound on an empty list
     */
    public function max(): int
    {
        $items = $this->toArray();

        return $items === [] ? throw ElementNotFound::empty(static::class) : max($items);
    }
}
