<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use LogicException;

/**
 * A collection class declares its element type incorrectly. This is a programming error.
 */
final class InvalidTypeDeclaration extends LogicException implements CollectionException
{
    public static function missing(string $owner, string $constant): self
    {
        return new self(\sprintf(
            '%s must declare its element type in the %s constant, or override the type method.',
            $owner,
            $constant,
        ));
    }

    public static function malformed(string $owner, string $constant): self
    {
        return new self(\sprintf(
            '%s::%s must be a class name, one of "int", "float", "string", "bool", "null", or a non-empty list of them.',
            $owner,
            $constant,
        ));
    }

    public static function unknownClass(string $class): self
    {
        return new self(\sprintf('Class, interface or enum "%s" does not exist.', $class));
    }
}
