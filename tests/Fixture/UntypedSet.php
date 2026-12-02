<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableSet;

/**
 * Forgot TYPE: must fail at runtime.
 *
 * @extends ImmutableSet<int>
 */
final readonly class UntypedSet extends ImmutableSet {}
