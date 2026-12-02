<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Shop;

use DomainException;
use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableList;

final readonly class Sku implements Hashable
{
    public function __construct(public string $value) {}

    public function identity(): string
    {
        return $this->value;
    }
}

final readonly class Product
{
    public function __construct(public Sku $sku, public string $title, public int $priceCents) {}
}

final readonly class CartLine
{
    public function __construct(public Product $product, public int $quantity)
    {
        if ($quantity < 1) {
            throw new DomainException('Quantity must be positive.');
        }
    }

    public function totalCents(): int
    {
        return $this->product->priceCents * $this->quantity;
    }

    public function withQuantity(int $quantity): self
    {
        return new self($this->product, $quantity);
    }
}

/**
 * A cart never holds two lines for the same product.
 *
 * @extends ImmutableList<CartLine>
 */
final readonly class Cart extends ImmutableList
{
    protected const TYPE = CartLine::class;

    public function add(Product $product, int $quantity = 1): self
    {
        $index = $this->findIndex(static fn(CartLine $line): bool => $line->product->sku->value === $product->sku->value);

        if ($index === null) {
            return $this->append(new CartLine($product, $quantity));
        }

        $line = $this->get($index);

        return $this->replace($index, $line->withQuantity($line->quantity + $quantity));
    }

    public function removeProduct(Sku $sku): self
    {
        return $this->reject(static fn(CartLine $line): bool => $line->product->sku->value === $sku->value);
    }

    public function totalCents(): int
    {
        return $this->reduce(static fn(int $sum, CartLine $line): int => $sum + $line->totalCents(), 0);
    }

    protected function assertInvariants(): void
    {
        if ($this->count() !== $this->uniqueBy(static fn(CartLine $line): Sku => $line->product->sku)->count()) {
            throw new DomainException('A product appears in two cart lines.');
        }
    }
}
