<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Media\PosterMediaTrait;
use Imdb\MediaDownloader;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;

/**
 * Photos, posters, trailers, and video media component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type TitleVideoDef from Title
 * @phpstan-import-type TrailerDef from Title
 */
final class TitleMedia extends AbstractTitleComponent
{
    use PosterMediaTrait;

    /**
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     * @param MediaDownloader|null $mediaDownloader OPTIONAL image downloader for testing/sharing
     */
    public function __construct(
        string $imdbID,
        GraphQL $graphql,
        Config $config,
        LoggerInterface $logger,
        Image $imageFunctions,
        ?MediaDownloader $mediaDownloader = null
    ) {
        parent::__construct($imdbID, $graphql, $config, $logger, $imageFunctions);
        $this->mediaDownloader = $mediaDownloader;
    }

    /**
     * {@inheritdoc}
     */
    protected function mediaPrefix(): string
    {
        return 'tt';
    }

    /**
     * Setup cover photo (thumbnail and big variant)
     * @see IMDB page / (TitlePage)
     */
    protected function populatePoster(): void
    {
        $query = TitleQueries::QUERY_POSTER;
        $data = $this->graphql->query($query, "Poster", ["id" => "tt$this->imdbID"]);
        $this->populatePosterFromNode(
            $data->title->primaryImage ?? null,
            $this->config->photoThumbnailWidth,
            $this->config->photoThumbnailHeight,
            'QL100_SX1000_.jpg'
        );
    }

    /**
     * Get image URLs for (default 6) pictures from photo page
     * @param int $amount, int for how many images, max = 9999
     * @param bool $thumb
     *      true: height is always the same (set in config), width is variable!
     *      false: untouched max width 1000 pixels
     * @return list<string>
     */
    public function mainphoto(int $amount = 6, bool $thumb = true): array
    {
        $mainPhoto = [];
        $query = TitleQueries::getMainPhotoQuery($amount);
        $data = $this->graphql->query($query, "MainPhoto", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $mainPhoto;
        }
        if (
            isset($data->title->images->edges) &&
            is_array($data->title->images->edges) &&
            count($data->title->images->edges) > 0
        ) {
            foreach ($data->title->images->edges as $edge) {
                $url = TitleHydrator::hydrateMainPhotoEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->config->mainphotoThumbnailHeight,
                    $thumb
                );
                if ($url !== null) {
                    $mainPhoto[] = $url;
                }
            }
        }
        return $mainPhoto;
    }

    /**
     * Get video URL's and images from videogallery page (Trailers only)
     * @param bool $customThumb Default: true
     *    true: old style imdb custom thumb (fixed 200x150)
     *    false: new style (fixed 500x281)
     *
     * @phpstan-return TrailerDef
     */
    public function trailer(bool $customThumb = true): array
    {
        $trailers = [];
        $query = TitleQueries::QUERY_TRAILERS;
        $data = $this->graphql->query($query, "Video", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $trailers;
        }
        if (
            isset($data->title->primaryVideos->edges) &&
            is_array($data->title->primaryVideos->edges) &&
            count($data->title->primaryVideos->edges) > 0
        ) {
            foreach ($data->title->primaryVideos->edges as $edge) {
                // check contentType is set and contentType == Trailer
                if (isset($edge->node->contentType->displayName->value) && $edge->node->contentType->displayName->value !== "Trailer") {
                    continue;
                }
                // Embed URL
                $embedUrl = null;
                if (isset($edge->node->id) && $edge->node->id !== '') {
                    $embedUrl = "https://www.imdb.com/video/imdb/" . $edge->node->id . "/imdb/embed";
                    // Check if embed URL not == 404 or 401
                    $headers = @get_headers($embedUrl);
                    if ($headers !== false && isset($headers[0])) {
                        preg_match('{HTTP\/\S*\s(\d{3})}', $headers[0], $matches);
                        $statusCode = $matches[1] ?? null;
                        if (in_array($statusCode, ['404', '401'], true)) {
                            continue;
                        }
                    }
                }
                $trailers[] = TitleHydrator::hydrateTrailerEdge(
                    $edge,
                    $embedUrl,
                    $customThumb,
                    $this->imageFunctions
                );
            }
        }
        return $trailers;
    }

    /**
     * Get all video URL's and images from videogallery page
     * @phpstan-return TitleVideoDef
     */
    public function video(): array
    {
        $videos = [];
        $query = TitleQueries::QUERY_VIDEOS;
        $data = $this->graphql->query($query, "Video", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $videos;
        }
        if (
            isset($data->title->videoStrip->edges) &&
            is_array($data->title->videoStrip->edges) &&
            count($data->title->videoStrip->edges) > 0
        ) {
            foreach ($data->title->videoStrip->edges as $edge) {
                $hydrated = TitleHydrator::hydrateVideoEdge($edge, $this->imageFunctions);
                $videos[$hydrated['contentType']][] = $hydrated['item'];
            }
        }
        return $videos;
    }
}
