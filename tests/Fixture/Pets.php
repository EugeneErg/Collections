<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Cat|Dog>
 */
final readonly class Pets extends ImmutableList
{
    protected const TYPE = [Cat::class, Dog::class];
}
