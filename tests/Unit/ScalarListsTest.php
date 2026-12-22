<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\FloatList;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\StringList;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(IntList::class)]
#[CoversClass(FloatList::class)]
#[CoversClass(StringList::class)]
#[UsesClass(ImmutableList::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(ElementNotFound::class)]
#[UsesClass(InvalidElementType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
final class ScalarListsTest extends TestCase
{
    public function testIntList(): void
    {
        $list = IntList::of(3, 1, 2);

        self::assertSame(6, $list->sum());
        self::assertSame(2.0, $list->average());
        self::assertSame(1, $list->min());
        self::assertSame(3, $list->max());
        self::assertSame(0, IntList::empty()->sum());
    }

    public function testIntListRejectsFloats(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        IntList::of(1, 1.5);
    }

    public function testFloatList(): void
    {
        $list = FloatList::of(1.5, 0.5, 2.5);

        self::assertSame(4.5, $list->sum());
        self::assertSame(1.5, $list->average());
        self::assertSame(0.5, $list->min());
        self::assertSame(2.5, $list->max());
        self::assertSame(0.0, FloatList::empty()->sum());
    }

    public function testStringList(): void
    {
        self::assertSame('a, b', StringList::of('a', 'b')->join(', '));
        self::assertSame('ab', StringList::of('a', 'b')->join());
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function emptyAggregates(): iterable
    {
        yield 'int average' => [static fn(): float => IntList::empty()->average()];
        yield 'int min' => [static fn(): int => IntList::empty()->min()];
        yield 'int max' => [static fn(): int => IntList::empty()->max()];
        yield 'float average' => [static fn(): float => FloatList::empty()->average()];
        yield 'float min' => [static fn(): float => FloatList::empty()->min()];
        yield 'float max' => [static fn(): float => FloatList::empty()->max()];
    }

    /**
     * @param callable(): mixed $aggregate
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('emptyAggregates')]
    public function testAggregatesOfEmptyListFail(callable $aggregate): void
    {
        $this->expectException(ElementNotFound::class);

        $aggregate();
    }
}
