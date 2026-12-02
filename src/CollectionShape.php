<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\NotACollection;
use EugeneErg\Collections\Type\Type;

/**
 * What a collection class holds, for code that builds or inspects collections generically:
 * serializer bridges, mappers, form handlers.
 *
 *     $shape = CollectionShape::of(Users::class);
 *     $shape->kind;       // CollectionKind::List
 *     $shape->valueType;  // InstanceOfType(User::class)
 */
final readonly class CollectionShape
{
    /**
     * @param class-string<ImmutableList<mixed>|ImmutableMap<mixed, mixed>|ImmutableSet<mixed>> $class
     * @param Type $valueType type of list and set elements, or of map values
     * @param Type|null $keyType type of map keys; null for lists and sets
     */
    public function __construct(
        public string $class,
        public CollectionKind $kind,
        public Type $valueType,
        public ?Type $keyType = null,
    ) {}

    /**
     * @throws NotACollection when the class is not an ImmutableList, ImmutableMap or ImmutableSet
     * @throws InvalidTypeDeclaration when the collection declares its types incorrectly
     */
    public static function of(string $class): self
    {
        return match (true) {
            is_a($class, ImmutableList::class, true) => $class::shape(),
            is_a($class, ImmutableMap::class, true) => $class::shape(),
            is_a($class, ImmutableSet::class, true) => $class::shape(),
            default => throw NotACollection::of($class),
        };
    }

    /**
     * Whether a class is a collection of this library, without describing it.
     */
    public static function isCollection(string $class): bool
    {
        return is_a($class, ImmutableList::class, true)
            || is_a($class, ImmutableMap::class, true)
            || is_a($class, ImmutableSet::class, true);
    }
}
