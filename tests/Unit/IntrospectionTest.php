<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\CollectionKind;
use EugeneErg\Collections\CollectionShape;
use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Exception\NotACollection;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\Tests\Fixture\NamesByUser;
use EugeneErg\Collections\Tests\Fixture\Pets;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Tests\Fixture\SmallSet;
use EugeneErg\Collections\Tests\Fixture\Untyped;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\Users;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\UnionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(CollectionShape::class)]
#[CoversClass(CollectionKind::class)]
#[CoversClass(NotACollection::class)]
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[CoversClass(ImmutableSet::class)]
#[UsesClass(IntList::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(UnionType::class)]
#[UsesClass(InvalidTypeDeclaration::class)]
#[UsesClass(UnsupportedKey::class)]
final class IntrospectionTest extends TestCase
{
    public function testListShape(): void
    {
        $shape = CollectionShape::of(Users::class);

        self::assertSame(Users::class, $shape->class);
        self::assertSame(CollectionKind::List, $shape->kind);
        self::assertInstanceOf(InstanceOfType::class, $shape->valueType);
        self::assertSame(User::class, $shape->valueType->class);
        self::assertNull($shape->keyType);
        self::assertSame(Users::class, Users::shape()->class);
    }

    public function testBuiltInListShape(): void
    {
        $shape = IntList::shape();

        self::assertSame(IntList::class, $shape->class);
        self::assertSame(BuiltinType::Int, $shape->valueType);
    }

    public function testUnionShape(): void
    {
        $type = CollectionShape::of(Pets::class)->valueType;

        self::assertInstanceOf(UnionType::class, $type);
        self::assertCount(2, $type->types);
    }

    public function testMapShape(): void
    {
        $shape = CollectionShape::of(NamesByUser::class);

        self::assertSame(NamesByUser::class, $shape->class);
        self::assertSame(CollectionKind::Map, $shape->kind);
        self::assertSame(BuiltinType::String, $shape->valueType);
        self::assertInstanceOf(InstanceOfType::class, $shape->keyType);
        self::assertSame(User::class, $shape->keyType->class);
    }

    public function testSetShape(): void
    {
        $shape = CollectionShape::of(SmallSet::class);

        self::assertSame(SmallSet::class, $shape->class);
        self::assertSame(CollectionKind::Set, $shape->kind);
        self::assertSame(BuiltinType::Int, $shape->valueType);
        self::assertNull($shape->keyType);
    }

    public function testShapeOfBadDeclarationFails(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);

        CollectionShape::of(Untyped::class);
    }

    public function testShapeOfNonCollectionFails(): void
    {
        $this->expectException(NotACollection::class);
        $this->expectExceptionMessage('"stdClass" is not an ImmutableList, ImmutableMap or ImmutableSet.');

        CollectionShape::of(stdClass::class);
    }

    public function testIsCollection(): void
    {
        self::assertTrue(CollectionShape::isCollection(Users::class));
        self::assertTrue(CollectionShape::isCollection(Prices::class));
        self::assertTrue(CollectionShape::isCollection(SmallSet::class));
        self::assertFalse(CollectionShape::isCollection(stdClass::class));
        self::assertFalse(CollectionShape::isCollection('No\Such\Class'));
    }

    public function testListDebugInfo(): void
    {
        self::assertSame(['count' => 2, 'items' => [1, 2]], IntList::of(1, 2)->__debugInfo());
    }

    public function testSetDebugInfo(): void
    {
        self::assertSame(['count' => 2, 'elements' => [3, 1]], SmallSet::of(3, 1, 3)->__debugInfo());
    }

    public function testMapDebugInfoWithArrayKeys(): void
    {
        self::assertSame(['count' => 1, 'entries' => ['tea' => 3]], Prices::fromIterable(['tea' => 3])->__debugInfo());
    }

    public function testMapDebugInfoWithObjectKeys(): void
    {
        $ann = new User('Ann');

        self::assertSame(
            ['count' => 1, 'entries' => [['key' => $ann, 'value' => 'admin']]],
            NamesByUser::fromPairs([[$ann, 'admin']])->__debugInfo(),
        );
    }

    public function testVarDumpUsesDebugInfo(): void
    {
        ob_start();
        var_dump(IntList::of(7));
        $dump = (string) ob_get_clean();

        self::assertStringContainsString('["items"]', $dump);
        self::assertStringNotContainsString('hashes', $dump);
    }
}
