<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Chart\Components;

use Imdb\Chart\ChartHydrator;
use Imdb\Chart\ChartQueries;
use Imdb\GraphQL;
use Imdb\Image;
use stdClass;

/**
 * Handles title chart lists (Top 250 and Most Popular titles) from IMDb.
 *
 * @see \Imdb\Chart
 */
final class TitleCharts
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
     * Get top250 titles lists as seen on IMDb https://www.imdb.com/chart.
     *
     * @param string $listType Rankings chart type (TOP_250, TOP_250_TV, TOP_250_ENGLISH, BOTTOM_100)
     * @phpstan-return list<array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     rank: int,
     *     rating: float,
     *     votes: int,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     imgUrl: string|null
     * }>
     */
    public function top250Title(string $listType = 'TOP_250'): array
    {
        $top250TitleResults = [];
        $query = ChartQueries::buildTop250TitleQuery($listType);
        $data = $this->graphql->query($query, 'Top250Title');
        if (!isset($data->titleChartRankings)) {
            return $top250TitleResults;
        }
        if (
            isset($data->titleChartRankings->edges) &&
            is_array($data->titleChartRankings->edges) &&
            count($data->titleChartRankings->edges) > 0
        ) {
            foreach ($data->titleChartRankings->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $top250TitleResults[] = ChartHydrator::hydrateTop250TitleEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return $top250TitleResults;
    }

    /**
     * Get most popular Titles lists as seen on https://imdb.com/chart/moviemeter.
     *
     * @param string $listType Chart type (e.g. MOST_POPULAR_MOVIES, TOP_RATED_MOVIES)
     * @param string|null $genreId Optional genre filter (e.g. "Horror")
     * @phpstan-return list<array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     rank: int,
     *     genre: list<string>,
     *     rating: float|null,
     *     votes: int,
     *     imgUrl: string|null
     * }>
     */
    public function mostPopularTitle(string $listType = 'MOST_POPULAR_MOVIES', ?string $genreId = null): array
    {
        $mostPopularTitleResults = [];
        $query = ChartQueries::buildMostPopularTitleQuery($listType, $genreId);
        $data = $this->graphql->query($query, 'MostPopularTitle');
        if (!isset($data->chartTitles)) {
            return $mostPopularTitleResults;
        }
        if (
            isset($data->chartTitles->edges) &&
            is_array($data->chartTitles->edges) &&
            count($data->chartTitles->edges) > 0
        ) {
            foreach ($data->chartTitles->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $mostPopularTitleResults[] = ChartHydrator::hydrateMostPopularTitleEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return $mostPopularTitleResults;
    }
}
