<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Exception\InvalidTypeDeclaration;
use EugeneErg\Collections\Tests\Fixture\Cat;
use EugeneErg\Collections\Tests\Fixture\Pet;
use EugeneErg\Collections\Tests\Fixture\Status;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use EugeneErg\Collections\Type\UnionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(BuiltinType::class)]
#[CoversClass(InstanceOfType::class)]
#[CoversClass(UnionType::class)]
#[CoversClass(CallbackType::class)]
#[CoversClass(DeclaredType::class)]
#[CoversClass(InvalidTypeDeclaration::class)]
final class TypeTest extends TestCase
{
    /**
     * @return iterable<string, array{BuiltinType, mixed, bool}>
     */
    public static function builtins(): iterable
    {
        yield 'int' => [BuiltinType::Int, 1, true];
        yield 'int rejects numeric string' => [BuiltinType::Int, '1', false];
        yield 'float' => [BuiltinType::Float, 1.0, true];
        yield 'float rejects int' => [BuiltinType::Float, 1, false];
        yield 'string' => [BuiltinType::String, '', true];
        yield 'string rejects Stringable' => [BuiltinType::String, new class {
            public function __toString(): string
            {
                return '';
            }
        }, false];
        yield 'bool' => [BuiltinType::Bool, false, true];
        yield 'bool rejects int' => [BuiltinType::Bool, 0, false];
        yield 'null' => [BuiltinType::Null, null, true];
        yield 'null rejects empty string' => [BuiltinType::Null, '', false];
        yield 'mixed' => [BuiltinType::Mixed, [], true];
    }

    #[DataProvider('builtins')]
    public function testBuiltinTypes(BuiltinType $type, mixed $value, bool $accepts): void
    {
        self::assertSame($accepts, $type->accepts($value));
        self::assertSame($type->value, $type->describe());
    }

    public function testInstanceOf(): void
    {
        self::assertTrue(InstanceOfType::of(Pet::class)->accepts(new Cat()));
        self::assertFalse(InstanceOfType::of(Pet::class)->accepts(new User()));
        self::assertTrue(InstanceOfType::of(Status::class)->accepts(Status::Active));
        self::assertSame(Pet::class, InstanceOfType::of(Pet::class)->describe());
    }

    public function testInstanceOfUnknownClass(): void
    {
        $this->expectException(InvalidTypeDeclaration::class);
        $this->expectExceptionMessage('Class, interface or enum "Nope\Missing" does not exist.');

        InstanceOfType::of('Nope\Missing');
    }

    public function testUnion(): void
    {
        $type = new UnionType([BuiltinType::Int, InstanceOfType::of(User::class)]);

        self::assertTrue($type->accepts(1));
        self::assertTrue($type->accepts(new User()));
        self::assertFalse($type->accepts('1'));
        self::assertSame('int|' . User::class, $type->describe());
    }

    public function testCallback(): void
    {
        $type = new CallbackType(static fn(mixed $value): bool => $value === 'yes', 'yes');

        self::assertTrue($type->accepts('yes'));
        self::assertFalse($type->accepts('no'));
        self::assertSame('yes', $type->describe());
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function declarations(): iterable
    {
        yield 'class' => [User::class, User::class];
        yield 'scalar' => ['int', 'int'];
        yield 'single item list' => [['string'], 'string'];
        yield 'union' => [[User::class, 'null'], User::class . '|null'];
    }

    #[DataProvider('declarations')]
    public function testDeclaredType(mixed $declaration, string $described): void
    {
        self::assertSame($described, DeclaredType::of(self::class, 'TYPE_' . md5(serialize($declaration)), $declaration)->describe());
    }

    public function testDeclaredTypeIsCachedPerClassAndConstant(): void
    {
        $first = DeclaredType::of(self::class, 'CACHED', User::class);

        self::assertSame($first, DeclaredType::of(self::class, 'CACHED', 'int'));
        self::assertNotSame($first, DeclaredType::of(stdClass::class, 'CACHED', User::class));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidDeclarations(): iterable
    {
        yield 'missing' => [null, 'must declare its element type in the BAD_'];
        yield 'mixed is not allowed' => ['mixed', 'must be a class name'];
        yield 'empty list' => [[], 'must be a class name'];
        yield 'map instead of list' => [['a' => 'int'], 'must be a class name'];
        yield 'non-string member' => [[1], 'must be a class name'];
        yield 'number' => [1, 'must be a class name'];
        yield 'type syntax is not parsed' => ['?int', 'does not exist'];
        yield 'unknown class' => ['Nope\Missing', 'does not exist'];
    }

    #[DataProvider('invalidDeclarations')]
    public function testInvalidDeclarations(mixed $declaration, string $message): void
    {
        $this->expectException(InvalidTypeDeclaration::class);
        $this->expectExceptionMessage($message);

        DeclaredType::of(self::class, 'BAD_' . md5(serialize($declaration)), $declaration);
    }
}
