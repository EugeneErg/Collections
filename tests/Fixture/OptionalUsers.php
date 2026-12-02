<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<User|null>
 */
final readonly class OptionalUsers extends ImmutableList
{
    protected const TYPE = [User::class, 'null'];
}
