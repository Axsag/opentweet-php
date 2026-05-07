<?php

declare(strict_types=1);

namespace OpenTweet;

use OpenTweet\Resources\Analytics;
use OpenTweet\Resources\Posts;
use OpenTweet\Resources\Upload;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * OpenTweet API Client for PHP 8+.
 *
 * ### Quick start
 *
 * ```php
 * use OpenTweet\OpenTweet;
 *
 * $client = new OpenTweet(apiKey: 'ot_your_api_key_here');
 *
 * // List scheduled posts
 * $collection = $client->posts()->list(status: PostStatus::Scheduled);
 *
 * // Create and immediately publish a post
 * $post = $client->posts()->create('Hello from PHP!');
 * $client->posts()->publish($post->id);
 *
 * // Upload a photo
 * $url = $client->upload()->file('/path/to/photo.jpg');
 *
 * // Fetch analytics
 * $overview = $client->analytics()->overview();
 * ```
 *
 * ### Bring your own HTTP client
 *
 * The SDK is PSR-18 compliant, so you can pass any compatible HTTP client:
 *
 * ```php
 * use GuzzleHttp\Client as Guzzle;
 * use GuzzleHttp\Psr7\HttpFactory;
 *
 * $factory = new HttpFactory();
 *
 * $client = new OpenTweet(
 *     apiKey:         'ot_your_api_key_here',
 *     httpClient:     new Guzzle(),
 *     requestFactory: $factory,
 *     streamFactory:  $factory,
 * );
 * ```
 */
final class OpenTweet
{
    private readonly HttpClient $httpClient;

    // Lazily-instantiated resource objects
    private ?Posts $postsResource       = null;
    private ?Analytics $analyticsResource = null;
    private ?Upload $uploadResource      = null;

    /**
     * @param  string                        $apiKey          Your OpenTweet API key.
     * @param  ClientInterface|null          $httpClient      PSR-18 HTTP client.
     * @param  RequestFactoryInterface|null  $requestFactory  PSR-17 request factory.
     * @param  StreamFactoryInterface|null   $streamFactory   PSR-17 stream factory.
     *
     * @throws \OpenTweet\Exceptions\OpenTweetException  If no HTTP client can be resolved.
     */
    public function __construct(
        private readonly string $apiKey,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        [$resolvedClient, $resolvedRequest, $resolvedStream] = $this->resolveHttpDependencies(
            $httpClient,
            $requestFactory,
            $streamFactory,
        );

        $this->httpClient = new HttpClient(
            apiKey:         $this->apiKey,
            httpClient:     $resolvedClient,
            requestFactory: $resolvedRequest,
            streamFactory:  $resolvedStream,
        );
    }

    // -------------------------------------------------------------------------
    // Resource accessors
    // -------------------------------------------------------------------------

    /**
     * Access the Posts resource (create, list, schedule, publish, delete …).
     */
    public function posts(): Posts
    {
        return $this->postsResource ??= new Posts($this->httpClient);
    }

    /**
     * Access the Analytics resource (overview, tweets, best-times).
     */
    public function analytics(): Analytics
    {
        return $this->analyticsResource ??= new Analytics($this->httpClient);
    }

    /**
     * Access the Upload resource (upload images and videos).
     */
    public function upload(): Upload
    {
        return $this->uploadResource ??= new Upload($this->httpClient);
    }

    // -------------------------------------------------------------------------
    // PSR dependency resolution
    // -------------------------------------------------------------------------

    /**
     * Attempt to resolve PSR-17/18 implementations from well-known packages
     * when the caller did not supply them explicitly.
     *
     * @return array{ClientInterface, RequestFactoryInterface, StreamFactoryInterface}
     */
    private function resolveHttpDependencies(
        ?ClientInterface $httpClient,
        ?RequestFactoryInterface $requestFactory,
        ?StreamFactoryInterface $streamFactory,
    ): array {
        // If all three are provided, use them as-is
        if ($httpClient !== null && $requestFactory !== null && $streamFactory !== null) {
            return [$httpClient, $requestFactory, $streamFactory];
        }

        // Try Guzzle 7
        if (class_exists(\GuzzleHttp\Client::class) && class_exists(\GuzzleHttp\Psr7\HttpFactory::class)) {
            $factory = new \GuzzleHttp\Psr7\HttpFactory();
            return [
                $httpClient      ?? new \GuzzleHttp\Client(),
                $requestFactory  ?? $factory,
                $streamFactory   ?? $factory,
            ];
        }

        // Try Symfony HTTP Client
        if (
            class_exists(\Symfony\Component\HttpClient\Psr18Client::class)
        ) {
            $symfonyClient = new \Symfony\Component\HttpClient\Psr18Client();
            return [
                $httpClient      ?? $symfonyClient,
                $requestFactory  ?? $symfonyClient,
                $streamFactory   ?? $symfonyClient,
            ];
        }

        throw new \OpenTweet\Exceptions\OpenTweetException(
            'No PSR-18 HTTP client found. Install guzzlehttp/guzzle or symfony/http-client, '
            . 'or pass your own ClientInterface / factory instances to the constructor.',
        );
    }
}
