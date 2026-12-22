<?php

declare(strict_types=1);

// The same tasks in every library, on one machine: php compare.php > results.md
// The best of N runs, in microseconds. "—" means the library has no such thing.

namespace EugeneErg\Collections\Rivals;

use Closure;
use Composer\InstalledVersions;
use Eboreum\Collections\Collection as EboreumCollection;
use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use loophp\collection\Collection as LoophpCollection;
use loophp\collection\Contract\Operation\Sortable;
use Noctud\Collection\Hashable as NoctudHashable;
use Ramsey\Collection\AbstractCollection;
use Ramsey\Collection\Map\TypedMap;

use function Noctud\Collection\listOf;
use function Noctud\Collection\mapOfPairs;
use function Noctud\Collection\mutableListOf;
use function Noctud\Collection\stringMapOf;

require __DIR__ . '/vendor/autoload.php';

final readonly class Sku implements Hashable, NoctudHashable
{
    public function __construct(public string $value) {}

    public function identity(): string
    {
        return $this->value;
    }
}

final readonly class Item
{
    public function __construct(public Sku $sku, public int $price) {}
}

/** @extends ImmutableList<Item> */
final readonly class Items extends ImmutableList
{
    protected const TYPE = Item::class;
}

/** @extends ImmutableMap<Sku, Item> */
final readonly class ItemsBySku extends ImmutableMap
{
    protected const KEY_TYPE = Sku::class;
    protected const VALUE_TYPE = Item::class;
}

/** @extends ImmutableMap<string, int> */
final readonly class Stock extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = 'int';
}

/** @extends AbstractCollection<Item> */
final class RamseyItems extends AbstractCollection
{
    public function getType(): string
    {
        return Item::class;
    }
}

final class EboreumItems extends EboreumCollection
{
    public static function isElementAccepted(mixed $element): bool
    {
        return $element instanceof Item;
    }
}

function best(Closure $task, int $n): float
{
    $best = INF;

    for ($run = $n > 10_000 ? 7 : 60; $run > 0; --$run) {
        $start = hrtime(true);
        $result = $task();
        $best = min($best, hrtime(true) - $start);
        unset($result);
    }

    return $best / 1000;
}

function memory(Closure $build): float
{
    gc_collect_cycles();
    $before = memory_get_usage();
    $kept = $build();
    $used = memory_get_usage() - $before;
    unset($kept);

    return $used / 1024;
}

/** @return array<string, array<string, Closure|null>> tasks by title, then by library */
function tasks(int $n): array
{
    $array = [];
    $stock = [];

    for ($i = 0; $i < $n; ++$i) {
        $array[] = new Item(new Sku("sku-$i"), ($i * 7919) % 1000);
        $stock["sku-$i"] = $i;
    }

    $skus = array_map(static fn(Item $item): Sku => new Sku($item->sku->value), $array);
    $keys = array_keys($stock);
    $expensive = static fn(Item $item): bool => $item->price >= 500;
    $price = static fn(Item $item): int => $item->price;
    $byPrice = static fn(Item $a, Item $b): int => $a->price <=> $b->price;

    $ours = Items::fromIterable($array);
    $noctud = listOf($array);
    $ramsey = new RamseyItems($array);
    $eboreum = new EboreumItems($array);
    $loophp = LoophpCollection::fromIterable($array);

    $ourMap = static function () use ($array): ItemsBySku {
        $builder = ItemsBySku::builder();

        foreach ($array as $item) {
            $builder->put($item->sku, $item);
        }

        return $builder->build();
    };
    $noctudMap = static fn() => mapOfPairs(array_map(static fn(Item $item): array => [$item->sku, $item], $array));
    $ourIndex = $ourMap();
    $noctudIndex = $noctudMap();
    $ourStock = Stock::fromIterable($stock);
    $noctudStock = stringMapOf($stock);
    $ramseyStock = new TypedMap('string', 'int', $stock);

    return [
        'A typed list from an array' => [
            'ours' => static fn() => Items::fromIterable($array),
            'noctud (no type check)' => static fn() => listOf($array),
            'ramsey' => static fn() => new RamseyItems($array),
            'eboreum' => static fn() => new EboreumItems($array),
            'loophp `strict()`' => static fn() => LoophpCollection::fromIterable($array)->strict()->all(),
        ],
        'A list built one element at a time' => [
            'ours' => static function () use ($array) {
                $builder = Items::builder();

                foreach ($array as $item) {
                    $builder->add($item);
                }

                return $builder->build();
            },
            'noctud (no type check)' => static function () use ($array) {
                $list = mutableListOf();

                foreach ($array as $item) {
                    $list->add($item);
                }

                return $list->toImmutable();
            },
            'ramsey' => static function () use ($array) {
                $list = new RamseyItems();

                foreach ($array as $item) {
                    $list->add($item);
                }

                return $list;
            },
            'eboreum' => null,
            'loophp `strict()`' => null,
        ],
        'filter → sort → take 10 → map' => [
            'ours' => static fn() => $ours->filter($expensive)->sortBy($price)->take(10)->map($price)->toArray(),
            'noctud (no type check)' => static fn() => $noctud->filter($expensive)->sortedBy($price)->takeFirst(10)->map($price)->toArray(),
            'ramsey' => static fn() => array_map($price, array_slice($ramsey->filter($expensive)->sort('price')->toArray(), 0, 10)),
            'eboreum' => static fn() => $eboreum->withFiltered($expensive)->toSortedByCallback($byPrice)->withSliced(0, 10)->map($price),
            'loophp `strict()`' => static fn() => $loophp->filter($expensive)->sort(Sortable::BY_VALUES, $byPrice)->limit(10)->map($price)->all(),
        ],
        'filter → map → first' => [
            'ours' => static fn() => $ours->lazy()->filter($expensive)->map($price)->first(),
            'noctud (no type check)' => static fn() => $noctud->asSequence()->filter($expensive)->map($price)->first(),
            'ramsey' => static fn() => $ramsey->filter($expensive)->map($price)->first(),
            'eboreum' => static fn() => $eboreum->withFiltered($expensive)->map($price),
            'loophp `strict()`' => static fn() => $loophp->filter($expensive)->map($price)->first(),
        ],
        'A map with object keys' => [
            'ours' => $ourMap,
            'noctud (no type check)' => $noctudMap,
            'ramsey' => null,
            'eboreum' => null,
            'loophp `strict()`' => null,
        ],
        'n lookups by object key' => [
            'ours' => static function () use ($ourIndex, $skus): void {
                foreach ($skus as $sku) {
                    $ourIndex->get($sku);
                }
            },
            'noctud (no type check)' => static function () use ($noctudIndex, $skus): void {
                foreach ($skus as $sku) {
                    $noctudIndex->get($sku);
                }
            },
            'ramsey' => null,
            'eboreum' => null,
            'loophp `strict()`' => null,
        ],
        'A map string → int' => [
            'ours' => static fn() => Stock::fromIterable($stock),
            'noctud (no type check)' => static fn() => stringMapOf($stock),
            'ramsey' => static fn() => new TypedMap('string', 'int', $stock),
            'eboreum' => null,
            'loophp `strict()`' => null,
        ],
        'n lookups by string key' => [
            'ours' => static function () use ($ourStock, $keys): void {
                foreach ($keys as $key) {
                    $ourStock->get($key);
                }
            },
            'noctud (no type check)' => static function () use ($noctudStock, $keys): void {
                foreach ($keys as $key) {
                    $noctudStock->get($key);
                }
            },
            'ramsey' => static function () use ($ramseyStock, $keys): void {
                foreach ($keys as $key) {
                    $ramseyStock->get($key);
                }
            },
            'eboreum' => null,
            'loophp `strict()`' => null,
        ],
    ];
}

$libraries = ['ours', 'noctud (no type check)', 'ramsey', 'eboreum', 'loophp `strict()`'];
echo 'PHP ', PHP_VERSION;

foreach (['eugeneerg/collections', 'noctud/collection', 'ramsey/collection', 'eboreum/collections', 'loophp/collection'] as $package) {
    echo ', ', $package, ' ', InstalledVersions::getPrettyVersion($package);
}

echo ".\n";

foreach ([10, 1_000, 100_000] as $n) {
    echo "\n### $n elements, µs\n\n| | ", implode(' | ', $libraries), " |\n|---|", str_repeat('---:|', count($libraries)), "\n";

    foreach (tasks($n) as $title => $variants) {
        echo '| ', $title;

        foreach ($libraries as $library) {
            $task = $variants[$library];
            echo ' | ', $task === null ? '—' : number_format(best($task, $n), $n === 10 ? 2 : 1);
        }

        echo " |\n";
    }
}

$array = [];

for ($i = 0; $i < 100_000; ++$i) {
    $array["sku-$i"] = $i;
}

echo "\n### Memory of a map of 100000 string → int, KiB on top of the source array\n\n";
echo '- ours: ', number_format(memory(static fn() => Stock::fromIterable($array))), "\n";
echo '- noctud `stringMapOf()`: ', number_format(memory(static function () use ($array) {
    $map = stringMapOf($array);
    $map->count();

    return $map;
})), "\n";
echo '- noctud `mapOf()`: ', number_format(memory(static function () use ($array) {
    $map = \Noctud\Collection\mapOf($array);
    $map->count();

    return $map;
})), "\n";
echo '- ramsey `TypedMap`: ', number_format(memory(static fn() => new TypedMap('string', 'int', $array))), "\n";
