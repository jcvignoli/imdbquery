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
 * Supported IMDb GraphQL news categories.
 *
 * @see \Imdb\News::newsList()
 */
enum NewsCategory: string
{
    case CELEBRITY = 'CELEBRITY';
    case INDIE = 'INDIE';
    case MOVIE = 'MOVIE';
    case TOP = 'TOP';
    case TV = 'TV';

    /**
     * Validate and convert a NewsCategory enum or string value into a NewsCategory case.
     *
     * @param self|string $category News category enum or raw GraphQL enum string
     * @return self
     * @throws InvalidArgumentException When the provided category string is not a valid NewsCategory
     */
    public static function fromInput(self|string $category): self
    {
        if ($category instanceof self) {
            return $category;
        }

        $resolved = self::tryFrom($category);
        if ($resolved === null) {
            throw new InvalidArgumentException("Invalid news category: '{$category}'.");
        }

        return $resolved;
    }
}
