<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Request;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Photos, posters, trailers, and video media component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type TitleVideoDef from Title
 * @phpstan-import-type TrailerDef from Title
 */
final class TitleMedia extends AbstractTitleComponent
{
    protected ?string $mainPoster = null;
    protected ?string $mainPosterThumb = null;

    /**
     * Get the main photo image url for thumbnail or full size
     * @param bool $thumb get the thumbnail (height: 281) or large (max 1000 pixels)
     * @return string|false photo (string URL if found, FALSE otherwise)
     * @see IMDB page / (TitlePage)
     */
    public function photo(bool $thumb = true): string|bool
    {
        if ($this->mainPoster === null || $this->mainPoster === '') {
            $this->populatePoster();
        }
        if (!$thumb && ($this->mainPoster === null || $this->mainPoster === '')) {
            return false;
        }
        if ($thumb) {
            return ($this->mainPosterThumb === null || $this->mainPosterThumb === '')
                ? false
                : $this->mainPosterThumb;
        }
        return $this->mainPoster;
    }

    /**
     * Save the poster/cover image to disk
     * @param string $path where to store the file
     * @param bool $thumb get the thumbnail or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return boolean success
     * @see IMDB page / (TitlePage)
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
            strpos($req->getResponseHeader("Content-Type"), 'image/jpeg') === 0 ||
            strpos($req->getResponseHeader("Content-Type"), 'image/gif') === 0 ||
            strpos($req->getResponseHeader("Content-Type"), 'image/bmp') === 0
        ) {
            $image = $req->getResponseBody();
            if ($image === false) {
                return false;
            }
        } else {
            $ctype = $req->getResponseHeader("Content-Type");
            $this->logger->error("*photoerror* at " . __FILE__ . " line " . __LINE__ . ": " . $photoUrl . ": Content Type is '$ctype'");
            if (substr($ctype, 0, 4) === 'text') {
                $body = $req->getResponseBody();
                $this->logger->error("Details: <PRE>" . (is_string($body) ? $body : '') . "</PRE>\n");
            }
            return false;
        }

        $fp2 = fopen($path, "w");
        if ($fp2 === false) {
            $this->logger->warning("Failed to open [$path] for writing  at " . __FILE__ . " line " . __LINE__ . "...<BR>");
            return false;
        }
        fputs($fp2, $image);
        return true;
    }

    /**
     * Get the URL for the movies cover image
     * @param bool $thumb get the thumbnail (default) or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return string|bool url (string URL or FALSE if none)
     * @see IMDB page / (TitlePage)
     */
    public function photoLocalurl(bool $thumb = true): string|bool
    {
        if ($thumb) {
            $ext = "";
        } else {
            $ext = "_big";
        }
        if (!is_dir($this->config->photoroot)) {
            $this->logger->error("<BR>***ERROR*** The configured image directory does not exist!<BR>");
            return false;
        }
        $path = $this->config->photoroot . "tt{$this->imdbID}" . "{$ext}.jpg";
        if (file_exists($path)) {
            return $this->config->photodir . "tt{$this->imdbID}" . "{$ext}.jpg";
        }
        if (!is_writable($this->config->photoroot)) {
            $this->logger->error("<BR>***ERROR*** The configured image directory lacks write permission!<BR>");
            return false;
        }
        if ($this->savephoto($path, $thumb)) {
            return $this->config->photodir . "tt{$this->imdbID}" . "{$ext}.jpg";
        }
        return false;
    }

    /**
     * Setup cover photo (thumbnail and big variant)
     * @see IMDB page / (TitlePage)
     */
    private function populatePoster(): void
    {
        $query = TitleQueries::QUERY_POSTER;
        $data = $this->graphql->query($query, "Poster", ["id" => "tt$this->imdbID"]);
        if (isset($data->title->primaryImage->url) && is_string($data->title->primaryImage->url) && $data->title->primaryImage->url !== '') {
            $img = str_replace('.jpg', '', $data->title->primaryImage->url);
            // full image
            $this->mainPoster = $img . 'QL100_SX1000_.jpg';
            // thumb image
            if (
                isset($data->title->primaryImage->width, $data->title->primaryImage->height)
                && $data->title->primaryImage->width !== 0
                && $data->title->primaryImage->height !== 0
            ) {
                $fullImageWidth = $data->title->primaryImage->width;
                $fullImageHeight = $data->title->primaryImage->height;
                $newImageWidth = $this->config->photoThumbnailWidth;
                $newImageHeight = $this->config->photoThumbnailHeight;
                $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, $newImageWidth, $newImageHeight);
                $this->mainPosterThumb = $img . $parameter;
            }
        }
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
