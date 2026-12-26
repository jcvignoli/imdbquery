<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Enum;

use InvalidArgumentException;

/**
 * Supported IMDb GraphQL sortBy enum values across title, name, and streaming calendar queries.
 *
 * @see \Imdb\Config
 */
enum SortBy: string
{
    case BIRTH_DATE = 'BIRTH_DATE';
    case BOX_OFFICE_GROSS_DOMESTIC = 'BOX_OFFICE_GROSS_DOMESTIC';
    case CREATED_DATE = 'CREATED_DATE';
    case DEATH_DATE = 'DEATH_DATE';
    case LIST_ORDER = 'LIST_ORDER';
    case METACRITIC_SCORE = 'METACRITIC_SCORE';
    case MODIFIED_DATE = 'MODIFIED_DATE';
    case MY_RATING = 'MY_RATING';
    case MY_RATING_DATE = 'MY_RATING_DATE';
    case NAME = 'NAME';
    case POPULARITY = 'POPULARITY';
    case RANKING = 'RANKING';
    case RELEASE_DATE = 'RELEASE_DATE';
    case RUNTIME = 'RUNTIME';
    case TITLE_REGIONAL = 'TITLE_REGIONAL';
    case USER_RATING = 'USER_RATING';
    case USER_RATING_COUNT = 'USER_RATING_COUNT';
    case YEAR = 'YEAR';

    /**
     * Validate and convert a SortBy enum or string value into a SortBy case.
     *
     * @param self|string $sortBy SortBy enum or raw GraphQL enum string
     * @return self
     * @throws InvalidArgumentException When the provided sortBy string is not a valid SortBy
     */
    public static function fromInput(self|string $sortBy): self
    {
        if ($sortBy instanceof self) {
            return $sortBy;
        }

        $resolved = self::tryFrom($sortBy);
        if ($resolved === null) {
            throw new InvalidArgumentException("Invalid sortBy value: '{$sortBy}'.");
        }

        return $resolved;
    }
}
