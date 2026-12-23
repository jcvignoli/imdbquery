<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Trailers\Components\RecentTrailers;
use Imdb\Trailers\Components\TrendingTrailers;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Obtains information about trailers as seen on https://www.imdb.com/trailers/
 * https://www.imdb.com/trailers/
 * @Note thumbnail width and height are set in config, one setting for all methods!
 */
class Trailers extends MdbBase
{
    protected readonly Image $imageFunctions;
    protected readonly int $newImageWidth;
    protected readonly int $newImageHeight;
    private ?RecentTrailers $recentComponent = null;
    private ?TrendingTrailers $trendingComponent = null;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->thumbnailWidth;
        $this->newImageHeight = $this->config->thumbnailHeight;
    }

    /**
     * Get the lazy-loaded recent trailers component.
     *
     * @return RecentTrailers
     */
    public function recent(): RecentTrailers
    {
        if ($this->recentComponent === null) {
            $this->recentComponent = new RecentTrailers(
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->recentComponent;
    }

    /**
     * Get the lazy-loaded trending trailers component.
     *
     * @return TrendingTrailers
     */
    public function trending(): TrendingTrailers
    {
        if ($this->trendingComponent === null) {
            $this->trendingComponent = new TrendingTrailers(
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->trendingComponent;
    }

    /**
     * Get the latest trailers as seen on IMDb https://www.imdb.com/trailers/
     * @phpstan-return list<array{
     *     videoId: string|null,
     *     titleId: string|null,
     *     title: string|null,
     *     trailerCreateDate: string|null,
     *     trailerRuntime: int|null,
     *     playbackUrl: string|null,
     *     thumbnailUrl: string|null,
     *     releaseDate: string|null,
     *     contentType: string|null
     * }>
     */
    public function recentVideo(): array
    {
        return $this->recent()->recentVideo();
    }

    /**
     * Get trending trailers as seen on IMDb https://www.imdb.com/trailers/
     *
     * Array Structure Details:
     * - videoId: String without 'vi' prefix
     * - titleId: String without 'tt' prefix
     * - trailerCreateDate: ISO 8601 date string (e.g., "2024-11-17T13:16:18.708Z")
     * - trailerRuntime: Duration in seconds
     * - playbackUrl: Browser-only playback link
     * - thumbnailUrl: 140x207 image URL
     * - releaseDate: Date string (e.g., "December 4, 2024")
     * - contentType: Type description (e.g., "Trailer Season 1 [OV]")
     *
     * @phpstan-return list<array{
     *     videoId: string,
     *     titleId: string|null,
     *     title: string|null,
     *     trailerCreateDate: string|null,
     *     trailerRuntime: int|null,
     *     playbackUrl: string|null,
     *     thumbnailUrl: string|null,
     *     releaseDate: string|null,
     *     contentType: string|null
     * }>
     */
    public function trendingVideo(): array
    {
        return $this->trending()->trendingVideo();
    }
}
