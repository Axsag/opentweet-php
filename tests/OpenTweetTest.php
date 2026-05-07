<?php

declare(strict_types=1);

use OpenTweet\DTOs\Pagination;
use OpenTweet\DTOs\Post;
use OpenTweet\DTOs\PostCollection;
use OpenTweet\Enums\AnalyticsPeriod;
use OpenTweet\Enums\PostStatus;
use OpenTweet\Exceptions\AuthenticationException;
use OpenTweet\Exceptions\NotFoundException;
use OpenTweet\Exceptions\RateLimitException;
use OpenTweet\HttpClient;

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function makePost(array $overrides = []): array
{
    return array_merge([
        'id'            => 'abc123',
        'text'          => 'Hello world!',
        'category'      => 'General',
        'is_thread'     => false,
        'scheduled_date'=> null,
        'posted_date'   => null,
        'status'        => 'draft',
        'review_status' => 'approved',
        'x_post_id'     => null,
        'created_at'    => '2026-01-01T00:00:00+00:00',
    ], $overrides);
}

// ---------------------------------------------------------------------------
// DTOs
// ---------------------------------------------------------------------------

describe('Post DTO', function () {

    it('hydrates all fields from array', function () {
        $post = Post::fromArray(makePost([
            'scheduled_date' => '2026-03-01T10:00:00+00:00',
            'x_post_id'      => 'x_999',
        ]));

        expect($post->id)->toBe('abc123')
            ->and($post->text)->toBe('Hello world!')
            ->and($post->category)->toBe('General')
            ->and($post->isThread)->toBeFalse()
            ->and($post->status)->toBe(PostStatus::Draft)
            ->and($post->reviewStatus)->toBe('approved')
            ->and($post->xPostId)->toBe('x_999')
            ->and($post->scheduledDate)->toBeInstanceOf(DateTimeImmutable::class)
            ->and($post->createdAt)->toBeInstanceOf(DateTimeImmutable::class);
    });

    it('round-trips through toArray()', function () {
        $original = Post::fromArray(makePost());
        $array    = $original->toArray();

        expect($array['id'])->toBe($original->id)
            ->and($array['text'])->toBe($original->text);
    });

    it('handles null optional fields gracefully', function () {
        $post = Post::fromArray(makePost(['status' => null, 'x_post_id' => null]));

        expect($post->status)->toBeNull()
            ->and($post->xPostId)->toBeNull();
    });
});

describe('Pagination DTO', function () {

    it('reports next/previous pages correctly', function () {
        $p = Pagination::fromArray(['page' => 2, 'limit' => 20, 'total' => 60, 'pages' => 3]);

        expect($p->hasNextPage())->toBeTrue()
            ->and($p->hasPreviousPage())->toBeTrue();
    });

    it('reports no next page on the last page', function () {
        $p = Pagination::fromArray(['page' => 3, 'limit' => 20, 'total' => 60, 'pages' => 3]);

        expect($p->hasNextPage())->toBeFalse();
    });
});

describe('PostCollection DTO', function () {

    it('is countable and iterable', function () {
        $collection = PostCollection::fromArray([
            'posts'      => [makePost(), makePost(['id' => 'def456'])],
            'pagination' => ['page' => 1, 'limit' => 20, 'total' => 2, 'pages' => 1],
        ]);

        expect(count($collection))->toBe(2);

        $ids = [];
        foreach ($collection as $post) {
            $ids[] = $post->id;
        }
        expect($ids)->toBe(['abc123', 'def456']);
    });
});

// ---------------------------------------------------------------------------
// Enums
// ---------------------------------------------------------------------------

describe('PostStatus enum', function () {

    it('has expected cases', function () {
        expect(PostStatus::Draft->value)->toBe('draft')
            ->and(PostStatus::Scheduled->value)->toBe('scheduled')
            ->and(PostStatus::Posted->value)->toBe('posted')
            ->and(PostStatus::Failed->value)->toBe('failed');
    });
});

describe('AnalyticsPeriod enum', function () {

    it('exposes numeric and all values', function () {
        expect(AnalyticsPeriod::Week->value)->toBe('7')
            ->and(AnalyticsPeriod::All->value)->toBe('all');
    });
});

// ---------------------------------------------------------------------------
// Exception hierarchy
// ---------------------------------------------------------------------------

describe('Exceptions', function () {

    it('RateLimitException stores retryAfter', function () {
        $e = new RateLimitException('rate limited', 42);
        expect($e->retryAfter)->toBe(42);
    });

    it('AuthenticationException is an OpenTweetException', function () {
        $e = new AuthenticationException('bad key');
        expect($e)->toBeInstanceOf(\OpenTweet\Exceptions\OpenTweetException::class);
    });

    it('NotFoundException is an OpenTweetException', function () {
        $e = new NotFoundException('not found');
        expect($e)->toBeInstanceOf(\OpenTweet\Exceptions\OpenTweetException::class);
    });
});
