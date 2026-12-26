<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Enum\TitleType;
use Imdb\Title\Components\TitleSearchExecutor;

/**
 * Search by title
 *
 * @phpstan-type SearchArray list<array{imdbid: string, title: string|null, originalTitle: string|null, year: string|null, movietype: string|null, titleSearchObject: \Imdb\Title}>
 */
final class TitleSearch extends MdbBase
{
    /**
     * Get the title search executor component.
     *
     * @return TitleSearchExecutor
     */
    public function executor(): TitleSearchExecutor
    {
        return new TitleSearchExecutor(
            $this->graphql,
            $this->config,
            $this->logger,
            $this->cache
        );
    }

    /**
     * Search IMDb for titles matching $searchTerms
     * @param string $searchTerms
     * @param TitleType|array<int, TitleType|string>|string|null $types input search types like TitleType::MOVIE, [TitleType::MOVIE, TitleType::TV], "MOVIE", or "MOVIE,TV" (separate by comma if more than one)
     * Default for $types: null (search within all types)
     * Possible values for $types:
     *  MOVIE
     *  MUSIC_VIDEO
     *  PODCAST_EPISODE
     *  PODCAST_SERIES
     *  TV
     *  TV_EPISODE
     *  VIDEO_GAME
     *
     * @param string $startDate search from startDate til present date, iso date (year-month-day) ("1975-01-01")
     * @param string $endDate search from endDate and earlier, iso date (year-month-day) ("1975-01-01")
     * if both dates are provided searches within the date span ("1950-01-01" - "1980-01-01")
     *
     * @return list<array<string, string|null|\Imdb\Title>>
     * @phpstan-return SearchArray
     * @throws \InvalidArgumentException When any provided title type is invalid
     */
    public function search(string $searchTerms, TitleType|array|string|null $types = null, string $startDate = '', string $endDate = ''): array
    {
        return $this->executor()->search($searchTerms, $types, $startDate, $endDate);
    }
}
