<?php

declare(strict_types=1);

namespace OpenTweet\DTOs;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * A typed, iterable collection of {@see Post} objects with pagination metadata.
 *
 * @implements IteratorAggregate<int, Post>
 */
final readonly class PostCollection implements Countable, IteratorAggregate
{
    /**
     * @param  Post[]  $posts
     */
    public function __construct(
        public array $posts,
        public Pagination $pagination,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            posts: array_map(
                static fn (array $post): Post => Post::fromArray($post),
                $data['posts'],
            ),
            pagination: Pagination::fromArray($data['pagination']),
        );
    }

    public function count(): int
    {
        return count($this->posts);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->posts);
    }
}
