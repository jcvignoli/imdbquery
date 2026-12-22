<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Calendar;

use Imdb\Image;
use stdClass;

/**
 * Normalization and hydration routines mapping raw IMDb GraphQL Calendar nodes into PHP arrays.
 *
 * @see \Imdb\Calendar
 */
final class CalendarHydrator
{
    /**
     * Build release date string ('m/d/Y' without zero padding) from date parts array.
     *
     * @param array<string, string> $dateParts Input date parts ('month', 'day', 'year')
     * @return string|false Formatted date string or false if incomplete
     */
    public static function buildDateString(array $dateParts): string|false
    {
        if ($dateParts['month'] !== '' && $dateParts['day'] !== '' && $dateParts['year'] !== '') {
            return $dateParts['month'] . '/' .
                $dateParts['day'] . '/' .
                $dateParts['year'];
        }

        return false;
    }

    /**
     * Build thumbnail URL from primaryImage object or return empty string if unavailable.
     *
     * @param object|null $primaryImage Primary image object
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return string
     */
    public static function buildThumbUrl(
        ?object $primaryImage,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): string {
        if ($primaryImage !== null && isset($primaryImage->url) && is_string($primaryImage->url) && $primaryImage->url !== '') {
            $fullImageWidth = (int) ($primaryImage->width ?? 0);
            $fullImageHeight = (int) ($primaryImage->height ?? 0);
            $img = str_replace('.jpg', '', $primaryImage->url);
            $parameter = $imageFunctions->resultParameter(
                $fullImageWidth,
                $fullImageHeight,
                $thumbWidth,
                $thumbHeight
            );
            return $img . $parameter;
        }

        return '';
    }

    /**
     * Hydrate a ComingSoon edge into a releaseDate + item pair, or null if invalid/incomplete.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{releaseDate: string, item: array{title: string, imdbid: string, genres: list<string>, cast: list<string>, imgUrl: string}}|null
     */
    public static function hydrateComingSoonEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): ?array {
        $node = $edge->node ?? null;
        if (!is_object($node)) {
            return null;
        }

        $title = (string) ($node->titleText->text ?? '');
        if ($title === '') {
            return null;
        }

        $dateParts = array(
            'month' => (string) ($node->releaseDate->month ?? ''),
            'day' => (string) ($node->releaseDate->day ?? ''),
            'year' => (string) ($node->releaseDate->year ?? ''),
        );
        $releaseDate = self::buildDateString($dateParts);
        if ($releaseDate === false) {
            return null;
        }

        $genres = [];
        if (
            isset($node->titleGenres->genres)
            && is_array($node->titleGenres->genres)
            && count($node->titleGenres->genres) > 0
        ) {
            foreach ($node->titleGenres->genres as $genre) {
                if (is_object($genre) && isset($genre->genre->text) && (string) $genre->genre->text !== '') {
                    $genres[] = (string) $genre->genre->text;
                }
            }
        }

        $cast = [];
        if (
            isset($node->principalCredits[0]->credits)
            && is_array($node->principalCredits[0]->credits)
            && count($node->principalCredits[0]->credits) > 0
        ) {
            foreach ($node->principalCredits[0]->credits as $credit) {
                if (
                    is_object($credit)
                    && isset($credit->name->nameText->text)
                    && (string) $credit->name->nameText->text !== ''
                ) {
                    $cast[] = (string) $credit->name->nameText->text;
                }
            }
        }

        $primaryImage = isset($node->primaryImage) && is_object($node->primaryImage) ? $node->primaryImage : null;
        $imgUrl = self::buildThumbUrl($primaryImage, $imageFunctions, $thumbWidth, $thumbHeight);
        $imdbId = isset($node->id) ? str_replace('tt', '', (string) $node->id) : '';

        return array(
            'releaseDate' => $releaseDate,
            'item' => array(
                'title' => $title,
                'imdbid' => $imdbId,
                'genres' => $genres,
                'cast' => $cast,
                'imgUrl' => $imgUrl,
            ),
        );
    }

    /**
     * Hydrate a ComingSoonStreaming edge into a standardized streaming release record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{id: string, title: string, type: string, year: int, description: string, runtime: int, rating: float, votes: int, metacritic: int, plot: string, thumbUrl: string, credits: array<string, list<array{nameId: string, name: string}>>}
     */
    public static function hydrateComingSoonStreamingEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $node = $edge->node ?? null;
        $item = is_object($node) && isset($node->item) && is_object($node->item) ? $node->item : null;

        $primaryImage = $item !== null && isset($item->primaryImage) && is_object($item->primaryImage)
            ? $item->primaryImage
            : null;
        $imgUrl = self::buildThumbUrl($primaryImage, $imageFunctions, $thumbWidth, $thumbHeight);

        /** @var array<string, list<array{nameId: string, name: string}>> $credits */
        $credits = [];
        if ($item !== null && isset($item->principalCredits) && is_array($item->principalCredits) && count($item->principalCredits) > 0) {
            foreach ($item->principalCredits as $principalCredit) {
                if (!is_object($principalCredit)) {
                    continue;
                }
                $category = (string) ($principalCredit->category->text ?? '');
                $temp = [];
                if (isset($principalCredit->credits) && is_array($principalCredit->credits) && count($principalCredit->credits) > 0) {
                    foreach ($principalCredit->credits as $credit) {
                        if (!is_object($credit)) {
                            continue;
                        }
                        $nameId = isset($credit->name->id) ? str_replace('nm', '', (string) $credit->name->id) : '';
                        $temp[] = array(
                            'nameId' => $nameId,
                            'name' => (string) ($credit->name->nameText->text ?? ''),
                        );
                    }
                }
                $credits[$category] = $temp;
            }
        }

        $itemId = $item !== null && isset($item->id) ? str_replace('tt', '', (string) $item->id) : '';

        return array(
            'id' => $itemId,
            'title' => (string) ($item->titleText->text ?? ''),
            'type' => (string) ($item->titleType->text ?? ''),
            'year' => (int) ($item->releaseYear->year ?? 0),
            'description' => (string) (is_object($node) ? ($node->description->originalText->plainText ?? '') : ''),
            'runtime' => (int) ($item->runtime->seconds ?? 0),
            'rating' => (float) ($item->ratingsSummary->aggregateRating ?? 0.0),
            'votes' => (int) ($item->ratingsSummary->voteCount ?? 0),
            'metacritic' => (int) ($item->metacritic->metascore->score ?? 0),
            'plot' => (string) ($item->plot->plotText->plainText ?? ''),
            'thumbUrl' => $imgUrl,
            'credits' => $credits,
        );
    }
}
