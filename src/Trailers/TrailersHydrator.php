<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Trailers;

use Imdb\Image;
use stdClass;

/**
 * Normalization and hydration routines mapping raw IMDb GraphQL Trailer nodes into PHP arrays.
 *
 * @see \Imdb\Trailers
 */
final class TrailersHydrator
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
            isset($primaryImage->url) &&
            is_string($primaryImage->url) &&
            $primaryImage->url !== '' &&
            isset($primaryImage->width, $primaryImage->height)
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
     * Hydrate a recentVideos video node into the public recentVideo() item shape.
     *
     * @param stdClass $edge Raw GraphQL video node
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{
     *     videoId: string|null,
     *     titleId: string|null,
     *     title: string|null,
     *     trailerCreateDate: string|null,
     *     trailerRuntime: int|null,
     *     playbackUrl: string|null,
     *     thumbnailUrl: string|null,
     *     releaseDate: string|null,
     *     contentType: string|null
     * }
     */
    public static function hydrateRecentVideo(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $rawVideoId = isset($edge->id) && is_string($edge->id) ? $edge->id : null;
        $videoId = $rawVideoId !== null ? str_replace('vi', '', $rawVideoId) : null;
        $thumbUrl = self::buildThumbUrl($edge->primaryTitle->primaryImage ?? null, $imageFunctions, $thumbWidth, $thumbHeight);
        $rawTitleId = isset($edge->primaryTitle->id) && is_string($edge->primaryTitle->id) ? $edge->primaryTitle->id : null;

        return [
            'videoId' => $videoId,
            'titleId' => $rawTitleId !== null ? str_replace('tt', '', $rawTitleId) : null,
            'title' => isset($edge->primaryTitle->titleText->text) && is_string($edge->primaryTitle->titleText->text) ?
                $edge->primaryTitle->titleText->text : null,
            'trailerCreateDate' => isset($edge->createdDate) && is_string($edge->createdDate) ?
                $edge->createdDate : null,
            'trailerRuntime' => isset($edge->runtime->value) && is_numeric($edge->runtime->value) ?
                (int) $edge->runtime->value : null,
            'playbackUrl' => $videoId !== null && $videoId !== '' ?
                'https://www.imdb.com/video/vi' . $videoId . '/' : null,
            'thumbnailUrl' => $thumbUrl,
            'releaseDate' => isset($edge->primaryTitle->releaseDate->displayableProperty->value->plainText) && is_string($edge->primaryTitle->releaseDate->displayableProperty->value->plainText) ?
                $edge->primaryTitle->releaseDate->displayableProperty->value->plainText : null,
            'contentType' => isset($edge->name->value) && is_string($edge->name->value) ?
                $edge->name->value : null
        ];
    }

    /**
     * Hydrate a trendingTitles title node into the public trendingVideo() item shape, or null if no trailer ID.
     *
     * @param stdClass $edge Raw GraphQL title node
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{
     *     videoId: string,
     *     titleId: string|null,
     *     title: string|null,
     *     trailerCreateDate: string|null,
     *     trailerRuntime: int|null,
     *     playbackUrl: string|null,
     *     thumbnailUrl: string|null,
     *     releaseDate: string|null,
     *     contentType: string|null
     * }|null
     */
    public static function hydrateTrendingVideo(
        stdClass $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): ?array {
        $rawVideoId = isset($edge->latestTrailer->id) && is_string($edge->latestTrailer->id) ? $edge->latestTrailer->id : null;
        $videoId = $rawVideoId !== null ? str_replace('vi', '', $rawVideoId) : null;

        if ($videoId === null || $videoId === '') {
            return null;
        }

        $thumbUrl = self::buildThumbUrl($edge->primaryImage ?? null, $imageFunctions, $thumbWidth, $thumbHeight);
        $rawTitleId = isset($edge->id) && is_string($edge->id) ? $edge->id : null;

        return [
            'videoId' => $videoId,
            'titleId' => $rawTitleId !== null ? str_replace('tt', '', $rawTitleId) : null,
            'title' => isset($edge->titleText->text) && is_string($edge->titleText->text) ?
                $edge->titleText->text : null,
            'trailerCreateDate' => isset($edge->latestTrailer->createdDate) && is_string($edge->latestTrailer->createdDate) ?
                $edge->latestTrailer->createdDate : null,
            'trailerRuntime' => isset($edge->latestTrailer->runtime->value) && is_numeric($edge->latestTrailer->runtime->value) ?
                (int) $edge->latestTrailer->runtime->value : null,
            'playbackUrl' => 'https://www.imdb.com/video/vi' . $videoId . '/',
            'thumbnailUrl' => $thumbUrl,
            'releaseDate' => isset($edge->releaseDate->displayableProperty->value->plainText) && is_string($edge->releaseDate->displayableProperty->value->plainText) ?
                $edge->releaseDate->displayableProperty->value->plainText : null,
            'contentType' => isset($edge->latestTrailer->name->value) && is_string($edge->latestTrailer->name->value) ?
                $edge->latestTrailer->name->value : null
        ];
    }
}
