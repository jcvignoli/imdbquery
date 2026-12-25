<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use Imdb\Name\NameHydrator;
use Imdb\Name\NameQueries;
use Imdb\Request;

/**
 * Handles media assets for an IMDb Name: cover photos, photo gallery, videos, and news.
 *
 * @see \Imdb\Name
 * @phpstan-import-type NameVideoDef from \Imdb\Name
 * @phpstan-import-type NameNewsDef from \Imdb\Name
 */
final class NameMedia extends AbstractNameComponent
{
    protected ?string $mainPoster = null;
    protected ?string $mainPosterThumb = null;

    /**
     * Get the main photo image url for thumbnail or full size.
     *
     * @param bool $thumb Get the thumbnail (140x207 pixels) or large (max 1000 pixels)
     * @return string|false Photo URL if found, false otherwise
     * @see IMDB page / (NamePage)
     */
    public function photo(bool $thumb = true): string|bool
    {
        if ($this->mainPoster === null || $this->mainPoster === '') {
            $this->populatePoster();
        }
        if ($thumb === false && ($this->mainPoster === null || $this->mainPoster === '')) {
            return false;
        }
        if ($thumb === true) {
            return ($this->mainPosterThumb === null || $this->mainPosterThumb === '')
                ? false
                : $this->mainPosterThumb;
        }
        return $this->mainPoster;
    }

    /**
     * Save the poster/cover image to disk.
     *
     * @param string $path Where to store the file
     * @param bool $thumb Get the thumbnail or bigger variant (max width 1000 pixels - FALSE)
     * @return bool Success
     * @see IMDB page / (NamePage)
     */
    public function savephoto(string $path, bool $thumb = true): bool
    {
        $photoUrl = $this->photo($thumb);
        if ($photoUrl === false || $photoUrl === '') {
            return false;
        }

        $req = new Request($photoUrl, $this->config);
        $req->sendRequest();
        if (
            strpos($req->getResponseHeader('Content-Type'), 'image/jpeg') === 0 ||
            strpos($req->getResponseHeader('Content-Type'), 'image/gif') === 0 ||
            strpos($req->getResponseHeader('Content-Type'), 'image/bmp') === 0
        ) {
            $image = $req->getResponseBody();
            if ($image === false || $image === '') {
                $this->logger->error("Failed to find image at {$photoUrl}<br>");
                return false;
            }
        } else {
            $ctype = $req->getResponseHeader('Content-Type');
            $this->logger->error('*photoerror* at ' . __FILE__ . ' line ' . __LINE__ . ': ' . $photoUrl . ": Content Type is '$ctype'");
            if (substr($ctype, 0, 4) === 'text') {
                $body = $req->getResponseBody();
                if ($body !== false) {
                    $this->logger->error("Details: <PRE>" . $body . "</PRE>\n");
                }
            }
            return false;
        }

        $fp2 = fopen($path, 'w');
        if ($fp2 === false) {
            $this->logger->error("Failed to open [$path] for writing  at " . __FILE__ . ' line ' . __LINE__ . '...<BR>');
            return false;
        }
        fputs($fp2, $image);
        return true;
    }

    /**
     * Get the URL for the Name cover image stored locally.
     *
     * @param bool $thumb Get the thumbnail (default) or bigger variant (max width 1000 pixels - FALSE)
     * @return string|bool URL or FALSE if none
     * @see IMDB page / (NamePage)
     */
    public function photoLocalurl(bool $thumb = true): string|bool
    {
        if ($thumb) {
            $ext = '';
        } else {
            $ext = '_big';
        }
        if (!is_dir($this->config->photoroot)) {
            if (mkdir($this->config->photoroot, 0777, true) === false) {
                $this->logger->error('<br>***ERROR*** The configured image directory does not exist and couldn\'t be created.');
                return false;
            }
        }
        $path = $this->config->photoroot . "nm{$this->imdbID}{$ext}.jpg";
        if (file_exists($path)) {
            return $this->config->photodir . "nm{$this->imdbID}{$ext}.jpg";
        }
        if (!is_writable($this->config->photoroot)) {
            $this->logger->error('<BR>***ERROR*** The configured image directory lacks write permission!<BR>');
            return false;
        }
        if ($this->savephoto($path, $thumb)) {
            return $this->config->photodir . "nm{$this->imdbID}{$ext}.jpg";
        }
        return false;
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
    private function populatePoster(): void
    {
        $data = $this->graphql->query(NameQueries::QUERY_POSTER, 'Poster', ['id' => "nm$this->imdbID"]);
        if (
            isset($data->name->primaryImage->url) &&
            is_string($data->name->primaryImage->url) &&
            $data->name->primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $data->name->primaryImage->url);
            $this->mainPoster = $img . 'QL100_UX1000_.jpg';

            if (
                isset($data->name->primaryImage->width, $data->name->primaryImage->height) &&
                $data->name->primaryImage->width !== 0 &&
                $data->name->primaryImage->height !== 0
            ) {
                $fullImageWidth = $data->name->primaryImage->width;
                $fullImageHeight = $data->name->primaryImage->height;
                $newImageWidth = $this->config->namePhotoThumbnailWidth;
                $newImageHeight = $this->config->namePhotoThumbnailHeight;
                $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, $newImageWidth, $newImageHeight);
                $this->mainPosterThumb = $img . $parameter;
            }
        }
    }
}
