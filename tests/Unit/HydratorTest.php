<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use ArrayIterator;
use EugeneErg\Collections\CollectionKind;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Exception\HydrationFailed;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\NotACollection;
use EugeneErg\Collections\Hydrator;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Tests\Fixture\SmallSet;
use EugeneErg\Collections\Tests\Fixture\Squads;
use EugeneErg\Collections\Tests\Fixture\Teams;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use EugeneErg\Collections\Tests\Fixture\Users;
use EugeneErg\Collections\Tests\Fixture\UsersById;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\Type;
use EugeneErg\Collections\Type\UnionType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Hydrator::class)]
#[CoversClass(HydrationFailed::class)]
#[UsesClass(CollectionShape::class)]
#[UsesClass(CollectionKind::class)]
#[UsesClass(NotACollection::class)]
#[UsesClass(ImmutableList::class)]
#[UsesClass(ImmutableMap::class)]
#[UsesClass(ImmutableSet::class)]
#[UsesClass(IntList::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(UnionType::class)]
#[UsesClass(InvalidElementType::class)]
final class HydratorTest extends TestCase
{
    public function testValuesPassAsTheyAreWithoutConvert(): void
    {
        $list = Hydrator::hydrate(IntList::class, ['a' => 1, 'b' => 2]);

        self::assertSame(IntList::class, $list::class);
        self::assertSame([1, 2], $list->toArray());
    }

    public function testListElementsAreConverted(): void
    {
        $users = Hydrator::hydrate(Users::class, [['name' => 'Ann'], ['name' => 'Bob']], self::users(...));

        self::assertSame(['Ann', 'Bob'], $users->map(static fn(User $user): string => $user->name)->toArray());
    }

    public function testSetElementsAreConverted(): void
    {
        $set = Hydrator::hydrate(SmallSet::class, ['1', '2', '1'], static fn(mixed $raw): mixed => \is_string($raw) ? (int) $raw : $raw);

        self::assertSame([1, 2], $set->toList()->toArray());
    }

    public function testMapKeysAndValuesAreConverted(): void
    {
        $seen = [];
        $map = Hydrator::hydrate(
            UsersById::class,
            new ArrayIterator(['7' => ['name' => 'Ann']]),
            static function (mixed $raw, Type $type, string $path) use (&$seen): mixed {
                $seen[] = [$type instanceof InstanceOfType ? $type->class : $type::class, $path];

                return \is_int($raw) ? new UserId($raw) : self::users($raw);
            },
            'staff',
        );

        self::assertSame('Ann', $map->get(new UserId(7))->name);
        self::assertSame(
            [[UserId::class, 'staff[7]'], [User::class, 'staff[7]']],
            $seen,
        );
    }

    public function testMapWithoutConvert(): void
    {
        $prices = Hydrator::hydrate(Prices::class, ['tea' => 3]);

        self::assertSame(['tea' => 3], $prices->toArray());
    }

    public function testNestedCollectionsAreBuiltWithoutConvert(): void
    {
        $paths = [];
        $teams = Hydrator::hydrate(
            Teams::class,
            ['red' => [['name' => 'Ann']], 'blue' => []],
            static function (mixed $raw, Type $type, string $path) use (&$paths): mixed {
                $paths[] = $path;

                return $type instanceof InstanceOfType && $type->class === User::class ? self::users($raw) : $raw;
            },
            'teams',
        );

        self::assertSame(['teams[red]', 'teams[red][0]', 'teams[blue]'], $paths);
        self::assertSame('Ann', $teams->get('red')->first()->name);
        self::assertTrue($teams->get('blue')->isEmpty());
    }

    public function testUnionWithCollectionIsLeftToConvert(): void
    {
        $types = [];
        $squads = Hydrator::hydrate(
            Squads::class,
            [null, [['name' => 'Ann']]],
            static function (mixed $raw, Type $type) use (&$types): mixed {
                $types[] = $type::class;

                return $raw === null ? null : Hydrator::hydrate(Users::class, $raw, self::users(...));
            },
        );

        self::assertSame([UnionType::class, UnionType::class], $types);
        self::assertNull($squads->get(0));
        self::assertSame('Ann', $squads->get(1)?->first()->name);
    }

    public function testBuiltCollectionIsKept(): void
    {
        $ann = Users::of(new User('Ann'));
        $teams = Hydrator::hydrate(Teams::class, ['red' => $ann], static fn(mixed $raw): mixed => $raw);

        self::assertSame($ann, $teams->get('red'));
    }

    public function testNonStringKeysAppearInPathByType(): void
    {
        $paths = [];
        Hydrator::hydrate(IntList::class, self::objectKeys(), static function (mixed $raw, Type $type, string $path) use (&$paths): mixed {
            $paths[] = $path;

            return $raw;
        });

        self::assertSame(['[' . stdClass::class . ']'], $paths);
    }

    public function testConvertedDataIsChecked(): void
    {
        $this->expectException(InvalidElementType::class);

        Hydrator::hydrate(Users::class, [['name' => 'Ann']]);
    }

    public function testNotIterableRootFails(): void
    {
        $this->expectException(HydrationFailed::class);
        $this->expectExceptionMessage('Hydration expects an array or other iterable to build ' . Users::class . ', got string.');

        Hydrator::hydrate(Users::class, 'Ann');
    }

    public function testNotIterableNestedFailsWithPath(): void
    {
        $this->expectException(HydrationFailed::class);
        $this->expectExceptionMessage('teams[red] expects an array or other iterable to build ' . Users::class . ', got int.');

        Hydrator::hydrate(Teams::class, ['red' => 5], path: 'teams');
    }

    public function testNonCollectionClassFails(): void
    {
        $this->expectException(NotACollection::class);

        /** @phpstan-ignore argument.type, argument.templateType */
        Hydrator::hydrate(stdClass::class, []);
    }

    private static function users(mixed $raw): mixed
    {
        return \is_array($raw) && isset($raw['name']) && \is_string($raw['name']) ? new User($raw['name']) : $raw;
    }

    /**
     * @return Generator<stdClass, int>
     */
    private static function objectKeys(): Generator
    {
        yield new stdClass() => 1;
    }
}
