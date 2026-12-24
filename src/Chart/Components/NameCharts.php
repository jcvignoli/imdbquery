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
 * Handles name chart lists (Top 250 Names and Most Popular Names) from IMDb.
 *
 * @see \Imdb\Chart
 */
final class NameCharts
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
     * Get top250 Names lists (India Star Meter).
     *
     * @phpstan-return list<array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }>
     */
    public function top250Name(): array
    {
        $top250NameResults = [];
        $data = $this->graphql->query(ChartQueries::QUERY_TOP_250_NAME, 'Top250Name');
        if (!isset($data->nameChartRankings)) {
            return $top250NameResults;
        }
        if (
            isset($data->nameChartRankings->edges) &&
            is_array($data->nameChartRankings->edges) &&
            count($data->nameChartRankings->edges) > 0
        ) {
            foreach ($data->nameChartRankings->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $top250NameResults[] = ChartHydrator::hydrateTop250NameEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return $top250NameResults;
    }

    /**
     * Get most popular Names lists as seen on https://imdb.com/chart/starmeter.
     *
     * @phpstan-return list<array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }>
     */
    public function mostPopularName(): array
    {
        $mostPopularNameResults = [];
        $data = $this->graphql->query(ChartQueries::QUERY_MOST_POPULAR_NAME, 'MostPopularName');
        if (!isset($data->chartNames)) {
            return $mostPopularNameResults;
        }
        if (
            isset($data->chartNames->edges) &&
            is_array($data->chartNames->edges) &&
            count($data->chartNames->edges) > 0
        ) {
            foreach ($data->chartNames->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $mostPopularNameResults[] = ChartHydrator::hydrateMostPopularNameEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return $mostPopularNameResults;
    }
}
