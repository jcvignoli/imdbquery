<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Media;

use Imdb\MediaDownloader;

/**
 * Shared poster/cover photo retrieval, saving, and local URL resolution for TitleMedia and NameMedia.
 *
 * @see \Imdb\Title\Components\TitleMedia
 * @see \Imdb\Name\Components\NameMedia
 */
trait PosterMediaTrait
{
    protected ?string $mainPoster = null;
    protected ?string $mainPosterThumb = null;
    private ?MediaDownloader $mediaDownloader = null;

    /**
     * Populate $this->mainPoster and $this->mainPosterThumb from GraphQL.
     *
     * @return void
     */
    abstract protected function populatePoster(): void;

    /**
     * IMDb entity prefix used for local filenames ('tt' or 'nm').
     *
     * @return string
     */
    abstract protected function mediaPrefix(): string;

    /**
     * Whether photoLocalurl() should attempt to create $config->photoroot if missing.
     *
     * @return bool
     */
    protected function shouldCreateMissingPhotoRoot(): bool
    {
        return false;
    }

    /**
     * Get the main photo image URL for thumbnail or full size.
     *
     * @param bool $thumb Get the thumbnail or full size (max 1000 pixels)
     * @return string|false Photo URL if found, false otherwise
     */
    public function photo(bool $thumb = true): string|bool
    {
        if ($this->mainPoster === null || $this->mainPoster === '') {
            $this->populatePoster();
        }
        if ($thumb === true) {
            return ($this->mainPosterThumb === null || $this->mainPosterThumb === '')
                ? false
                : $this->mainPosterThumb;
        }
        if ($this->mainPoster === null || $this->mainPoster === '') {
            return false;
        }

        return $this->mainPoster;
    }

    /**
     * Save the poster/cover image to disk.
     *
     * @param string $path Where to store the file
     * @param bool $thumb Get the thumbnail or bigger variant (max width 1000 pixels - FALSE)
     * @return bool Success
     */
    public function savephoto(string $path, bool $thumb = true): bool
    {
        $photoUrl = $this->photo($thumb);
        if ($photoUrl === false || $photoUrl === '') {
            return false;
        }

        if ($this->mediaDownloader === null) {
            $this->mediaDownloader = new MediaDownloader($this->config, $this->logger);
        }

        return $this->mediaDownloader->downloadImage($photoUrl, $path);
    }

    /**
     * Get the local URL for the cover image, downloading it if necessary.
     *
     * @param bool $thumb Get the thumbnail (default) or bigger variant (max width 1000 pixels - FALSE)
     * @return string|bool Local URL or FALSE if unavailable
     */
    public function photoLocalurl(bool $thumb = true): string|bool
    {
        $ext = $thumb ? '' : '_big';
        $prefix = $this->mediaPrefix();

        if (!is_dir($this->config->photoroot)) {
            if ($this->shouldCreateMissingPhotoRoot()) {
                if (@mkdir($this->config->photoroot, 0777, true) === false) {
                    $this->logger->error(
                        "[{$prefix}] Configured image directory [{$this->config->photoroot}] does not exist and could not be created"
                    );
                    return false;
                }
            } else {
                $this->logger->error(
                    "[{$prefix}] Configured image directory [{$this->config->photoroot}] does not exist"
                );
                return false;
            }
        }

        $filename = "{$prefix}{$this->imdbID}{$ext}.jpg";
        $path = $this->config->photoroot . $filename;
        if (file_exists($path)) {
            return $this->config->photodir . $filename;
        }

        if (!is_writable($this->config->photoroot)) {
            $this->logger->error(
                "[{$prefix}] Configured image directory [{$this->config->photoroot}] lacks write permission"
            );
            return false;
        }

        if ($this->savephoto($path, $thumb)) {
            return $this->config->photodir . $filename;
        }

        return false;
    }

    /**
     * Populate $this->mainPoster and $this->mainPosterThumb from a GraphQL primaryImage node.
     *
     * @param mixed $primaryImage GraphQL primaryImage node
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @param string $fullSuffix IMDb URL suffix for the full-size image
     * @return void
     */
    protected function populatePosterFromNode(
        mixed $primaryImage,
        int $thumbWidth,
        int $thumbHeight,
        string $fullSuffix = 'QL100_UX1000_.jpg'
    ): void {
        if (
            is_object($primaryImage)
            && isset($primaryImage->url)
            && is_string($primaryImage->url)
            && $primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            $this->mainPoster = $img . $fullSuffix;
            $this->mainPosterThumb = $this->imageFunctions->buildThumbnailUrl(
                $primaryImage,
                $thumbWidth,
                $thumbHeight
            );
        }
    }
}
