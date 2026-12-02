<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

use EugeneErg\Collections\Exception\InvalidTypeDeclaration;

final readonly class InstanceOfType implements Type
{
    /**
     * @param class-string $class
     */
    private function __construct(public string $class) {}

    /**
     * @throws InvalidTypeDeclaration when no such class, interface or enum exists
     */
    public static function of(string $class): self
    {
        if (!class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
            throw InvalidTypeDeclaration::unknownClass($class);
        }

        return new self($class);
    }

    public function accepts(mixed $value): bool
    {
        return $value instanceof $this->class;
    }

    public function describe(): string
    {
        return $this->class;
    }
}
