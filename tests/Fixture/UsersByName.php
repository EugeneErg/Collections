<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * @extends ImmutableMap<string, User>
 */
final readonly class UsersByName extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = User::class;
}
