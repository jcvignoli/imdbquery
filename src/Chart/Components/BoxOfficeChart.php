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
 * Handles weekend box office chart retrieval from IMDb.
 *
 * @see \Imdb\Chart
 */
final class BoxOfficeChart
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
     * Get topBoxWeekend list as seen on https://www.imdb.com/chart/boxoffice/.
     *
     * @return array{
     *     weekendStartDate: string|null,
     *     weekendEndDate: string|null,
     *     titles: list<array{
     *         title: string,
     *         id: string|null,
     *         rating: float|null,
     *         votes: int|null,
     *         LifetimeGrossAmount: int|null,
     *         LifetimeGrossCurrency: string|null,
     *         weekendGrossAmount: int|null,
     *         weekendGrossCurrency: string|null,
     *         weeksReleased: int|null,
     *         imgUrl: string|null
     *     }>
     * }
     */
    public function topBoxOffice(): array
    {
        $boxOfficeResults = [
            'weekendStartDate' => null,
            'weekendEndDate' => null,
            'titles' => []
        ];
        $results = [];
        $data = $this->graphql->query(ChartQueries::QUERY_TOP_BOX_OFFICE, 'BoxOffice');
        if (!isset($data->boxOfficeWeekendChart)) {
            return $boxOfficeResults;
        }
        if (
            isset($data->boxOfficeWeekendChart->entries) &&
            is_array($data->boxOfficeWeekendChart->entries) &&
            count($data->boxOfficeWeekendChart->entries) > 0
        ) {
            foreach ($data->boxOfficeWeekendChart->entries as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $results[] = ChartHydrator::hydrateBoxOfficeEntry(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }
        return [
            'weekendStartDate' => $data->boxOfficeWeekendChart->weekendStartDate ?? null,
            'weekendEndDate' => $data->boxOfficeWeekendChart->weekendEndDate ?? null,
            'titles' => $results
        ];
    }

    /**
     * Get amount of weeks between input date and current date.
     *
     * @param string $startDate Date string like '1/2/2013' (month/day/year)
     * @param string $endDate End date string like '1/2/2013' (month/day/year)
     * @return int Number of weeks
     */
    public function datediffInWeeks(string $startDate, string $endDate): int
    {
        return ChartHydrator::datediffInWeeks($startDate, $endDate);
    }
}
