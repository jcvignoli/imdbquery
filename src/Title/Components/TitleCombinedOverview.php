<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Combined title overview component retrieving and caching main title details in a single GraphQL request.
 *
 * @see \Imdb\TitleCombined
 */
class TitleCombinedOverview
{
    /** @var array{title: string|null, originalTitle: string|null, imdbid: string, reDirectId: string|false, movieType: string|null, year: int|string|null, endYear: int|string|null, imgThumb: string|null, imgFull: string|null, runtime: int|float, rating: float|int, genre: list<array{mainGenre: string|null, subGenre: list<string>}>|null, plotoutline: string|null, credits: array<string, list<array{name: string|null, imdbid: string|null}>>|null}|array{} */
    protected array $main = [];

    /**
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Image $imageFunctions Image URL helper
     * @param int $newImageWidth Configured poster thumbnail width
     * @param int $newImageHeight Configured poster thumbnail height
     */
    public function __construct(
        protected readonly string $imdbID,
        protected readonly GraphQL $graphql,
        protected readonly Image $imageFunctions,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Get main values of an IMDb title (top section of the IMDb page).
     *
     * @return array{title: string|null, originalTitle: string|null, imdbid: string, reDirectId: string|false, movieType: string|null, year: int|string|null, endYear: int|string|null, imgThumb: string|null, imgFull: string|null, runtime: int|float, rating: float|int, genre: list<array{mainGenre: string|null, subGenre: list<string>}>|null, plotoutline: string|null, credits: array<string, list<array{name: string|null, imdbid: string|null}>>|null}|array{}
     */
    public function main(): array
    {
        $query = TitleQueries::QUERY_TITLE_COMBINED_MAIN;
        $data = $this->graphql->query($query, "TitleCombinedMain", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $this->main;
        }

        $canonicalId = is_object($data->title->meta ?? null)
            && isset($data->title->meta->canonicalId)
            && is_string($data->title->meta->canonicalId)
            ? $data->title->meta->canonicalId
            : null;
        $reDirectId = $canonicalId !== null ? $this->checkRedirect($canonicalId) : false;

        $titleText = isset($data->title->titleText->text) && is_string($data->title->titleText->text)
            ? trim(str_replace('"', ':', trim($data->title->titleText->text, '"')))
            : null;
        $originalTitleText = isset($data->title->originalTitleText->text)
            && is_string($data->title->originalTitleText->text)
            ? trim(str_replace('"', ':', trim($data->title->originalTitleText->text, '"')))
            : null;

        $primaryImage = is_object($data->title->primaryImage ?? null) ? $data->title->primaryImage : null;
        $imgThumb = $primaryImage !== null ? $this->populatePoster($primaryImage, true) : null;
        $imgFull = $primaryImage !== null ? $this->populatePoster($primaryImage, false) : null;

        $genres = isset($data->title->titleGenres->genres) && is_array($data->title->titleGenres->genres)
            ? TitleHydrator::hydrateGenres($data->title->titleGenres->genres)
            : null;

        $credits = isset($data->title->principalCredits) && is_array($data->title->principalCredits)
            ? TitleHydrator::hydratePrincipalCredits($data->title->principalCredits)
            : null;

        $this->main = array(
            'title' => $titleText,
            'originalTitle' => $originalTitleText,
            'imdbid' => $this->imdbID,
            'reDirectId' => $reDirectId,
            'movieType' => isset($data->title->titleType->text) && is_string($data->title->titleType->text)
                ? $data->title->titleType->text : null,
            'year' => isset($data->title->releaseYear->year)
                && (is_int($data->title->releaseYear->year) || is_string($data->title->releaseYear->year))
                ? $data->title->releaseYear->year : null,
            'endYear' => isset($data->title->releaseYear->endYear)
                && (is_int($data->title->releaseYear->endYear) || is_string($data->title->releaseYear->endYear))
                ? $data->title->releaseYear->endYear : null,
            'imgThumb' => $imgThumb,
            'imgFull' => $imgFull,
            'runtime' => isset($data->title->runtime->seconds)
                && (is_int($data->title->runtime->seconds) || is_float($data->title->runtime->seconds))
                ? (float) $data->title->runtime->seconds / 60.0 : 0,
            'rating' => isset($data->title->ratingsSummary->aggregateRating)
                && (is_float($data->title->ratingsSummary->aggregateRating)
                    || is_int($data->title->ratingsSummary->aggregateRating))
                ? $data->title->ratingsSummary->aggregateRating : 0,
            'genre' => $genres,
            'plotoutline' => isset($data->title->plot->plotText->plainText)
                && is_string($data->title->plot->plotText->plainText)
                ? $data->title->plot->plotText->plainText : null,
            'credits' => $credits,
        );
        return $this->main;
    }

    /**
     * Setup cover photo (thumbnail and big variant).
     *
     * @param object $primaryImage primary image object found in main()
     * @param bool $thumb Whether to return thumbnail URL
     * @return string|null
     */
    private function populatePoster(object $primaryImage, bool $thumb): ?string
    {
        if (isset($primaryImage->url) && is_string($primaryImage->url)) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            if ($thumb === true && isset($primaryImage->width, $primaryImage->height) && is_int($primaryImage->width) && is_int($primaryImage->height)) {
                $fullImageWidth = $primaryImage->width;
                $fullImageHeight = $primaryImage->height;
                $parameter = $this->imageFunctions->resultParameter(
                    $fullImageWidth,
                    $fullImageHeight,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
                return $img . $parameter;
            }
            return $img . 'QL100_SX1000_.jpg';
        }
        return null;
    }

    /**
     * Check if imdbid is redirected to another id or not.
     *
     * @param string $titleImdbId the returned imdbid from GraphQL call
     * @return string|false the new redirected imdbId or false (no redirect)
     */
    private function checkRedirect(string $titleImdbId): string|false
    {
        $titleImdbId = str_replace('tt', '', $titleImdbId);
        if ($titleImdbId !== $this->imdbID) {
            return $titleImdbId;
        }
        return false;
    }
}
