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
 * Handles retrieval of trending trailers from IMDb.
 *
 * @see \Imdb\Trailers
 */
final class TrendingTrailers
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
     * Get trending trailers as seen on IMDb https://www.imdb.com/trailers/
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
        $trendingVideoResults = [];
        $data = $this->graphql->query(TrailersQueries::QUERY_TRENDING_VIDEO, 'TrendingVideo');
        if (!isset($data->trendingTitles)) {
            return $trendingVideoResults;
        }
        if (
            isset($data->trendingTitles->titles) &&
            is_array($data->trendingTitles->titles) &&
            count($data->trendingTitles->titles) > 0
        ) {
            foreach ($data->trendingTitles->titles as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $hydrated = TrailersHydrator::hydrateTrendingVideo(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
                if ($hydrated !== null) {
                    $trendingVideoResults[] = $hydrated;
                }
            }
        }
        return $trendingVideoResults;
    }
}
