<?php

declare(strict_types=1);

namespace OpenTweet\Exceptions;

use RuntimeException;

/**
 * Base exception for all OpenTweet SDK errors.
 */
class OpenTweetException extends RuntimeException {}

/**
 * Thrown when the API returns HTTP 400.
 */
class BadRequestException extends OpenTweetException {}

/**
 * Thrown when the API returns HTTP 401 (missing or invalid key).
 */
class AuthenticationException extends OpenTweetException {}

/**
 * Thrown when the API returns HTTP 403 (subscription / plan required).
 */
class ForbiddenException extends OpenTweetException {}

/**
 * Thrown when the API returns HTTP 404.
 */
class NotFoundException extends OpenTweetException {}

/**
 * Thrown when the API returns HTTP 429.
 * Inspect {@see self::$retryAfter} for the suggested back-off in seconds.
 */
class RateLimitException extends OpenTweetException
{
    public function __construct(
        string $message,
        public readonly int $retryAfter = 0,
    ) {
        parent::__construct($message);
    }
}

/**
 * Thrown when the API returns HTTP 502 (X/Twitter API error).
 */
class XApiException extends OpenTweetException {}
