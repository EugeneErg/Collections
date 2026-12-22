<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

use EugeneErg\Collections\Exception\InvalidTypeDeclaration;

/**
 * Turns a TYPE-style constant (a class name, a scalar keyword, or a non-empty list of them)
 * into a Type, once per class and constant.
 *
 * @internal
 */
final class DeclaredType
{
    /** @var array<string, array<string, Type>> */
    private static array $cache = [];

    private function __construct() {}

    /**
     * @param class-string $owner
     * @param non-empty-string $constant
     *
     * @throws InvalidTypeDeclaration
     */
    public static function of(string $owner, string $constant, mixed $declaration): Type
    {
        return self::$cache[$owner][$constant] ??= self::parse($owner, $constant, $declaration);
    }

    /**
     * @param class-string $owner
     * @param non-empty-string $constant
     *
     * @throws InvalidTypeDeclaration
     */
    private static function parse(string $owner, string $constant, mixed $declaration): Type
    {
        if ($declaration === null) {
            throw InvalidTypeDeclaration::missing($owner, $constant);
        }

        if (\is_string($declaration)) {
            return self::member($owner, $constant, $declaration);
        }

        if (!\is_array($declaration) || $declaration === [] || !array_is_list($declaration)) {
            throw InvalidTypeDeclaration::malformed($owner, $constant);
        }

        $types = [];

        foreach ($declaration as $member) {
            if (!\is_string($member)) {
                throw InvalidTypeDeclaration::malformed($owner, $constant);
            }

            $types[] = self::member($owner, $constant, $member);
        }

        return \count($types) === 1 ? $types[0] : new UnionType($types);
    }

    /**
     * @param class-string $owner
     * @param non-empty-string $constant
     *
     * @throws InvalidTypeDeclaration
     */
    private static function member(string $owner, string $constant, string $name): Type
    {
        $builtin = BuiltinType::tryFrom($name);

        if ($builtin === BuiltinType::Mixed) {
            throw InvalidTypeDeclaration::malformed($owner, $constant);
        }

        return $builtin ?? InstanceOfType::of($name);
    }
}
