<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;

/**
 * @extends ImmutableList<float>
 */
readonly class FloatList extends ImmutableList
{
    protected const TYPE = 'float';

    public function sum(): float
    {
        return (float) array_sum($this->toArray());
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
    public function min(): float
    {
        $items = $this->toArray();

        return $items === [] ? throw ElementNotFound::empty(static::class) : min($items);
    }

    /**
     * @throws ElementNotFound on an empty list
     */
    public function max(): float
    {
        $items = $this->toArray();

        return $items === [] ? throw ElementNotFound::empty(static::class) : max($items);
    }
}
