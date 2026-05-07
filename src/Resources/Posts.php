<?php

declare(strict_types=1);

namespace OpenTweet\Resources;

use DateTimeInterface;
use OpenTweet\DTOs\Post;
use OpenTweet\DTOs\PostCollection;
use OpenTweet\Enums\PostStatus;
use OpenTweet\HttpClient;

/**
 * Interact with the `/api/v1/posts` endpoints.
 *
 * ```php
 * $client->posts()->list();
 * $client->posts()->create('Hello world!');
 * $client->posts()->publish('abc123');
 * ```
 */
final class Posts
{
    public function __construct(private readonly HttpClient $http) {}

    // -------------------------------------------------------------------------
    // Listing & fetching
    // -------------------------------------------------------------------------

    /**
     * List posts with optional pagination and status filtering.
     *
     * @param  int             $page   Page number (1-based).
     * @param  int             $limit  Items per page, max 100.
     * @param  PostStatus|null $status Filter by lifecycle status.
     */
    public function list(
        int $page = 1,
        int $limit = 20,
        ?PostStatus $status = null,
    ): PostCollection {
        $query = array_filter([
            'page'   => $page,
            'limit'  => $limit,
            'status' => $status?->value,
        ]);

        $data = $this->http->get('/posts', $query);

        return PostCollection::fromArray($data);
    }

    /**
     * Retrieve a single post by its ID.
     *
     * @param  string  $id  Post ID returned by the API.
     */
    public function find(string $id): Post
    {
        $data = $this->http->get("/posts/{$id}");

        return Post::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Creating
    // -------------------------------------------------------------------------

    /**
     * Create a single post (optionally scheduled).
     *
     * @param  string                  $text          Tweet text.
     * @param  string                  $category      User-defined category label.
     * @param  DateTimeInterface|null  $scheduledDate UTC date/time to publish at.
     */
    public function create(
        string $text,
        string $category = 'General',
        ?DateTimeInterface $scheduledDate = null,
        array $mediaUrls = []
    ): Post {
        $body = array_filter([
            'text'           => $text,
            'category'       => $category,
            'scheduled_date' => $scheduledDate?->format(DATE_ATOM),
            'media_urls'     => $mediaUrls ?: null,
        ]);

        $data = $this->http->post('/posts', $body);

        return Post::fromArray($data['posts'][0]);
    }

    /**
     * Create multiple posts in a single request (max 100 per call).
     *
     * @param  array<array{text: string, category?: string}>  $posts
     * @return Post[]
     */
    public function createMany(array $posts): array
    {
        $data = $this->http->post('/posts', ['posts' => $posts]);

        return array_map(
            static fn (array $p): Post => Post::fromArray($p),
            $data['posts'],
        );
    }

    /**
     * Create a thread (multi-tweet post).
     *
     * @param  string    $intro         Text of the first tweet in the thread.
     * @param  string[]  $continuation  Subsequent tweets.
     * @param  string    $category      User-defined category label.
     */
    public function createThread(
        string $intro,
        array $continuation,
        string $category = 'General',
    ): Post {
        $body = [
            'text'          => $intro,
            'category'      => $category,
            'is_thread'     => true,
            'thread_tweets' => $continuation,
        ];

        $data = $this->http->post('/posts', $body);

        return Post::fromArray($data['posts'][0]);
    }

    // -------------------------------------------------------------------------
    // Updating & deleting
    // -------------------------------------------------------------------------

    /**
     * Update the text and/or category of an existing (unpublished) post.
     *
     * @param  string       $id        Post ID.
     * @param  string|null  $text      New tweet text, or null to leave unchanged.
     * @param  string|null  $category  New category, or null to leave unchanged.
     */
    public function update(
        string $id,
        ?string $text = null,
        ?string $category = null,
    ): Post {
        $body = array_filter([
            'text'     => $text,
            'category' => $category,
        ]);

        $data = $this->http->put("/posts/{$id}", $body);

        return Post::fromArray($data);
    }

    /**
     * Permanently delete a post.
     *
     * If the post has already been published to X, it will also be deleted there
     * unless `$deleteFromX` is set to `false`.
     *
     * @param  string  $id           Post ID.
     * @param  bool    $deleteFromX  When false, the X/Twitter post is kept.
     */
    public function delete(string $id, bool $deleteFromX = true): bool
    {
        $query = $deleteFromX ? '' : 'delete_from_x=false';
        $data  = $this->http->delete("/posts/{$id}", $query);

        return $data['success'] ?? true;
    }

    // -------------------------------------------------------------------------
    // Scheduling & publishing
    // -------------------------------------------------------------------------

    /**
     * Schedule an existing post for a specific UTC date/time.
     *
     * Requires an active OpenTweet subscription.
     *
     * @param  string             $id            Post ID.
     * @param  DateTimeInterface  $scheduledDate UTC date/time to publish at.
     */
    public function schedule(string $id, DateTimeInterface $scheduledDate): Post
    {
        $data = $this->http->post("/posts/{$id}/schedule", [
            'scheduled_date' => $scheduledDate->format(DATE_ATOM),
        ]);

        return Post::fromArray(array_merge(['id' => $data['id'], 'text' => $data['text'], 'created_at' => date(DATE_ATOM)], $data));
    }

    /**
     * Publish an existing post to X immediately.
     *
     * Requires an active subscription and a connected X account.
     *
     * @param  string  $id  Post ID.
     */
    public function publish(string $id): Post
    {
        $data = $this->http->post("/posts/{$id}/publish");

        return Post::fromArray(array_merge(['created_at' => date(DATE_ATOM)], $data));
    }

    /**
     * Schedule up to 50 posts in a single request.
     *
     * @param  array<array{post_id: string, scheduled_date: DateTimeInterface}>  $schedules
     * @return Post[]
     */
    public function batchSchedule(array $schedules): array
    {
        $payload = array_map(
            static fn (array $s): array => [
                'post_id'        => $s['post_id'],
                'scheduled_date' => $s['scheduled_date']->format(DATE_ATOM),
            ],
            $schedules,
        );

        $data = $this->http->post('/posts/batch-schedule', ['schedules' => $payload]);

        return array_map(
            static fn (array $p): Post => Post::fromArray(
                array_merge(['created_at' => date(DATE_ATOM)], $p),
            ),
            $data['scheduled'],
        );
    }
}
