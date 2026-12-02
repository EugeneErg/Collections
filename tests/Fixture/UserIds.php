<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableSet;

/**
 * @extends ImmutableSet<UserId>
 */
final readonly class UserIds extends ImmutableSet
{
    protected const TYPE = UserId::class;
}
