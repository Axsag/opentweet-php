<?php

declare(strict_types=1);

namespace OpenTweet\DTOs;

use DateTimeImmutable;
use OpenTweet\Enums\PostStatus;

/**
 * Represents a single post returned by the OpenTweet API.
 *
 * All properties are read-only; create a new instance via {@see self::fromArray()}.
 */
final readonly class Post
{
    public function __construct(
        /** Unique post identifier. */
        public string $id,

        /** Tweet text content. */
        public string $text,

        /** User-defined category label. */
        public string $category,

        /** Whether the post is a thread starter. */
        public bool $isThread,

        /** UTC date/time at which the post is scheduled, or null if unscheduled. */
        public ?DateTimeImmutable $scheduledDate,

        /** UTC date/time at which the post was published, or null if not yet published. */
        public ?DateTimeImmutable $postedDate,

        /** Current lifecycle status. */
        public ?PostStatus $status,

        /** Review status string returned by the API (e.g. "approved"). */
        public ?string $reviewStatus,

        /** X/Twitter post ID, set only after successful publication. */
        public ?string $xPostId,

        /** UTC date/time the record was created. */
        public DateTimeImmutable $createdAt,
    ) {}

    /**
     * Hydrate a Post from a raw API response array.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            text: $data['text'],
            category: $data['category'] ?? 'General',
            isThread: $data['is_thread'] ?? false,
            scheduledDate: isset($data['scheduled_date'])
                ? new DateTimeImmutable($data['scheduled_date'])
                : null,
            postedDate: isset($data['posted_date'])
                ? new DateTimeImmutable($data['posted_date'])
                : null,
            status: isset($data['status'])
                ? PostStatus::tryFrom($data['status'])
                : null,
            reviewStatus: $data['review_status'] ?? null,
            xPostId: $data['x_post_id'] ?? null,
            createdAt: new DateTimeImmutable($data['created_at']),
        );
    }

    /**
     * Convert the DTO back to a plain array (useful for serialisation).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'text'           => $this->text,
            'category'       => $this->category,
            'is_thread'      => $this->isThread,
            'scheduled_date' => $this->scheduledDate?->format(DATE_ATOM),
            'posted_date'    => $this->postedDate?->format(DATE_ATOM),
            'status'         => $this->status?->value,
            'review_status'  => $this->reviewStatus,
            'x_post_id'      => $this->xPostId,
            'created_at'     => $this->createdAt->format(DATE_ATOM),
        ];
    }
}
