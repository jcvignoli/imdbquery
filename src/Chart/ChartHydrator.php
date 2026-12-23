<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Chart;

use DateTime;
use Imdb\Image;
use stdClass;

/**
 * Normalization and hydration helpers for Chart components.
 *
 * @see \Imdb\Chart
 */
final class ChartHydrator
{
    /**
     * Build thumbnail URL from primaryImage object or return null if unavailable.
     *
     * @param mixed $primaryImage Primary image object
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return string|null
     */
    public static function buildThumbUrl(
        mixed $primaryImage,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): ?string {
        if (
            is_object($primaryImage) &&
            isset($primaryImage->url, $primaryImage->width, $primaryImage->height) &&
            is_string($primaryImage->url) &&
            $primaryImage->url !== ''
        ) {
            $fullImageWidth = (int) $primaryImage->width;
            $fullImageHeight = (int) $primaryImage->height;
            $img = str_replace('.jpg', '', $primaryImage->url);
            $parameter = $imageFunctions->resultParameter(
                $fullImageWidth,
                $fullImageHeight,
                $thumbWidth,
                $thumbHeight
            );
            return $img . $parameter;
        }

        return null;
    }

    /**
     * Get amount of weeks between input date and end date.
     *
     * @param string $startDate Date string in 'm/d/Y' format
     * @param string $endDate Date string in 'm/d/Y' format
     * @return int Number of weeks
     */
    public static function datediffInWeeks(string $startDate, string $endDate): int
    {
        if ($startDate > $endDate) {
            return self::datediffInWeeks($endDate, $startDate);
        }
        $first = DateTime::createFromFormat('m/d/Y', $startDate);
        $second = DateTime::createFromFormat('m/d/Y', $endDate);
        if ($first === false || $second === false) {
            return 0;
        }
        $diff = $first->diff($second);
        $days = $diff->days;
        return (int) ceil($days / 7);
    }

    /**
     * Hydrate a Top250Title edge.
     *
     * @param stdClass $edge GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     rank: int,
     *     rating: float,
     *     votes: int,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     imgUrl: string|null
     * }
     */
    public static function hydrateTop250TitleEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumbUrl = self::buildThumbUrl(
            $edge->node->item->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );
        $rawId = $edge->node->item->id ?? null;

        return [
            'title' => $edge->node->item->titleText->text,
            'imdbid' => is_string($rawId) ? str_replace('tt', '', $rawId) : '',
            'year' => $edge->node->item->releaseYear->year,
            'rank' => $edge->node->item->ratingsSummary->topRanking->rank,
            'rating' => $edge->node->item->ratingsSummary->aggregateRating,
            'votes' => $edge->node->item->ratingsSummary->voteCount,
            'runtimeSeconds' => $edge->node->item->runtime->seconds,
            'runtimeText' => $edge->node->item->runtime->displayableProperty->value->plainText,
            'imgUrl' => $thumbUrl
        ];
    }

    /**
     * Hydrate a Top250Name edge.
     *
     * @param stdClass $edge GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }
     */
    public static function hydrateTop250NameEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumbUrl = self::buildThumbUrl(
            $edge->node->item->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );
        $knownFor = null;
        if (
            isset($edge->node->item->knownFor->edges) &&
            is_array($edge->node->item->knownFor->edges) &&
            count($edge->node->item->knownFor->edges) > 0
        ) {
            $knownTitle = $edge->node->item->knownFor->edges[0]->node->title ?? null;
            $rawKnownId = $knownTitle->id ?? null;
            $knownFor = [
                'id' => is_string($rawKnownId) ? str_replace('tt', '', $rawKnownId) : null,
                'title' => $knownTitle->titleText->text ?? null,
                'year' => $knownTitle->releaseYear->year ?? null
            ];
        }

        $credits = [];
        if (isset($edge->node->item->creditSummary->categories) && is_array($edge->node->item->creditSummary->categories)) {
            foreach ($edge->node->item->creditSummary->categories as $item) {
                if (isset($item->category->text) && is_string($item->category->text) && $item->category->text !== '') {
                    $credits[] = $item->category->text;
                }
            }
        }

        $rawNameId = $edge->node->item->id ?? null;
        return [
            'name' => $edge->node->item->nameText->text,
            'imdbid' => is_string($rawNameId) ? str_replace('nm', '', $rawNameId) : '',
            'rank' => $edge->node->rank,
            'credits' => $credits,
            'knownFor' => $knownFor,
            'imgUrl' => $thumbUrl
        ];
    }

    /**
     * Hydrate a MostPopularName edge.
     *
     * @param stdClass $edge GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }
     */
    public static function hydrateMostPopularNameEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumbUrl = self::buildThumbUrl(
            $edge->node->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );
        $knownFor = null;
        if (
            isset($edge->node->knownFor->edges) &&
            is_array($edge->node->knownFor->edges) &&
            count($edge->node->knownFor->edges) > 0
        ) {
            $knownTitle = $edge->node->knownFor->edges[0]->node->title ?? null;
            $rawKnownId = $knownTitle->id ?? null;
            $rawKnownTitle = $knownTitle->titleText->text ?? null;
            $rawKnownYear = $knownTitle->releaseYear->year ?? null;
            $knownFor = [
                'id' => is_string($rawKnownId) ? str_replace('tt', '', $rawKnownId) : null,
                'title' => is_string($rawKnownTitle) ? $rawKnownTitle : null,
                'year' => is_int($rawKnownYear) ? $rawKnownYear : null
            ];
        }

        $credits = [];
        if (isset($edge->node->creditCategories) && is_array($edge->node->creditCategories)) {
            foreach ($edge->node->creditCategories as $item) {
                if (isset($item->category->text) && is_string($item->category->text) && $item->category->text !== '') {
                    $credits[] = $item->category->text;
                }
            }
        }

        $rawPopNameId = $edge->node->id ?? null;
        $rawPopName = $edge->node->nameText->text ?? null;
        $rawPopRank = $edge->node->rank ?? null;

        return [
            'name' => is_string($rawPopName) ? $rawPopName : '',
            'imdbid' => is_string($rawPopNameId) ? str_replace('nm', '', $rawPopNameId) : '',
            'rank' => is_int($rawPopRank) ? $rawPopRank : null,
            'credits' => $credits,
            'knownFor' => $knownFor,
            'imgUrl' => $thumbUrl
        ];
    }

    /**
     * Hydrate a MostPopularTitle edge.
     *
     * @param stdClass $edge GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     rank: int,
     *     genre: list<string>,
     *     rating: float|null,
     *     votes: int,
     *     imgUrl: string|null
     * }
     */
    public static function hydrateMostPopularTitleEdge(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumbUrl = self::buildThumbUrl(
            $edge->node->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );
        $genres = [];
        if (isset($edge->node->titleGenres->genres) && is_array($edge->node->titleGenres->genres)) {
            foreach ($edge->node->titleGenres->genres as $genre) {
                if (isset($genre->genre->text) && is_string($genre->genre->text) && $genre->genre->text !== '') {
                    $genres[] = $genre->genre->text;
                }
            }
        }
        $rawPopTitleId = $edge->node->id ?? null;

        return [
            'title' => $edge->node->titleText->text,
            'imdbid' => is_string($rawPopTitleId) ? str_replace('tt', '', $rawPopTitleId) : '',
            'year' => $edge->node->releaseYear->year,
            'runtimeSeconds' => $edge->node->runtime->seconds ?? null,
            'runtimeText' => $edge->node->runtime->displayableProperty->value->plainText ?? null,
            'rank' => $edge->currentRank,
            'genre' => $genres,
            'rating' => $edge->node->ratingsSummary->aggregateRating,
            'votes' => $edge->node->ratingsSummary->voteCount,
            'imgUrl' => $thumbUrl
        ];
    }

    /**
     * Hydrate a BoxOffice entry.
     *
     * @param stdClass $edge GraphQL box office entry
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{
     *     title: string,
     *     id: string|null,
     *     rating: float|null,
     *     votes: int|null,
     *     LifetimeGrossAmount: int|null,
     *     LifetimeGrossCurrency: string|null,
     *     weekendGrossAmount: int|null,
     *     weekendGrossCurrency: string|null,
     *     weeksReleased: int|null,
     *     imgUrl: string|null
     * }
     */
    public static function hydrateBoxOfficeEntry(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumbUrl = self::buildThumbUrl(
            $edge->title->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );
        $weeks = null;
        if (
            isset($edge->title->releaseDate->day, $edge->title->releaseDate->month, $edge->title->releaseDate->year) &&
            $edge->title->releaseDate->day !== 0 &&
            $edge->title->releaseDate->month !== 0 &&
            $edge->title->releaseDate->year !== 0
        ) {
            $startDate = $edge->title->releaseDate->month . '/' .
                $edge->title->releaseDate->day . '/' .
                $edge->title->releaseDate->year;
            $weeks = self::datediffInWeeks($startDate, date('m/d/Y'));
        }
        $rawBoxId = $edge->title->id ?? null;

        return [
            'title' => $edge->title->titleText->text,
            'id' => is_string($rawBoxId) ? str_replace('tt', '', $rawBoxId) : null,
            'rating' => $edge->title->ratingsSummary->aggregateRating,
            'votes' => $edge->title->ratingsSummary->voteCount,
            'LifetimeGrossAmount' => $edge->title->lifetimeGross->total->amount,
            'LifetimeGrossCurrency' => $edge->title->lifetimeGross->total->currency,
            'weekendGrossAmount' => $edge->weekendGross->total->amount,
            'weekendGrossCurrency' => $edge->weekendGross->total->currency,
            'weeksReleased' => $weeks,
            'imgUrl' => $thumbUrl
        ];
    }
}
