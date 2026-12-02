<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Blog;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/Blog.php';

#[CoversNothing]
final class BlogTest extends TestCase
{
    public function testTagsAreUniqueByNormalizedName(): void
    {
        self::assertSame(['php', 'ddd'], Tags::fromNames('PHP', ' php ', 'DDD')->slugs());
    }

    public function testSetOperations(): void
    {
        $post = Tags::fromNames('php', 'ddd', 'testing');
        $filter = Tags::fromNames('DDD', 'php', 'rust');

        self::assertSame(['php', 'ddd', 'testing', 'rust'], $post->union($filter)->slugs());
        self::assertSame(['php', 'ddd'], $post->intersect($filter)->slugs());
        self::assertSame(['testing'], $post->diff($filter)->slugs());
    }

    public function testAddingAnExistingTagChangesNothing(): void
    {
        self::assertSame(['php'], Tags::fromNames('php')->with(new Tag('PHP'))->slugs());
    }

    public function testMembershipIsByNormalizedName(): void
    {
        self::assertTrue(Tags::fromNames('PHP')->contains(new Tag(' php ')));
    }
}
