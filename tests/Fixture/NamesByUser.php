<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * @extends ImmutableMap<User, string>
 */
final readonly class NamesByUser extends ImmutableMap
{
    protected const KEY_TYPE = User::class;
    protected const VALUE_TYPE = 'string';
}
