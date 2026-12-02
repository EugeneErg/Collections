<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\Hashable;

final readonly class AnyId implements Hashable
{
    public function __construct(public int|string $value) {}

    public function identity(): int|string
    {
        return $this->value;
    }
}
