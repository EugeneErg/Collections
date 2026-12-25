<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use Closure;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\ListBuilder;
use EugeneErg\Collections\MapBuilder;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use WeakReference;

/**
 * What a collection keeps in memory, and that special keys survive it.
 */
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[CoversClass(ListBuilder::class)]
#[CoversClass(MapBuilder::class)]
#[CoversClass(Checked::class)]
#[UsesClass(IntList::class)]
#[UsesClass(InvalidElementType::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(DeclaredType::class)]
final class StorageTest extends TestCase
{
    private const FEW_BYTES = 20_000;

    public function testListSharesTheMemoryOfItsArray(): void
    {
        $array = range(1, 10_000);

        self::assertLessThan(self::FEW_BYTES, self::memory(static fn(): object => IntList::fromIterable($array)));
    }

    public function testMapSharesTheMemoryOfItsArray(): void
    {
        $array = [];

        for ($i = 0; $i < 10_000; ++$i) {
            $array["item-{$i}"] = $i;
        }

        self::assertLessThan(self::FEW_BYTES, self::memory(static fn(): object => Prices::fromIterable($array)));

        $map = Prices::fromIterable($array);

        self::assertLessThan(self::FEW_BYTES, self::memory(static fn(): array => $map->toArray()));
    }

    public function testKeysThatPhpArraysCannotHold(): void
    {
        $keys = [null, true, false, 1, '1', 1.0, '', "\0", "\0n", "\0s:1", '-5', -5, 'tea'];
        $pairs = array_map(static fn(mixed $key, int $value): array => [$key, $value], $keys, array_keys($keys));
        $builder = ImmutableMap::builder();

        foreach ($pairs as [$key, $value]) {
            $builder->put($key, $value);
        }

        foreach ([ImmutableMap::fromPairs($pairs), $builder->build()] as $map) {
            self::assertSame($keys, $map->keys()->toArray());
            self::assertSame($pairs, $map->pairs()->toArray());
            self::assertSame($pairs, $map->map(static fn(mixed $value): mixed => $value)->pairs()->toArray());
            self::assertSame($pairs, $map->filter(static fn(): bool => true)->pairs()->toArray());

            foreach ($keys as $value => $key) {
                self::assertSame($value, $map->get($key));
                self::assertFalse($map->without($key)->has($key));
                self::assertCount(\count($keys) - 1, $map->without($key));
            }
        }
    }

    public function testArrayKeyThatIsNotItsOwnHash(): void
    {
        $array = ["\0n" => 1, 'tea' => 2];

        self::assertSame($array, Prices::fromIterable($array)->toArray());
        self::assertSame(1, Prices::fromIterable($array)->get("\0n"));
    }

    public function testRemovedKeyObjectIsReleased(): void
    {
        $key = new stdClass();
        $reference = WeakReference::create($key);
        $map = ImmutableMap::builder()->put($key, 1)->put('tea', 2)->build()->without($key);
        unset($key);

        self::assertCount(1, $map);
        self::assertNull($reference->get());
    }

    public function testBuilderReportsThePositionOfANamedArgument(): void
    {
        $builder = IntList::builder()->add(1);

        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage('IntList[2] expects int, got string.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        $builder->add(...['a' => 2, 'b' => 'x']);
    }

    public function testNullValueIsAValue(): void
    {
        $merge = static fn(mixed $old, mixed $new): string => get_debug_type($old) . '+' . get_debug_type($new);
        $builder = ImmutableMap::builder()->put('a', null);
        $map = $builder->build();

        self::assertTrue($map->has('a'));
        self::assertNull($map->get('a'));
        self::assertTrue($map->equals(ImmutableMap::builder()->put('a', null)->build()));
        self::assertFalse($map->equals(ImmutableMap::builder()->put('b', null)->build()));
        self::assertSame('null+string', $map->withMerged('a', 'x', $merge)->get('a'));
        self::assertSame('null+string', $builder->putMerged('a', 'x', $merge)->build()->get('a'));
    }

    /**
     * @param Closure(): mixed $make
     */
    private static function memory(Closure $make): int
    {
        $make(); // loads the classes, whose memory is not what is measured
        gc_collect_cycles();
        $before = memory_get_usage();
        $kept = $make();
        $used = memory_get_usage() - $before;
        unset($kept);

        return $used;
    }
}
