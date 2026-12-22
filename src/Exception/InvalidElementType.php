<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use EugeneErg\Collections\Type\Type;
use InvalidArgumentException;

final class InvalidElementType extends InvalidArgumentException implements CollectionException
{
    public static function at(string $collection, string $position, Type $expected, mixed $actual): self
    {
        return new self(\sprintf(
            '%s%s expects %s, got %s.',
            $collection,
            $position,
            $expected->describe(),
            get_debug_type($actual),
        ));
    }
}
