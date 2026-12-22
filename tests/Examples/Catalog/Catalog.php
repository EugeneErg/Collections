<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Catalog;

use DomainException;
use EugeneErg\Collections\ImmutableList;

final readonly class Category
{
    public function __construct(public string $slug, public string $title, public Categories $children = new Categories()) {}

    public function withChildren(Categories $children): self
    {
        return new self($this->slug, $this->title, $children);
    }

    public function withTitle(string $title): self
    {
        return new self($this->slug, $title, $this->children);
    }

    public function depth(): int
    {
        return 1 + $this->children->reduce(static fn(int $max, Category $c): int => max($max, $c->depth()), 0);
    }
}

/**
 * Siblings never share a slug.
 *
 * @extends ImmutableList<Category>
 */
final readonly class Categories extends ImmutableList
{
    protected const TYPE = Category::class;

    /**
     * Every category in the tree, depth first.
     */
    public function flatten(): self
    {
        // flatMap() returns a plain list; fromIterable() brings back the domain type.
        return self::fromIterable($this->flatMap(static fn(Category $c): array => [$c, ...$c->children->flatten()]));
    }

    /**
     * @param list<string> $path slugs from the root
     */
    public function findByPath(array $path): ?Category
    {
        $slug = array_shift($path);
        $found = $this->findOrNull(static fn(Category $c): bool => $c->slug === $slug);

        return $found === null || $path === [] ? $found : $found->children->findByPath($path);
    }

    /**
     * Replaces the category at the path, rebuilding its ancestors.
     *
     * @param list<string> $path
     * @param callable(Category): Category $update
     */
    public function updateAt(array $path, callable $update): self
    {
        $slug = array_shift($path);

        if ($this->findIndex(static fn(Category $c): bool => $c->slug === $slug) === null) {
            throw new DomainException(\sprintf('No category "%s".', $slug));
        }

        // Replace the matching element: mapInto() the own class keeps the domain type and checks invariants.
        return $this->mapInto(self::class, static fn(Category $c): Category => match (true) {
            $c->slug !== $slug => $c,
            $path === [] => $update($c),
            default => $c->withChildren($c->children->updateAt($path, $update)),
        });
    }

    protected function assertInvariants(): void
    {
        if ($this->count() !== $this->uniqueBy(static fn(Category $c): string => $c->slug)->count()) {
            throw new DomainException('Duplicate sibling slug.');
        }
    }
}
