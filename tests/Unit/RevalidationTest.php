<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\NaturalOrder;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\Tests\Fixture\AcceptCounter;
use EugeneErg\Collections\Tests\Fixture\CountedInts;
use EugeneErg\Collections\Tests\Fixture\CountedMap;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\DeclaredType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Operations check only the elements they add: elements already in a collection were checked once.
 */
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[CoversClass(InvalidElementType::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(CallbackType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
#[UsesClass(NaturalOrder::class)]
final class RevalidationTest extends TestCase
{
    /**
     * @return iterable<string, array{callable(CountedInts): mixed, int}>
     */
    public static function listOperations(): iterable
    {
        yield 'filter' => [static fn(CountedInts $l): mixed => $l->filter(static fn(int $v): bool => $v > 1), 0];
        yield 'reject' => [static fn(CountedInts $l): mixed => $l->reject(static fn(int $v): bool => $v > 1), 0];
        yield 'sort' => [static fn(CountedInts $l): mixed => $l->sort(), 0];
        yield 'sortBy' => [static fn(CountedInts $l): mixed => $l->sortBy(static fn(int $v): int => -$v), 0];
        yield 'reverse' => [static fn(CountedInts $l): mixed => $l->reverse(), 0];
        yield 'slice' => [static fn(CountedInts $l): mixed => $l->slice(1), 0];
        yield 'unique' => [static fn(CountedInts $l): mixed => $l->unique(), 0];
        yield 'remove' => [static fn(CountedInts $l): mixed => $l->remove(0), 0];
        yield 'chunk' => [static fn(CountedInts $l): mixed => $l->chunk(2), 0];
        yield 'partition' => [static fn(CountedInts $l): mixed => $l->partition(static fn(int $v): bool => $v > 1), 0];
        yield 'groupBy' => [static fn(CountedInts $l): mixed => $l->groupBy(static fn(int $v): int => $v % 2), 0];
        yield 'shuffle' => [static fn(CountedInts $l): mixed => $l->shuffle(), 0];
        yield 'append' => [static fn(CountedInts $l): mixed => $l->append(4, 5), 2];
        yield 'appendAll' => [static fn(CountedInts $l): mixed => $l->appendAll([4]), 1];
        yield 'prepend' => [static fn(CountedInts $l): mixed => $l->prepend(0), 1];
        yield 'insert' => [static fn(CountedInts $l): mixed => $l->insert(1, 9), 1];
        yield 'replace' => [static fn(CountedInts $l): mixed => $l->replace(1, 9), 1];
        yield 'concat' => [static fn(CountedInts $l): mixed => $l->concat([4], [5, 6]), 3];
    }

    /**
     * @param callable(CountedInts): mixed $operation
     */
    #[DataProvider('listOperations')]
    public function testListOperationsCheckOnlyNewElements(callable $operation, int $checks): void
    {
        $list = CountedInts::of(1, 2, 3);
        AcceptCounter::$calls = 0;

        $operation($list);

        self::assertSame($checks, AcceptCounter::$calls);
    }

    /**
     * @return iterable<string, array{callable(CountedMap): mixed, int}>
     */
    public static function mapOperations(): iterable
    {
        yield 'filter' => [static fn(CountedMap $m): mixed => $m->filter(static fn(int $v): bool => $v > 1), 0];
        yield 'reject' => [static fn(CountedMap $m): mixed => $m->reject(static fn(int $v): bool => $v > 1), 0];
        yield 'without' => [static fn(CountedMap $m): mixed => $m->without('a'), 0];
        yield 'sortByKey' => [static fn(CountedMap $m): mixed => $m->sortByKey(), 0];
        yield 'sortByValue' => [static fn(CountedMap $m): mixed => $m->sortByValue(), 0];
        yield 'with' => [static fn(CountedMap $m): mixed => $m->with('d', 4), 1];
        yield 'withAll' => [static fn(CountedMap $m): mixed => $m->withAll([['d', 4], ['a', 0]]), 2];
        yield 'merge' => [static fn(CountedMap $m): mixed => $m->merge(ImmutableMap::fromIterable(['d' => 4])), 1];
    }

    /**
     * @param callable(CountedMap): mixed $operation
     */
    #[DataProvider('mapOperations')]
    public function testMapOperationsCheckOnlyNewEntries(callable $operation, int $checks): void
    {
        $map = CountedMap::fromIterable(['a' => 1, 'b' => 2, 'c' => 3]);
        AcceptCounter::$calls = 0;

        $operation($map);

        self::assertSame($checks, AcceptCounter::$calls);
    }

    /**
     * @return iterable<string, array{callable(CountedInts): mixed, string}>
     */
    public static function invalidAdditions(): iterable
    {
        yield 'append' => [static fn(CountedInts $l): mixed => $l->append(4, 'x'), '[4]']; // @phpstan-ignore argument.type (runtime check under test)
        yield 'appendAll' => [static fn(CountedInts $l): mixed => $l->appendAll(['x']), '[3]']; // @phpstan-ignore argument.type (runtime check under test)
        yield 'prepend' => [static fn(CountedInts $l): mixed => $l->prepend(0, 'x'), '[1]']; // @phpstan-ignore argument.type (runtime check under test)
        yield 'insert' => [static fn(CountedInts $l): mixed => $l->insert(2, 'x'), '[2]']; // @phpstan-ignore argument.type (runtime check under test)
        yield 'replace' => [static fn(CountedInts $l): mixed => $l->replace(1, 'x'), '[1]']; // @phpstan-ignore argument.type (runtime check under test)
        yield 'concat' => [static fn(CountedInts $l): mixed => $l->concat([4], ['x']), '[4]']; // @phpstan-ignore argument.type (runtime check under test)
    }

    /**
     * @param callable(CountedInts): mixed $operation
     */
    #[DataProvider('invalidAdditions')]
    public function testErrorsPointAtThePositionInTheResult(callable $operation, string $position): void
    {
        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(CountedInts::class . $position . ' expects int, got string.');

        $operation(CountedInts::of(1, 2, 3));
    }

    public function testMergeChecksTheOtherMaps(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        CountedMap::empty()->merge(ImmutableMap::fromIterable(['a' => 'x']));
    }
}
