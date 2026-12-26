<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Support;

use DateTimeImmutable;

/**
 * Shared input validation and value normalization helpers used across hydrators and search components.
 */
final class ValueHelper
{
    /**
     * Validate that a date string strictly matches the ISO 'Y-m-d' format.
     *
     * @param string|null $date Input date string
     * @return bool True when $date is a valid 'Y-m-d' date
     */
    public static function isValidIsoDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Strip an IMDb ID prefix (e.g. 'tt', 'nm', 'co', 'ni') from a value, returning empty string when not a string.
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to remove
     * @return string
     */
    public static function stripPrefix(mixed $rawId, string $prefix): string
    {
        return self::stripPrefixOrNull($rawId, $prefix) ?? '';
    }

    /**
     * Strip an IMDb ID prefix (e.g. 'tt', 'nm', 'co', 'ni') from a value, returning null when not a string.
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to remove
     * @return string|null
     */
    public static function stripPrefixOrNull(mixed $rawId, string $prefix): ?string
    {
        if (!is_string($rawId)) {
            return null;
        }

        return str_replace($prefix, '', $rawId);
    }
}
