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
 */
class NameMedia extends AbstractNameComponent
{
    protected ?string $mainPoster = null;
    protected ?string $mainPosterThumb = null;
    /** @var string[] */
    protected array $mainPhoto = [];
    /** @phpstan-var array<string, list<array{ id: string, name: string|null, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, playbackUrl: string, imageUrl: string|null }>> */
    protected array $videos = [];
    /** @phpstan-var list<array{ id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null }> */
    protected array $news = [];

    /**
     * Get the main photo image url for thumbnail or full size.
     *
     * @param bool $thumb Get the thumbnail (140x207 pixels) or large (max 1000 pixels)
     * @return string|false|null Photo URL if found, false otherwise, or null
     * @see IMDB page / (NamePage)
     */
    public function photo(bool $thumb = true): string|bool|null
    {
        if ($this->mainPoster === null || $this->mainPoster === '') {
            $this->populatePoster();
        }
        if ($thumb === false && ($this->mainPoster === null || $this->mainPoster === '')) {
            return false;
        }
        if ($thumb === true && ($this->mainPosterThumb === null || $this->mainPosterThumb === '')) {
            return false;
        }
        if ($thumb === true) {
            return $this->mainPosterThumb;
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
        if ($photoUrl === false || $photoUrl === null || $photoUrl === '') {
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
            $this->debugScalar('*photoerror* at ' . __FILE__ . ' line ' . __LINE__ . ': ' . $photoUrl . ": Content Type is '$ctype'");
            if (substr($ctype, 0, 4) === 'text') {
                $body = $req->getResponseBody();
                if ($body !== false) {
                    $this->debugScalar("Details: <PRE>" . $body . "</PRE>\n");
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
                $this->debugScalar('<br>***ERROR*** The configured image directory does not exist and couldn\'t be created.');
                return false;
            }
        }
        $path = $this->config->photoroot . "nm{$this->imdbID}{$ext}.jpg";
        if (file_exists($path)) {
            return $this->config->photodir . "nm{$this->imdbID}{$ext}.jpg";
        }
        if (!is_writable($this->config->photoroot)) {
            $this->debugScalar('<BR>***ERROR*** The configured image directory lacks write permission!<BR>');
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
        if ($this->mainPhoto === []) {
            $query = NameQueries::getMainPhotoQuery($amount);
            $data = $this->graphql->query($query, 'MainPhoto', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->mainPhoto;
            }
            if (
                isset($data->name->images->edges) &&
                is_array($data->name->images->edges) &&
                count($data->name->images->edges) > 0
            ) {
                foreach ($data->name->images->edges as $edge) {
                    if (isset($edge->node->url) && is_string($edge->node->url) && $edge->node->url !== '') {
                        $imgUrl = str_replace('.jpg', '', $edge->node->url);
                        if ($thumb === true && isset($edge->node->width, $edge->node->height)) {
                            $fullImageWidth = $edge->node->width;
                            $fullImageHeight = $edge->node->height;
                            $newImageHeight = $this->config->mainphotoThumbnailHeight;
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
     * Get all video URLs and images from videogallery page.
     *
     * @phpstan-return array<string, list<array{
     *     id: string,
     *     name: string|null,
     *     runtime: int|null,
     *     description: string|null,
     *     titleName: string|null,
     *     titleYear: int|null,
     *     playbackUrl: string,
     *     imageUrl: string|null
     * }>>
     */
    public function video(): array
    {
        if ($this->videos === []) {
            $data = $this->graphql->query(NameQueries::QUERY_VIDEO, 'Video', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->videos;
            }
            if (
                isset($data->name->primaryVideos->edges) &&
                is_array($data->name->primaryVideos->edges) &&
                count($data->name->primaryVideos->edges) > 0
            ) {
                foreach ($data->name->primaryVideos->edges as $edge) {
                    $videoId = NameHydrator::stripPrefix($edge->node->id ?? null, 'vi');
                    $thumbUrl = NameHydrator::buildThumbnailUrl($edge->node->thumbnail ?? null, $this->imageFunctions, 500, 281);
                    $contentType = isset($edge->node->contentType->displayName->value) && is_string($edge->node->contentType->displayName->value) ?
                        $edge->node->contentType->displayName->value : '';
                    $this->videos[$contentType][] = [
                        'id' => $videoId,
                        'name' => isset($edge->node->name->value) && is_string($edge->node->name->value) ?
                            $edge->node->name->value : null,
                        'runtime' => isset($edge->node->runtime->value) && is_int($edge->node->runtime->value) ?
                            $edge->node->runtime->value : null,
                        'description' => isset($edge->node->description->value) && is_string($edge->node->description->value) ?
                            $edge->node->description->value : null,
                        'titleName' => isset($edge->node->primaryTitle->titleText->text) && is_string($edge->node->primaryTitle->titleText->text) ?
                            $edge->node->primaryTitle->titleText->text : null,
                        'titleYear' => isset($edge->node->primaryTitle->releaseYear->year) && is_int($edge->node->primaryTitle->releaseYear->year) ?
                            $edge->node->primaryTitle->releaseYear->year : null,
                        'playbackUrl' => $videoId !== '' ?
                            'https://www.imdb.com/video/vi' . $videoId . '/' : '',
                        'imageUrl' => $thumbUrl
                    ];
                }
            }
        }
        return $this->videos;
    }

    /**
     * Get news items about this name, max 100 items.
     *
     * @phpstan-return list<array{
     *     id: string,
     *     title: string|null,
     *     author: string|null,
     *     date: string|null,
     *     extUrl: string|null,
     *     extHomepageUrl: string|null,
     *     extHomepageLabel: string|null,
     *     textHtml: string|null,
     *     textText: string|null,
     *     thumbnailUrl: string|null
     * }>
     */
    public function news(): array
    {
        if ($this->news === []) {
            $data = $this->graphql->query(NameQueries::QUERY_NEWS, 'News', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->news;
            }
            if (
                isset($data->name->news->edges) &&
                is_array($data->name->news->edges) &&
                count($data->name->news->edges) > 0
            ) {
                foreach ($data->name->news->edges as $edge) {
                    $thumbUrl = NameHydrator::buildThumbnailUrl($edge->node->image ?? null, $this->imageFunctions, 500, 281);
                    $this->news[] = [
                        'id' => NameHydrator::stripPrefix($edge->node->id ?? null, 'ni'),
                        'title' => isset($edge->node->articleTitle->plainText) && is_string($edge->node->articleTitle->plainText) ?
                            $edge->node->articleTitle->plainText : null,
                        'author' => isset($edge->node->byline) && is_string($edge->node->byline) ?
                            $edge->node->byline : null,
                        'date' => isset($edge->node->date) && is_string($edge->node->date) ?
                            $edge->node->date : null,
                        'extUrl' => isset($edge->node->externalUrl) && is_string($edge->node->externalUrl) ?
                            $edge->node->externalUrl : null,
                        'extHomepageUrl' => isset($edge->node->source->homepage->url) && is_string($edge->node->source->homepage->url) ?
                            $edge->node->source->homepage->url : null,
                        'extHomepageLabel' => isset($edge->node->source->homepage->label) && is_string($edge->node->source->homepage->label) ?
                            $edge->node->source->homepage->label : null,
                        'textHtml' => isset($edge->node->text->plaidHtml) && is_string($edge->node->text->plaidHtml) ?
                            $edge->node->text->plaidHtml : null,
                        'textText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) ?
                            $edge->node->text->plainText : null,
                        'thumbnailUrl' => $thumbUrl
                    ];
                }
            }
        }
        return $this->news;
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
