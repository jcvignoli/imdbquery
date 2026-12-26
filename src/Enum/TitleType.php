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
 * Supported IMDb GraphQL mainSearch title types.
 *
 * @see \Imdb\TitleSearch::search()
 */
enum TitleType: string
{
    case MOVIE = 'MOVIE';
    case MUSIC_VIDEO = 'MUSIC_VIDEO';
    case PODCAST_EPISODE = 'PODCAST_EPISODE';
    case PODCAST_SERIES = 'PODCAST_SERIES';
    case TV = 'TV';
    case TV_EPISODE = 'TV_EPISODE';
    case VIDEO_GAME = 'VIDEO_GAME';

    /**
     * Validate and convert a TitleType enum or string value into a TitleType case.
     *
     * @param self|string $type Title type enum or raw GraphQL enum string
     * @return self
     * @throws InvalidArgumentException When the provided type string is not a valid TitleType
     */
    public static function fromInput(self|string $type): self
    {
        if ($type instanceof self) {
            return $type;
        }

        $resolved = self::tryFrom($type);
        if ($resolved === null) {
            throw new InvalidArgumentException("Invalid title type: '{$type}'.");
        }

        return $resolved;
    }

    /**
     * Validate and normalize single, array, or comma-separated title types into a GraphQL enum list string.
     *
     * @param self|array<int, self|string>|string|null $types Title type filter(s)
     * @return string Comma-separated GraphQL enum values, or empty string when null/empty
     * @throws InvalidArgumentException When any provided title type is invalid
     */
    public static function normalizeList(self|array|string|null $types): string
    {
        if ($types === null) {
            return '';
        }

        if ($types instanceof self) {
            return $types->value;
        }

        if (is_string($types)) {
            $trimmed = trim($types);
            if ($trimmed === '') {
                return '';
            }
            $items = explode(',', $trimmed);
        } else {
            $items = $types;
        }

        if (count($items) === 0) {
            return '';
        }

        $normalized = [];
        foreach ($items as $item) {
            $candidate = is_string($item) ? trim($item) : $item;
            $normalized[] = self::fromInput($candidate)->value;
        }

        return implode(',', $normalized);
    }
}
