<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Calendar\Components;

use Imdb\Calendar\CalendarQueries;
use Imdb\Calendar\CalendarHydrator;
use Imdb\GraphQL;
use Imdb\Image;
use stdClass;

/**
 * Theatrical and TV upcoming releases calendar component.
 *
 * @see \Imdb\Calendar
 */
class ComingSoonCalendar
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Image $imageFunctions Image URL helper
     * @param int $newImageWidth Configured calendar thumbnail width
     * @param int $newImageHeight Configured calendar thumbnail height
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Image $imageFunctions,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Get upcoming movie releases as seen on IMDb.
     *
     * @param string $region Country code (e.g. DE, NL, US)
     * @param string $type Release type (MOVIE, TV or TV_EPISODE)
     * @param int $startDateOverride Start date offset in days from today
     * @param int $endDateOverride End date offset in days from start date (0 = +1 year)
     * @param string $disablePopularityFilter Disable popularity filter ('true' or 'false')
     * @return array<string, list<array{title: string, imdbid: string, genres: list<string>, cast: list<string>, imgUrl: string}>>
     */
    public function comingSoon(
        string $region = "US",
        string $type = "MOVIE",
        int $startDateOverride = 0,
        int $endDateOverride = 0,
        string $disablePopularityFilter = "true"
    ): array {
        $calendar = [];

        $startTs = strtotime('today');
        if ($startDateOverride !== 0) {
            $modifier = ($startDateOverride >= 0 ? '+' : '') . $startDateOverride . ' day';
            $startTs = (int) strtotime($modifier, $startTs);
        }
        $startDate = date('Y-m-d', $startTs);

        if ($endDateOverride !== 0) {
            $modifier = ($endDateOverride >= 0 ? '+' : '') . $endDateOverride . ' days';
            $endTs = (int) strtotime($modifier, $startTs);
            $futureDate = gmdate('Y-m-d', $endTs);
        } else {
            $endTs = strtotime('+1 year', $startTs);
            $futureDate = date('Y-m-d', $endTs);
        }

        $query = CalendarQueries::buildComingSoonQuery($type, $disablePopularityFilter, $region, $startDate, $futureDate);
        $data = $this->graphql->query($query, "ComingSoon");
        if (!isset($data->comingSoon)) {
            return $calendar;
        }

        if (
            isset($data->comingSoon->edges)
            && is_array($data->comingSoon->edges)
            && count($data->comingSoon->edges) > 0
        ) {
            foreach ($data->comingSoon->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $hydrated = CalendarHydrator::hydrateComingSoonEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
                if ($hydrated !== null) {
                    $calendar[$hydrated['releaseDate']][] = $hydrated['item'];
                }
            }
        }

        return $calendar;
    }
}
