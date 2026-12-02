<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Blog;

use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableSet;

final readonly class Tag implements Hashable
{
    public string $slug;

    public function __construct(string $name)
    {
        $this->slug = strtolower(trim($name));
    }

    public function identity(): string
    {
        return $this->slug;
    }
}

/**
 * @extends ImmutableSet<Tag>
 */
final readonly class Tags extends ImmutableSet
{
    protected const TYPE = Tag::class;

    public static function fromNames(string ...$names): self
    {
        return self::fromIterable(array_map(static fn(string $name): Tag => new Tag($name), $names));
    }

    /**
     * @return list<string>
     */
    public function slugs(): array
    {
        return $this->map(static fn(Tag $tag): string => $tag->slug)->toArray();
    }
}
