<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

final readonly class User
{
    public function __construct(public string $name = '') {}
}
