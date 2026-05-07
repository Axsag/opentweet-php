<?php

declare(strict_types=1);

namespace OpenTweet;

use OpenTweet\Exceptions\AuthenticationException;
use OpenTweet\Exceptions\BadRequestException;
use OpenTweet\Exceptions\ForbiddenException;
use OpenTweet\Exceptions\NotFoundException;
use OpenTweet\Exceptions\OpenTweetException;
use OpenTweet\Exceptions\RateLimitException;
use OpenTweet\Exceptions\XApiException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Low-level PSR-18 HTTP wrapper used internally by all resource classes.
 *
 * You normally never need to interact with this class directly.
 *
 * @internal
 */
final class HttpClient
{
    private const BASE_URI = 'https://opentweet.io/api/v1';

    public function __construct(
        private readonly string $apiKey,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {}

    // -------------------------------------------------------------------------
    // Public helpers
    // -------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $uri = self::BASE_URI . $path;

        if ($query !== []) {
            $uri .= '?' . http_build_query($query);
        }

        $request = $this->requestFactory
            ->createRequest('GET', $uri)
            ->withHeader('Authorization', "Bearer {$this->apiKey}")
            ->withHeader('Accept', 'application/json');

        return $this->send($request);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->sendJson('POST', $path, $body);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function put(string $path, array $body = []): array
    {
        return $this->sendJson('PUT', $path, $body);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $path, string $query = ''): array
    {
        $uri = self::BASE_URI . $path . ($query !== '' ? "?{$query}" : '');

        $request = $this->requestFactory
            ->createRequest('DELETE', $uri)
            ->withHeader('Authorization', "Bearer {$this->apiKey}")
            ->withHeader('Accept', 'application/json');

        return $this->send($request);
    }

    /**
     * Upload a file via multipart/form-data.
     *
     * @return array<string, mixed>
     */
    public function upload(string $path, string $filePath, string $fieldName = 'file'): array
    {
        $filename  = basename($filePath);
        $mime      = mime_content_type($filePath) ?: 'application/octet-stream';
        $contents  = file_get_contents($filePath);

        if ($contents === false) {
            throw new OpenTweetException("Cannot read file: {$filePath}");
        }

        $boundary = '----OpenTweetBoundary' . bin2hex(random_bytes(8));
        $body     = "--{$boundary}\r\n"
            . "Content-Disposition: form-data; name=\"{$fieldName}\"; filename=\"{$filename}\"\r\n"
            . "Content-Type: {$mime}\r\n\r\n"
            . $contents . "\r\n"
            . "--{$boundary}--\r\n";

        $request = $this->requestFactory
            ->createRequest('POST', self::BASE_URI . $path)
            ->withHeader('Authorization', "Bearer {$this->apiKey}")
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', "multipart/form-data; boundary={$boundary}")
            ->withBody($this->streamFactory->createStream($body));

        return $this->send($request);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function sendJson(string $method, string $path, array $body): array
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR);

        $request = $this->requestFactory
            ->createRequest($method, self::BASE_URI . $path)
            ->withHeader('Authorization', "Bearer {$this->apiKey}")
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/json')
            ->withBody($this->streamFactory->createStream($json));

        return $this->send($request);
    }

    /**
     * Execute a request, decode JSON and map HTTP errors to typed exceptions.
     *
     * @return array<string, mixed>
     */
    private function send(\Psr\Http\Message\RequestInterface $request): array
    {
        $response = $this->httpClient->sendRequest($request);
        $status   = $response->getStatusCode();
        $rawBody  = (string) $response->getBody();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

        if ($status >= 200 && $status < 300) {
            return $decoded;
        }

        $message = $decoded['error'] ?? $decoded['message'] ?? "HTTP {$status}";

        match ($status) {
            400 => throw new BadRequestException($message),
            401 => throw new AuthenticationException($message),
            403 => throw new ForbiddenException($message),
            404 => throw new NotFoundException($message),
            429 => throw new RateLimitException(
                $message,
                (int) ($response->getHeaderLine('Retry-After') ?: 0),
            ),
            502 => throw new XApiException($message),
            default => throw new OpenTweetException($message),
        };
    }
}
