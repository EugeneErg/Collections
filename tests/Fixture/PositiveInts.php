<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\Type;

/**
 * A type TYPE cannot express: the elementType() escape hatch.
 *
 * @extends ImmutableList<positive-int>
 */
final readonly class PositiveInts extends ImmutableList
{
    protected static function elementType(): Type
    {
        return new CallbackType(static fn(mixed $value): bool => \is_int($value) && $value > 0, 'positive-int');
    }
}
