<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Closure;
use Psr\Log\LoggerInterface;

/**
 * Downloads and validates remote image assets to local storage.
 *
 * @see \Imdb\Request
 * @see \Imdb\Title\Components\TitleMedia
 * @see \Imdb\Name\Components\NameMedia
 */
final class MediaDownloader
{
    private const ALLOWED_IMAGE_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/bmp',
        'image/webp',
    ];

    /**
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param null|(Closure(string, Config): Request) $requestFactory Optional factory for creating Request instances
     */
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        private readonly ?Closure $requestFactory = null
    ) {
    }

    /**
     * Download an image from $url and save it to $destinationPath.
     *
     * @param string $url Remote image URL
     * @param string $destinationPath Local file path to write
     * @return bool True on success, false on HTTP, content-type, or filesystem error
     */
    public function downloadImage(string $url, string $destinationPath): bool
    {
        if ($url === '') {
            return false;
        }

        $request = $this->requestFactory !== null
            ? ($this->requestFactory)($url, $this->config)
            : new Request($url, $this->config);

        if (!$request->sendRequest()) {
            $curlError = $request->getError();
            $this->logger->error(
                "[MediaDownloader] Failed to download image from [{$url}]"
                . ($curlError !== '' ? ": {$curlError}" : '')
            );
            return false;
        }

        $contentType = strtolower($request->getResponseHeader('Content-Type'));
        if (!$this->isAllowedImageType($contentType)) {
            $this->logger->error(
                "[MediaDownloader] Unexpected content type [{$contentType}] for [{$url}]"
            );
            if (str_starts_with($contentType, 'text')) {
                $body = $request->getResponseBody();
                if (is_string($body) && $body !== '') {
                    $this->logger->error("[MediaDownloader] Response body: {$body}");
                }
            }
            return false;
        }

        $image = $request->getResponseBody();
        if (!is_string($image) || $image === '') {
            $this->logger->error("[MediaDownloader] Empty image response from [{$url}]");
            return false;
        }

        $fp = @fopen($destinationPath, 'wb');
        if ($fp === false) {
            $this->logger->warning("[MediaDownloader] Failed to open [{$destinationPath}] for writing");
            return false;
        }

        try {
            $written = fwrite($fp, $image);
            if ($written === false) {
                $this->logger->warning("[MediaDownloader] Failed to write image data to [{$destinationPath}]");
                return false;
            }
        } finally {
            fclose($fp);
        }

        return true;
    }

    /**
     * Check whether the response Content-Type header matches a supported image MIME type.
     *
     * @param string $contentType Lowercased Content-Type header value
     * @return bool
     */
    private function isAllowedImageType(string $contentType): bool
    {
        foreach (self::ALLOWED_IMAGE_TYPES as $allowedType) {
            if (str_starts_with($contentType, $allowedType)) {
                return true;
            }
        }

        return false;
    }
}
