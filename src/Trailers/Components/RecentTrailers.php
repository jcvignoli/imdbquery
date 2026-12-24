<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Trailers\Components;

use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Trailers\TrailersHydrator;
use Imdb\Trailers\TrailersQueries;
use stdClass;

/**
 * Handles retrieval of recent trailers from IMDb.
 *
 * @see \Imdb\Trailers
 */
final class RecentTrailers
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Image $imageFunctions Image URL helper
     * @param int $newImageWidth Configured thumbnail width
     * @param int $newImageHeight Configured thumbnail height
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Image $imageFunctions,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Get the latest trailers as seen on IMDb https://www.imdb.com/trailers/
     *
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
        $recentVideoResults = [];
        $data = $this->graphql->query(TrailersQueries::QUERY_RECENT_VIDEO, 'RecentVideo');
        if (!isset($data->recentVideos)) {
            return $recentVideoResults;
        }
        if (
            isset($data->recentVideos->videos) &&
            is_array($data->recentVideos->videos) &&
            count($data->recentVideos->videos) > 0
        ) {
            foreach ($data->recentVideos->videos as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $recentVideoResults[] = TrailersHydrator::hydrateRecentVideo(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return $recentVideoResults;
    }
}
