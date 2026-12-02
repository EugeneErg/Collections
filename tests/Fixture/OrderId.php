<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\Hashable;

final readonly class OrderId implements Hashable
{
    public function __construct(public int $value) {}

    public function identity(): int
    {
        return $this->value;
    }
}
