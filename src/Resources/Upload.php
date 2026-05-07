<?php

declare(strict_types=1);

namespace OpenTweet\Resources;

use OpenTweet\Exceptions\OpenTweetException;
use OpenTweet\HttpClient;

/**
 * Interact with the `/api/v1/upload` endpoint.
 *
 * Supported file types: JPG, PNG, GIF, WebP, MP4, MOV.
 * Size limits: images 5 MB, videos 20 MB.
 *
 * ```php
 * $url = $client->upload()->file('/path/to/photo.jpg');
 * ```
 */
final class Upload
{
    private const IMAGE_MAX_BYTES = 5 * 1024 * 1024;   // 5 MB
    private const VIDEO_MAX_BYTES = 20 * 1024 * 1024;  // 20 MB

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const VIDEO_EXTENSIONS = ['mp4', 'mov'];

    public function __construct(private readonly HttpClient $http) {}

    /**
     * Upload a local file and return the hosted URL.
     *
     * The returned URL can be passed in `media_urls` or `thread_media` when
     * creating or updating posts.
     *
     * @param  string  $filePath  Absolute or relative path to the file.
     * @return string             Public URL of the uploaded file.
     *
     * @throws OpenTweetException If the file is missing, too large or of an unsupported type.
     */
    public function file(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new OpenTweetException("File not found: {$filePath}");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $sizeBytes = filesize($filePath);

        $this->validateExtension($extension);
        $this->validateSize($extension, $sizeBytes !== false ? $sizeBytes : 0);

        $data = $this->http->upload('/upload', $filePath);

        return $data['url'];
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function validateExtension(string $extension): void
    {
        $allowed = array_merge(self::IMAGE_EXTENSIONS, self::VIDEO_EXTENSIONS);

        if (!in_array($extension, $allowed, true)) {
            throw new OpenTweetException(
                sprintf(
                    'Unsupported file type ".%s". Allowed: %s.',
                    $extension,
                    implode(', ', array_map(static fn (string $e): string => ".{$e}", $allowed)),
                ),
            );
        }
    }

    private function validateSize(string $extension, int $sizeBytes): void
    {
        $isVideo = in_array($extension, self::VIDEO_EXTENSIONS, true);
        $limit   = $isVideo ? self::VIDEO_MAX_BYTES : self::IMAGE_MAX_BYTES;
        $label   = $isVideo ? '20 MB' : '5 MB';

        if ($sizeBytes > $limit) {
            throw new OpenTweetException(
                sprintf('File exceeds the %s size limit (%s bytes).', $label, number_format($sizeBytes)),
            );
        }
    }
}
