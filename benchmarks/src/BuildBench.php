<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks;

use EugeneErg\Collections\Benchmarks\Fixture\Item;
use EugeneErg\Collections\Benchmarks\Fixture\Items;
use EugeneErg\Collections\Benchmarks\Fixture\RamseyItems;
use PhpBench\Attributes as Bench;

/**
 * Building a list of n objects: from an array at once, and one element at a time.
 */
#[Bench\BeforeMethods('setUp')]
#[Bench\Iterations(3)]
#[Bench\Revs(20)]
#[Bench\Warmup(1)]
#[Bench\OutputTimeUnit('milliseconds', precision: 3)]
#[Bench\Groups(['build'])]
final class BuildBench
{
    /** @var list<Item> */
    private array $items = [];

    /** @param array{n: int} $params */
    public function setUp(array $params): void
    {
        $this->items = Item::many($params['n']);
    }

    /** @return iterable<string, array{n: int}> */
    public function sizes(): iterable
    {
        yield '10' => ['n' => 10];
        yield '1k' => ['n' => 1_000];
        yield '100k' => ['n' => 100_000];
    }

    /** @return iterable<string, array{n: int}> */
    public function smallSizes(): iterable
    {
        yield '10' => ['n' => 10];
        yield '1k' => ['n' => 1_000];
    }

    #[Bench\ParamProviders('sizes')]
    public function benchArrayCopy(): void
    {
        $copy = [];

        foreach ($this->items as $item) {
            $copy[] = $item;
        }
    }

    #[Bench\ParamProviders('sizes')]
    public function benchFromIterable(): void
    {
        Items::fromIterable($this->items);
    }

    #[Bench\ParamProviders('sizes')]
    public function benchBuilder(): void
    {
        $builder = Items::builder();

        foreach ($this->items as $item) {
            $builder->add($item);
        }

        $builder->build();
    }

    #[Bench\ParamProviders('sizes')]
    public function benchRamseyFromArray(): void
    {
        new RamseyItems($this->items);
    }

    /** O(n²): every append() copies; shown to explain why builders exist. */
    #[Bench\ParamProviders('smallSizes')]
    public function benchAppendInLoop(): void
    {
        $items = Items::empty();

        foreach ($this->items as $item) {
            $items = $items->append($item);
        }
    }
}
