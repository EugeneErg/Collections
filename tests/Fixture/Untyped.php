<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * Forgot to declare TYPE: must fail at runtime.
 *
 * @extends ImmutableList<User>
 */
final readonly class Untyped extends ImmutableList {}
