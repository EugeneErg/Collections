<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use ArrayIterator;
use Closure;
use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableSet;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\LazyList;
use EugeneErg\Collections\Tests\Fixture\SmallSet;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LazyList::class)]
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableSet::class)]
#[UsesClass(IntList::class)]
#[UsesClass(Checked::class)]
#[UsesClass(Hash::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(ElementNotFound::class)]
#[UsesClass(InvalidElementType::class)]
final class LazyListTest extends TestCase
{
    /** @var list<int> elements read from numbers() */
    private array $read = [];

    public function testNothingRunsUntilTheResultIsRead(): void
    {
        $lazy = $this->numbers()->filter(static fn(int $n): bool => $n > 1)->map(static fn(int $n): int => $n * 10)->take(2);

        self::assertSame([], $this->read);
        self::assertSame([20, 30], $lazy->toArray());
        self::assertSame([1, 2, 3], $this->read, 'stops at the last element it needs');
    }

    public function testFirstReadsOnlyWhatItNeeds(): void
    {
        self::assertSame(3, $this->numbers()->filter(static fn(int $n): bool => $n > 2)->first());
        self::assertSame([1, 2, 3], $this->read);
    }

    public function testFirstOrNull(): void
    {
        self::assertSame(1, $this->numbers()->firstOrNull());
        self::assertSame([1], $this->read);
        self::assertNull(IntList::empty()->lazy()->firstOrNull());
    }

    public function testFirstOfNothingFails(): void
    {
        $this->expectException(ElementNotFound::class);
        $this->expectExceptionMessage(LazyList::class . ' is empty.');

        IntList::of(1)->lazy()->filter(static fn(int $n): bool => false)->first();
    }

    public function testTake(): void
    {
        self::assertSame([], $this->numbers()->take(0)->toArray());
        self::assertSame([], $this->read);
        self::assertSame([1], $this->numbers()->take(1)->toArray());
        self::assertSame([1], $this->read);
        self::assertSame([1, 2], IntList::of(1, 2)->lazy()->take(5)->toArray());
    }

    public function testTakeWhile(): void
    {
        self::assertSame([1, 2], $this->numbers()->takeWhile(static fn(int $n, int $index): bool => $index < 2)->toArray());
        self::assertSame([1, 2, 3], $this->read);
    }

    public function testDropAndReject(): void
    {
        $lazy = IntList::of(1, 2, 3, 4)->lazy();

        self::assertSame([3, 4], $lazy->drop(2)->toArray());
        self::assertSame([1, 2, 3, 4], $lazy->drop(0)->toArray());
        self::assertSame([1, 3], $lazy->reject(static fn(int $n, int $index): bool => $n % 2 === 0 && $index === $n - 1)->toArray());
    }

    public function testEveryStepCountsItsOwnIndexes(): void
    {
        $indexes = static fn(int $n, int $index): int => $index;
        $lazy = IntList::of(5, 6, 7, 8)->lazy()->drop(2);

        self::assertSame([0, 1], $lazy->map($indexes)->toArray());
        self::assertSame([0, 1], array_keys(iterator_to_array($lazy)));
        self::assertSame([5, 0, 6, 1], IntList::of(5, 6)->lazy()->flatMap(static fn(int $n, int $index): array => ['a' => $n, 'b' => $index])->toArray());
        self::assertSame(1 + 8, $lazy->reduce(static fn(int $sum, int $n, int $index): int => $sum + $n * $index, 1));
    }

    public function testCanBeReadAgain(): void
    {
        $lazy = IntList::of(1, 2)->lazy()->map(static fn(int $n): int => $n + 1);

        self::assertSame($lazy->toArray(), $lazy->toArray());
    }

    public function testFromAnyIterable(): void
    {
        self::assertSame([1, 2], LazyList::from(['a' => 1, 'b' => 2])->toArray());
        self::assertSame([1, 2], LazyList::from(new ArrayIterator([1, 2]))->toArray());

        $again = LazyList::from(static function (): Generator {
            yield 'same key' => 1;
            yield 'same key' => 2;
        });

        self::assertSame([1, 2], $again->toArray());
        self::assertSame([1, 2], $again->toArray(), 'a closure makes a new generator for every reading');
    }

    public function testInto(): void
    {
        $even = static fn(int $n): bool => $n % 2 === 0;

        self::assertTrue(IntList::of(2, 4)->equals(IntList::of(1, 2, 3, 4)->lazy()->filter($even)->into(IntList::class)));
        self::assertTrue(SmallSet::of(2)->equals(SmallSet::of(1, 2, 3)->lazy()->filter($even)->into(SmallSet::class)));
        self::assertSame([1, 2], IntList::of(1, 2)->lazy()->toList()->toArray());
    }

    public function testIntoChecksTheElements(): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage('IntList[1] expects int, got string.');

        LazyList::from([1, 'x'])->into(IntList::class);
    }

    /**
     * @return LazyList<int> 1, 2, 3… without an end, writing down what was read
     */
    private function numbers(): LazyList
    {
        $this->read = [];

        return LazyList::from($this->endless());
    }

    /**
     * @return Closure(): Generator<int, int>
     */
    private function endless(): Closure
    {
        return function (): Generator {
            for ($n = 1; ; ++$n) {
                $this->read[] = $n;

                yield $n;
            }
        };
    }
}
