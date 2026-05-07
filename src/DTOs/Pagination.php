<?php

declare(strict_types=1);

namespace OpenTweet\DTOs;

/**
 * Pagination metadata returned by list endpoints.
 */
final readonly class Pagination
{
    public function __construct(
        public int $page,
        public int $limit,
        public int $total,
        public int $pages,
    ) {}

    /**
     * @param  array<string, int>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            page:  $data['page'],
            limit: $data['limit'],
            total: $data['total'],
            pages: $data['pages'],
        );
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->pages;
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }
}
