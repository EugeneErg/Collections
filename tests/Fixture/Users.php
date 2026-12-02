<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<User>
 */
final readonly class Users extends ImmutableList
{
    protected const TYPE = User::class;
}
