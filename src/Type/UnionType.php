<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

final readonly class UnionType implements Type
{
    /**
     * @param non-empty-list<Type> $types
     */
    public function __construct(public array $types) {}

    public function accepts(mixed $value): bool
    {
        foreach ($this->types as $type) {
            if ($type->accepts($value)) {
                return true;
            }
        }

        return false;
    }

    public function describe(): string
    {
        return implode('|', array_map(static fn(Type $type): string => $type->describe(), $this->types));
    }
}
