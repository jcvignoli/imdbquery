<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Request;
use Imdb\Title\TitleQueries;

/**
 * Photos, posters, trailers, and video media component for Title.
 *
 * @see \Imdb\Title
 */
class TitleMedia extends AbstractTitleComponent
{
    protected ?string $mainPoster = null;
    protected ?string $mainPosterThumb = null;
    /** @var list<string> */
    protected array $mainPhoto = [];
    /** @var list<array{name: string, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, videoUrl: string|null, videoImageUrl: string|null}> */
    protected array $trailers = [];
    /** @var array<string, list<array{id: string|null, name: string, runtime: string, description: string, titleName: string, titleYear: int, playbackUrl: string|null, imageUrl: string|null}>> */
    protected array $videos = [];

    /**
     * Get the main photo image url for thumbnail or full size
     * @param bool $thumb get the thumbnail (height: 281) or large (max 1000 pixels)
     * @return string|false|null photo (string URL if found, FALSE otherwise)
     * @see IMDB page / (TitlePage)
     */
    public function photo(bool $thumb = true): string|bool|null
    {
        if ($this->mainPoster === null || $this->mainPoster === '') {
            $this->populatePoster();
        }
        if (!$thumb && ($this->mainPoster === null || $this->mainPoster === '')) {
            return false;
        }
        if ($thumb && ($this->mainPosterThumb === null || $this->mainPosterThumb === '')) {
            return false;
        }
        if ($thumb) {
            return $this->mainPosterThumb;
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
        if ($photoUrl === false || $photoUrl === null || $photoUrl === '') {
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
            $this->debugScalar("*photoerror* at " . __FILE__ . " line " . __LINE__ . ": " . $photoUrl . ": Content Type is '$ctype'");
            if (substr($ctype, 0, 4) === 'text') {
                $body = $req->getResponseBody();
                $this->debugScalar("Details: <PRE>" . (is_string($body) ? $body : '') . "</PRE>\n");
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
            $this->debugScalar("<BR>***ERROR*** The configured image directory does not exist!<BR>");
            return false;
        }
            $path = $this->config->photoroot . "tt{$this->imdbID}" . "{$ext}.jpg";
        if (file_exists($path)) {
            return $this->config->photodir . "tt{$this->imdbID}" . "{$ext}.jpg";
        }
        if (!is_writable($this->config->photoroot)) {
            $this->debugScalar("<BR>***ERROR*** The configured image directory lacks write permission!<BR>");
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
        if ($this->mainPhoto === []) {
            $query = TitleQueries::getMainPhotoQuery($amount);
            $data = $this->graphql->query($query, "MainPhoto", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->mainPhoto;
            }
            if (
                isset($data->title->images->edges) &&
                is_array($data->title->images->edges) &&
                count($data->title->images->edges) > 0
            ) {
                foreach ($data->title->images->edges as $edge) {
                    if (isset($edge->node->url) && is_string($edge->node->url) && $edge->node->url !== '') {
                        $imgUrl = str_replace('.jpg', '', $edge->node->url);
                        if ($thumb === true && isset($edge->node->width, $edge->node->height)) {
                            $fullImageWidth = $edge->node->width;
                            $fullImageHeight = $edge->node->height;
                            $newImageHeight = $this->config->mainphotoThumbnailHeight;
                            // calculate new width
                            $newImageWidth = $this->imageFunctions->thumbUrlNewWidth($fullImageWidth, $fullImageHeight, $newImageHeight);
                            $this->mainPhoto[] = $imgUrl . 'QL75_UX' . (string) $newImageWidth . '_.jpg';
                        } else {
                            $this->mainPhoto[] = $imgUrl . 'QL100_UX1000_.jpg';
                        }
                    }
                }
            }
        }
        return $this->mainPhoto;
    }

    /**
     * Get video URL's and images from videogallery page (Trailers only)
     * @param bool $customThumb Default: true
     *    true: old style imdb custom thumb (fixed 200x150)
     *    false: new style (fixed 500x281)
     *
     * @return list<array{name: string, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, videoUrl: string|null, videoImageUrl: string|null}>
     */
    public function trailer(bool $customThumb = true): array
    {
        if ($this->trailers === []) {
            $query = TitleQueries::QUERY_TRAILERS;
            $data = $this->graphql->query($query, "Video", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->trailers;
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
                    $titleName = isset($edge->node->primaryTitle->titleText->text) ?
                                    $edge->node->primaryTitle->titleText->text : null;
                    $runtime = isset($edge->node->runtime->value) ?
                                    $edge->node->runtime->value : null;
                    $thumbnailUrl = isset($edge->node->thumbnail->url) && is_string($edge->node->thumbnail->url) ?
                                        $edge->node->thumbnail->url : null;
                    $thumbUrl = '';
                    if ($thumbnailUrl !== null && $thumbnailUrl !== '') {
                        //CustomThumb
                        if ($customThumb !== false) {
                            $timeString = '';
                            if ($runtime !== null && $runtime !== 0) {
                                $timeString .= sprintf("%02d", ($runtime / 60)) . '%253A' . sprintf("%02d", $runtime % 60);
                            }
                            $title = '';
                            if ($titleName !== null && $titleName !== '') {
                                $title = rawurlencode(rawurlencode($titleName));
                            }
                            $thumbUrl = str_replace('.jpg', '', $thumbnailUrl);
                            $thumbUrl .= '1_SP330,330,0,C,0,0,0_CR65,90,200,150_'
                                        . 'PIimdb-blackband-204-14,TopLeft,0,0_'
                                        . 'PIimdb-blackband-204-28,BottomLeft,0,1_CR0,0,200,150_'
                                        . 'PIimdb-bluebutton-big,BottomRight,-1,-1_'
                                        . 'ZATrailer,4,123,16,196,verdenab,8,255,255,255,1_'
                                        . 'ZAon%2520IMDb,4,1,14,196,verdenab,7,255,255,255,1_'
                                        . 'ZA' . $timeString . ',164,1,14,36,verdenab,7,255,255,255,1_'
                                        . 'ZA' . $title . ',4,138,14,176,arialbd,7,255,255,255,1_.jpg';
                        } elseif (isset($edge->node->thumbnail->width, $edge->node->thumbnail->height)) {
                            // New style thumb
                            $fullImageWidth = $edge->node->thumbnail->width;
                            $fullImageHeight = $edge->node->thumbnail->height;
                            $img = str_replace('.jpg', '', $thumbnailUrl);
                            $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, 500, 281);
                             $thumbUrl = $img . $parameter;
                        }
                    }
                    $this->trailers[] = array(
                        'name' => $edge->node->name->value,
                        'runtime' => $runtime,
                        'description' => $edge->node->description->value,
                        'titleName' => $titleName,
                        'titleYear' => (int) $edge->node->primaryTitle->releaseYear->year,
                        'videoUrl' => $embedUrl,
                        'videoImageUrl' => $thumbUrl
                    );
                }
            }
        }
        return $this->trailers;
    }

    /**
     * Get all video URL's and images from videogallery page
     * @return array<string, list<array{id: string|null, name: string, runtime: string, description: string, titleName: string, titleYear: int, playbackUrl: string|null, imageUrl: string|null}>>
     */
    public function video(): array
    {
        if ($this->videos === []) {
            $query = TitleQueries::QUERY_VIDEOS;
            $data = $this->graphql->query($query, "Video", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->videos;
            }
            if (
                isset($data->title->videoStrip->edges) &&
                is_array($data->title->videoStrip->edges) &&
                count($data->title->videoStrip->edges) > 0
            ) {
                foreach ($data->title->videoStrip->edges as $edge) {
                    $thumbUrl = null;
                    $rawVideoId = $edge->node->id ?? null;
                    $videoId = is_string($rawVideoId) ?
                                    str_replace('vi', '', $rawVideoId) : null;
                    if (isset($edge->node->thumbnail->url, $edge->node->thumbnail->width, $edge->node->thumbnail->height) && is_string($edge->node->thumbnail->url) && $edge->node->thumbnail->url !== '') {
                        $fullImageWidth = $edge->node->thumbnail->width;
                        $fullImageHeight = $edge->node->thumbnail->height;
                        $img = str_replace('.jpg', '', $edge->node->thumbnail->url);
                        $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, 500, 281);
                        $thumbUrl = $img . $parameter;
                    }
                    $this->videos[$edge->node->contentType->displayName->value][] = array(
                        'id' => $videoId,
                        'name' => $edge->node->name->value,
                        'runtime' => $edge->node->runtime->value,
                        'description' => $edge->node->description->value,
                        'titleName' => $edge->node->primaryTitle->titleText->text,
                        'titleYear' => (int) $edge->node->primaryTitle?->releaseYear?->year,
                        'playbackUrl' => $videoId !== null && $videoId !== '' ?
                                                'https://www.imdb.com/video/vi' . $videoId . '/' : null,
                        'imageUrl' => $thumbUrl
                    );
                }
            }
        }
        return $this->videos;
    }
}
