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
 * Supported IMDb GraphQL sortOrder enum values.
 *
 * @see \Imdb\Config
 */
enum SortOrder: string
{
    case ASC = 'ASC';
    case DESC = 'DESC';

    /**
     * Validate and convert a SortOrder enum or string value into a SortOrder case.
     *
     * @param self|string $sortOrder SortOrder enum or raw GraphQL enum string
     * @return self
     * @throws InvalidArgumentException When the provided sortOrder string is not a valid SortOrder
     */
    public static function fromInput(self|string $sortOrder): self
    {
        if ($sortOrder instanceof self) {
            return $sortOrder;
        }

        $resolved = self::tryFrom($sortOrder);
        if ($resolved === null) {
            throw new InvalidArgumentException("Invalid sortOrder value: '{$sortOrder}'.");
        }

        return $resolved;
    }
}
