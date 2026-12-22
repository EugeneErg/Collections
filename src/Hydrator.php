<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\CollectionException;
use EugeneErg\Collections\Exception\HydrationFailed;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;

/**
 * Builds a collection from raw data such as decoded JSON, framework-agnostic.
 *
 * Every element (and every map key and value) is passed to $convert together with the type the
 * collection expects and its path, so the caller decides how to turn raw data into objects:
 *
 *     $users = Hydrator::hydrate(Users::class, json_decode($json, true), fn(mixed $raw, Type $type) => match (true) {
 *         $type instanceof InstanceOfType && $type->class === User::class => new User($raw['name']),
 *         default => $raw,
 *     });
 *
 * Nested collections are built recursively without calling $convert for them. The result is created
 * through the collection's factory, so types and invariants are checked as usual.
 */
final class Hydrator
{
    private function __construct() {}

    /**
     * @template C of ImmutableList|ImmutableMap|ImmutableSet
     *
     * @param class-string<C> $class
     * @param (callable(mixed, Type, string): mixed)|null $convert value, expected type, path; null keeps values as they are
     * @param string $path where $raw comes from, for error messages, e.g. "order.lines"
     *
     * @throws HydrationFailed when $raw, or the data of a nested collection, is not iterable
     * @throws CollectionException when the converted data does not fit the collection
     *
     * @return C
     */
    public static function hydrate(string $class, mixed $raw, ?callable $convert = null, string $path = ''): ImmutableList|ImmutableMap|ImmutableSet
    {
        if (!is_iterable($raw)) {
            throw HydrationFailed::notIterable($class, $path, $raw);
        }

        $shape = CollectionShape::of($class);
        $convert ??= static fn(mixed $value): mixed => $value;

        if (is_a($class, ImmutableMap::class, true)) {
            /** @var Type $keyType a map shape always has one */
            $keyType = $shape->keyType;
            $pairs = [];

            foreach ($raw as $key => $value) {
                $at = self::at($path, $key);
                $pairs[] = [self::value($key, $keyType, $at, $convert), self::value($value, $shape->valueType, $at, $convert)];
            }

            // static<K, V> is rebuilt from ImmutableMap, so PHPStan loses C; the class is still $class
            return $class::fromPairs($pairs); // @phpstan-ignore return.type
        }

        $items = [];

        foreach ($raw as $key => $value) {
            $items[] = self::value($value, $shape->valueType, self::at($path, $key), $convert);
        }

        return $class::fromIterable($items);
    }

    /**
     * @param callable(mixed, Type, string): mixed $convert
     *
     * @throws HydrationFailed
     * @throws CollectionException
     */
    private static function value(mixed $value, Type $type, string $path, callable $convert): mixed
    {
        if ($type instanceof InstanceOfType && CollectionShape::isCollection($type->class) && !$value instanceof $type->class) {
            /** @var class-string<ImmutableList<mixed>|ImmutableMap<mixed, mixed>|ImmutableSet<mixed>> $class */
            $class = $type->class;

            return self::hydrate($class, $value, $convert, $path);
        }

        return $convert($value, $type, $path);
    }

    private static function at(string $path, mixed $key): string
    {
        return $path . '[' . (\is_int($key) || \is_string($key) ? $key : get_debug_type($key)) . ']';
    }
}
