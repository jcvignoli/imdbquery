<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Media\PosterMediaTrait;
use Imdb\MediaDownloader;
use Imdb\Name\NameHydrator;
use Imdb\Name\NameQueries;
use Psr\Log\LoggerInterface;

/**
 * Handles media assets for an IMDb Name: cover photos, photo gallery, videos, and news.
 *
 * @see \Imdb\Name
 * @phpstan-import-type NameVideoDef from \Imdb\Name
 * @phpstan-import-type NameNewsDef from \Imdb\Name
 */
final class NameMedia extends AbstractNameComponent
{
    use PosterMediaTrait;

    /**
     * @param string $imdbID 7-digit IMDb name identifier (without 'nm' prefix)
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
        return 'nm';
    }

    /**
     * Allow creating missing photoroot directory for Name cover images.
     *
     * @return bool
     */
    protected function shouldCreateMissingPhotoRoot(): bool
    {
        return true;
    }

    /**
     * Get image URLs for (default 6) pictures from photo page.
     *
     * @param int $amount How many images, max = 9999
     * @param bool $thumb True: height is constant (config), width variable; false: max width 1000 pixels
     * @return string[] Image source URLs
     */
    public function mainphoto(int $amount = 6, bool $thumb = true): array
    {
        $mainPhoto = [];
        $query = NameQueries::getMainPhotoQuery($amount);
        $data = $this->graphql->query($query, 'MainPhoto', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $mainPhoto;
        }
        if (
            isset($data->name->images->edges) &&
            is_array($data->name->images->edges) &&
            count($data->name->images->edges) > 0
        ) {
            foreach ($data->name->images->edges as $edge) {
                $url = NameHydrator::hydrateMainPhotoEdge(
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
     * Get all video URLs and images from videogallery page.
     *
     * @phpstan-return NameVideoDef
     */
    public function video(): array
    {
        $videos = [];
        $data = $this->graphql->query(NameQueries::QUERY_VIDEO, 'Video', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $videos;
        }
        if (
            isset($data->name->primaryVideos->edges) &&
            is_array($data->name->primaryVideos->edges) &&
            count($data->name->primaryVideos->edges) > 0
        ) {
            foreach ($data->name->primaryVideos->edges as $edge) {
                $hydrated = NameHydrator::hydrateVideoEdge($edge, $this->imageFunctions);
                $videos[$hydrated['contentType']][] = $hydrated['item'];
            }
        }
        return $videos;
    }

    /**
     * Get news items about this name, max 100 items.
     *
     * @phpstan-return NameNewsDef
     */
    public function news(): array
    {
        $news = [];
        $data = $this->graphql->query(NameQueries::QUERY_NEWS, 'News', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $news;
        }
        if (
            isset($data->name->news->edges) &&
            is_array($data->name->news->edges) &&
            count($data->name->news->edges) > 0
        ) {
            foreach ($data->name->news->edges as $edge) {
                $news[] = NameHydrator::hydrateNewsEdge($edge, $this->imageFunctions);
            }
        }
        return $news;
    }

    /**
     * Setup cover photo (thumbnail and big variant).
     *
     * @return void
     * @see IMDB page / (NamePage)
     */
    protected function populatePoster(): void
    {
        $data = $this->graphql->query(NameQueries::QUERY_POSTER, 'Poster', ['id' => "nm$this->imdbID"]);
        $this->populatePosterFromNode(
            $data->name->primaryImage ?? null,
            $this->config->namePhotoThumbnailWidth,
            $this->config->namePhotoThumbnailHeight
        );
    }
}
