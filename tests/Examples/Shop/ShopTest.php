<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Shop;

use DomainException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Shop.php';

#[CoversNothing]
final class ShopTest extends TestCase
{
    public function testAddingTheSameProductIncreasesQuantity(): void
    {
        $tea = new Product(new Sku('tea'), 'Tea', 300);
        $cake = new Product(new Sku('cake'), 'Cake', 500);

        $cart = Cart::empty()->add($tea)->add($cake, 2)->add($tea);

        self::assertCount(2, $cart);
        self::assertSame(2, $cart->first()->quantity);
        self::assertSame(1600, $cart->totalCents());
        self::assertSame(1000, $cart->removeProduct(new Sku('tea'))->totalCents());
    }

    public function testInvariantRejectsDuplicateLines(): void
    {
        $tea = new Product(new Sku('tea'), 'Tea', 300);

        $this->expectException(DomainException::class);

        Cart::of(new CartLine($tea, 1), new CartLine($tea, 2));
    }

    public function testMostExpensiveLines(): void
    {
        $cart = Cart::empty()
            ->add(new Product(new Sku('a'), 'A', 100), 5)
            ->add(new Product(new Sku('b'), 'B', 900))
            ->add(new Product(new Sku('c'), 'C', 200), 2);

        $top = $cart->sortBy(static fn(CartLine $line): int => $line->totalCents(), descending: true)->take(2);

        self::assertSame(['b', 'a'], $top->map(static fn(CartLine $line): string => $line->product->sku->value)->toArray());
    }
}
