<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

/**
 * Runtime description of the values a collection accepts.
 */
interface Type
{
    public function accepts(mixed $value): bool;

    /**
     * Human-readable form used in error messages, e.g. "User|null".
     */
    public function describe(): string;
}
