<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name;

use DateTimeImmutable;
use Imdb\Image;

/**
 * Shared pure hydration and normalization helpers for Name and NameSearch components.
 *
 * @see \Imdb\Name
 * @phpstan-import-type DateDef from \Imdb\Name
 * @phpstan-import-type SimpleDateDef from \Imdb\Name
 */
final class NameHydrator
{
    /**
     * Strip an IMDb ID prefix (such as 'nm' or 'tt') and return a string (empty string if missing).
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to strip
     * @return string Normalized ID
     */
    public static function stripPrefix(mixed $rawId, string $prefix): string
    {
        return is_string($rawId) ? str_replace($prefix, '', $rawId) : '';
    }

    /**
     * Strip an IMDb ID prefix (such as 'nm' or 'tt') or return null if not a string.
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to strip
     * @return string|null Normalized ID or null
     */
    public static function stripPrefixOrNull(mixed $rawId, string $prefix): ?string
    {
        return is_string($rawId) ? str_replace($prefix, '', $rawId) : null;
    }

    /**
     * Format an integer month (1..12) to its full English month name.
     *
     * @param mixed $monthInt Month number
     * @return string|null Full month name or null
     */
    public static function formatMonthName(mixed $monthInt): ?string
    {
        if (!is_int($monthInt) || $monthInt <= 0) {
            return null;
        }
        $dateObj = DateTimeImmutable::createFromFormat('!m', (string) $monthInt);
        if ($dateObj !== false) {
            return $dateObj->format('F');
        }
        return null;
    }

    /**
     * Extract day/month/mon/year components from a GraphQL dateComponents object.
     *
     * @param mixed $dateComponents GraphQL dateComponents object
     * @phpstan-return DateDef
     */
    public static function extractDateComponents(mixed $dateComponents): array
    {
        $monthInt = is_object($dateComponents) && isset($dateComponents->month) && is_int($dateComponents->month) ?
            $dateComponents->month : null;

        return array(
            'day' => is_object($dateComponents) && isset($dateComponents->day) && is_int($dateComponents->day) ?
                $dateComponents->day : null,
            'month' => self::formatMonthName($monthInt),
            'mon' => $monthInt,
            'year' => is_object($dateComponents) && isset($dateComponents->year) && is_int($dateComponents->year) ?
                $dateComponents->year : null
        );
    }

    /**
     * Extract day/month/year integers from a GraphQL date object.
     *
     * @param mixed $dateObj GraphQL date object
     * @phpstan-return SimpleDateDef
     */
    public static function extractSimpleDate(mixed $dateObj): array
    {
        return array(
            'day' => is_object($dateObj) && isset($dateObj->day) && is_int($dateObj->day) ? $dateObj->day : null,
            'month' => is_object($dateObj) && isset($dateObj->month) && is_int($dateObj->month) ? $dateObj->month : null,
            'year' => is_object($dateObj) && isset($dateObj->year) && is_int($dateObj->year) ? $dateObj->year : null
        );
    }

    /**
     * Convert a snake_case or delimited category ID into camelCase.
     *
     * @param mixed $rawCategoryId Raw category ID
     * @param string $separator Delimiter used in the category ID
     * @return string Normalized camelCase category key
     */
    public static function camelCaseCategory(mixed $rawCategoryId, string $separator = '_'): string
    {
        $catId = is_string($rawCategoryId) && $rawCategoryId !== '' ? $rawCategoryId : 'unknown';
        if ($separator === '') {
            return lcfirst($catId);
        }
        $catIdSplit = explode($separator, $catId);
        $categoryId = '';
        foreach ($catIdSplit as $catIdItem) {
            $categoryId .= ucwords($catIdItem);
        }
        return lcfirst($categoryId);
    }

    /**
     * Build a resized thumbnail URL from an image node with url, width, and height.
     *
     * @param mixed $imageNode GraphQL image node
     * @param Image $imageFunctions Image URL helper
     * @param int $width Target width
     * @param int $height Target height
     * @return string|null Resized image URL or null
     */
    public static function buildThumbnailUrl(
        mixed $imageNode,
        Image $imageFunctions,
        int $width,
        int $height
    ): ?string {
        if (
            !is_object($imageNode) ||
            !isset($imageNode->url, $imageNode->width, $imageNode->height) ||
            !is_string($imageNode->url) ||
            $imageNode->url === ''
        ) {
            return null;
        }
        $img = str_replace('.jpg', '', $imageNode->url);
        $parameter = $imageFunctions->resultParameter(
            $imageNode->width,
            $imageNode->height,
            $width,
            $height
        );
        return $img . $parameter;
    }

    /**
     * Build both full (1000px) and thumbnail image URLs from a primaryImage object.
     *
     * @param mixed $primaryImage GraphQL primaryImage node
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{full: string|null, thumb: string|null}
     */
    public static function buildFullAndThumbImageUrls(
        mixed $primaryImage,
        Image $imageFunctions,
        int $thumbWidth = 140,
        int $thumbHeight = 207
    ): array {
        $fullUrl = null;
        $thumbUrl = null;
        if (
            is_object($primaryImage) &&
            isset($primaryImage->url) &&
            is_string($primaryImage->url) &&
            $primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            $fullUrl = $img . 'QL100_UX1000_.jpg';
            if (isset($primaryImage->width, $primaryImage->height)) {
                $parameter = $imageFunctions->resultParameter(
                    $primaryImage->width,
                    $primaryImage->height,
                    $thumbWidth,
                    $thumbHeight
                );
                $thumbUrl = $img . $parameter;
            }
        }

        return array(
            'full' => $fullUrl,
            'thumb' => $thumbUrl
        );
    }
}
