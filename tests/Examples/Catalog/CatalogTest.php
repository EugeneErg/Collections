<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Catalog;

use DomainException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Catalog.php';

#[CoversNothing]
final class CatalogTest extends TestCase
{
    private Categories $tree;

    protected function setUp(): void
    {
        $this->tree = Categories::of(
            new Category('books', 'Books', Categories::of(
                new Category('fiction', 'Fiction', Categories::of(new Category('sci-fi', 'Sci-fi'))),
                new Category('history', 'History'),
            )),
            new Category('music', 'Music'),
        );
    }

    public function testFlattenAndDepth(): void
    {
        self::assertSame(
            ['books', 'fiction', 'sci-fi', 'history', 'music'],
            $this->tree->flatten()->map(static fn(Category $c): string => $c->slug)->toArray(),
        );
        self::assertSame(3, $this->tree->first()->depth());
    }

    public function testFindByPath(): void
    {
        self::assertSame('Sci-fi', $this->tree->findByPath(['books', 'fiction', 'sci-fi'])?->title);
        self::assertNull($this->tree->findByPath(['books', 'poetry']));
    }

    public function testDeepUpdateRebuildsOnlyThePath(): void
    {
        $updated = $this->tree->updateAt(['books', 'fiction', 'sci-fi'], static fn(Category $c): Category => $c->withTitle('Science fiction'));

        self::assertSame('Science fiction', $updated->findByPath(['books', 'fiction', 'sci-fi'])?->title);
        self::assertSame('Sci-fi', $this->tree->findByPath(['books', 'fiction', 'sci-fi'])?->title, 'the original is unchanged');
        self::assertSame($this->tree->get(1), $updated->get(1), 'untouched branches are shared');
    }

    public function testUnknownPath(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No category "poetry".');

        $this->tree->updateAt(['books', 'poetry'], static fn(Category $c): Category => $c);
    }

    public function testSiblingSlugsAreUnique(): void
    {
        $this->expectException(DomainException::class);

        $this->tree->updateAt(['books'], static fn(Category $c): Category => $c->withChildren($c->children->append(new Category('history', 'Again'))));
    }

    public function testCategoriesAreComparedByInstanceUnlessHashable(): void
    {
        // A tree node is a value without identity(): two equal-looking nodes are different elements.
        self::assertFalse($this->tree->contains(new Category('music', 'Music')));
        self::assertTrue($this->tree->contains($this->tree->get(1)));
    }
}
