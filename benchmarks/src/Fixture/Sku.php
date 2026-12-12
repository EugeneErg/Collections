<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

use EugeneErg\Collections\Hashable;

final readonly class Sku implements Hashable
{
    public function __construct(public string $value) {}

    public function identity(): string
    {
        return $this->value;
    }
}
