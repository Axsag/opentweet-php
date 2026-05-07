<?php

declare(strict_types=1);

namespace OpenTweet\Resources;

use OpenTweet\Enums\AnalyticsPeriod;
use OpenTweet\HttpClient;

/**
 * Interact with the `/api/v1/analytics` endpoints.
 *
 * ```php
 * $client->analytics()->overview();
 * $client->analytics()->tweets(AnalyticsPeriod::Month);
 * $client->analytics()->bestTimes();
 * ```
 */
final class Analytics
{
    public function __construct(private readonly HttpClient $http) {}

    /**
     * Retrieve account-level analytics: posting stats, streaks, trends and categories.
     *
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return $this->http->get('/analytics/overview');
    }

    /**
     * Retrieve tweet engagement metrics (Advanced plan only).
     *
     * The API reads stored data only — this does not trigger a live X API call.
     *
     * @param  AnalyticsPeriod  $period  Time window for the data.
     * @return array<string, mixed>
     */
    public function tweets(AnalyticsPeriod $period = AnalyticsPeriod::Month): array
    {
        return $this->http->get('/analytics/tweets', ['period' => $period->value]);
    }

    /**
     * Analyse your publishing patterns to find optimal posting times.
     *
     * @return array<string, mixed>
     */
    public function bestTimes(): array
    {
        return $this->http->get('/analytics/best-times');
    }
}
