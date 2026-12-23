<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title;

use Imdb\Image;
use Imdb\Title;
use stdClass;

/**
 * Normalization and hydration routines mapping raw IMDb GraphQL node structures into PHP arrays.
 *
 * @see \Imdb\Title
 *
 * @phpstan-import-type CreditsArrayDef from Title
 * @phpstan-import-type CompCredits from Title
 */
final class TitleHydrator
{
    /**
     * Clean and strip IMDb ID prefixes ('tt', 'nm', 'co', etc.).
     *
     * @param string|null $rawId Raw IMDb identifier (e.g. 'nm0000206', 'co0012345')
     * @param string $prefix Prefix to strip (e.g. 'nm', 'co', 'tt')
     * @return string Clean numeric or alphanumeric ID
     */
    public static function cleanId(?string $rawId, string $prefix): string
    {
        if ($rawId === null) {
            return '';
        }

        return str_replace($prefix, '', $rawId);
    }

    /**
     * Build full and thumbnail image URLs from an IMDb primaryImage object.
     *
     * @param object|null $primaryImage Raw primaryImage object (url, width, height)
     * @param Image $imageFunctions Image URL parameter helper
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{full: string|null, thumb: string|null}
     */
    public static function buildImageUrls(?object $primaryImage, Image $imageFunctions, int $thumbWidth, int $thumbHeight): array
    {
        $full = null;
        $thumb = null;

        if (
            $primaryImage !== null
            && isset($primaryImage->url)
            && is_string($primaryImage->url)
            && $primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            $full = $img . 'QL100_UX1000_.jpg';
            if (
                isset($primaryImage->width, $primaryImage->height)
                && is_int($primaryImage->width)
                && is_int($primaryImage->height)
            ) {
                $parameter = $imageFunctions->resultParameter(
                    $primaryImage->width,
                    $primaryImage->height,
                    $thumbWidth,
                    $thumbHeight
                );
                $thumb = $img . $parameter;
            }
        }

        return array(
            'full' => $full,
            'thumb' => $thumb,
        );
    }

    /**
     * Build human-readable airdate string from date parts array (e.g. '20 Jan. 2008').
     *
     * @param array{day: int|null, month: int|null, year: int|null} $date
     * @return string|null
     */
    public static function buildHumanDateString(array $date): ?string
    {
        $airDate = null;
        if (isset($date['day']) && $date['day'] !== 0) {
            $airDate .= $date['day'];
            if (isset($date['month']) && $date['month'] !== 0) {
                $airDate .= ' ';
            }
        }
        if (isset($date['month']) && $date['month'] !== 0) {
            $dateObj = \DateTimeImmutable::createFromFormat('!m', (string) $date['month']);
            if ($dateObj !== false) {
                $airDate .= $dateObj->format('M') . '.';
            }
            if (isset($date['year']) && $date['year'] !== 0) {
                $airDate .= ' ';
            }
        }
        if (isset($date['year']) && $date['year'] !== 0) {
            $airDate .= $date['year'];
        }
        return $airDate;
    }

    /**
     * Hydrate an episode edge into a standardized episode record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param int|string $seasonYear Season number or year
     * @param Image $imageFunctions Image URL parameter helper
     * @param bool $thumb Whether thumbnail format is requested
     * @param int $thumbWidth Desired thumbnail width
     * @param int $thumbHeight Desired thumbnail height
     * @return array{imdbid: string|null, title: string|null, airdate: string|null, airdateParts: array{day: int|null, month: int|null, year: int|null}, plot: string|null, season: int|string, episode: int|string|null, imgUrl: string|null}
     */
    public static function hydrateEpisodeEdge(
        stdClass $edge,
        int|string $seasonYear,
        Image $imageFunctions,
        bool $thumb,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $node = $edge->node ?? null;
        $dateParts = array(
            'day' => is_object($node) && isset($node->releaseDate->day) && is_int($node->releaseDate->day)
                ? $node->releaseDate->day : null,
            'month' => is_object($node) && isset($node->releaseDate->month) && is_int($node->releaseDate->month)
                ? $node->releaseDate->month : null,
            'year' => is_object($node) && isset($node->releaseDate->year) && is_int($node->releaseDate->year)
                ? $node->releaseDate->year : null,
        );
        $airDate = self::buildHumanDateString($dateParts);

        $epNumber = null;
        if (is_object($node) && isset($node->series->displayableEpisodeNumber->episodeNumber->episodeNumber)) {
            $epNumber = $node->series->displayableEpisodeNumber->episodeNumber->episodeNumber;
            if ($epNumber === 'unknown') {
                $epNumber = -1;
            }
        }

        $imgUrl = null;
        if (
            is_object($node)
            && isset($node->primaryImage->url)
            && is_string($node->primaryImage->url)
            && $node->primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $node->primaryImage->url);
            if (
                $thumb === true
                && isset($node->primaryImage->width, $node->primaryImage->height)
                && is_int($node->primaryImage->width)
                && is_int($node->primaryImage->height)
            ) {
                $param = $imageFunctions->resultParameter(
                    $node->primaryImage->width,
                    $node->primaryImage->height,
                    $thumbWidth,
                    $thumbHeight
                );
                $imgUrl = $img . $param;
            } else {
                $imgUrl = $img . 'QL100_SX1000_.jpg';
            }
        }

        $rawEpId = is_object($node) ? ($node->id ?? null) : null;
        $epId = is_string($rawEpId) ? self::cleanId($rawEpId, 'tt') : null;

        $titleText = is_object($node) && isset($node->titleText->text) && is_string($node->titleText->text)
            ? $node->titleText->text : null;
        $plotText = is_object($node) && isset($node->plot->plotText->plainText) && is_string($node->plot->plotText->plainText)
            ? $node->plot->plotText->plainText : null;

        return array(
            'imdbid' => $epId,
            'title' => $titleText,
            'airdate' => $airDate,
            'airdateParts' => $dateParts,
            'plot' => $plotText,
            'season' => $seasonYear,
            'episode' => is_int($epNumber) || is_string($epNumber) ? $epNumber : null,
            'imgUrl' => $imgUrl,
        );
    }

    /**
     * Extract plain text attributes list from node->attributes array.
     *
     * @param mixed $attributes Node attributes collection
     * @return list<string>
     */
    public static function extractTextAttributes(mixed $attributes): array
    {
        $result = array();
        if (is_array($attributes)) {
            foreach ($attributes as $attr) {
                if (is_object($attr) && isset($attr->text) && is_string($attr->text) && $attr->text !== '') {
                    $result[] = $attr->text;
                }
            }
        }
        return $result;
    }

    /**
     * Hydrate a cast edge into a standardized cast record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Configured cast thumbnail width
     * @param int $thumbHeight Configured cast thumbnail height
     * @return array{imdb: string|null, name: string|null, alias: string|null, credited: bool, character: list<string>, comment: list<string>, thumb: string|null}
     */
    public static function hydrateCastEdge(stdClass $edge, Image $imageFunctions, int $thumbWidth, int $thumbHeight): array
    {
        $node = $edge->node ?? null;
        $characters = array();
        if (is_object($node) && isset($node->characters) && is_array($node->characters)) {
            foreach ($node->characters as $char) {
                if (is_object($char) && isset($char->name) && is_string($char->name) && $char->name !== '') {
                    $characters[] = $char->name;
                }
            }
        }

        $comments = array();
        $nameAlias = null;
        $credited = true;
        if (is_object($node) && isset($node->attributes) && is_array($node->attributes)) {
            foreach ($node->attributes as $attr) {
                if (is_object($attr) && isset($attr->text) && is_string($attr->text) && $attr->text !== '') {
                    if (str_contains($attr->text, 'as ')) {
                        $nameAlias = trim(ltrim($attr->text, 'as'));
                    } elseif (stripos($attr->text, 'uncredited') !== false) {
                        $credited = false;
                    } else {
                        $comments[] = $attr->text;
                    }
                }
            }
        }

        $primaryImage = is_object($node) && isset($node->name->primaryImage) && is_object($node->name->primaryImage)
            ? $node->name->primaryImage
            : null;
        $images = self::buildImageUrls($primaryImage, $imageFunctions, $thumbWidth, $thumbHeight);

        $rawNameId = is_object($node) ? ($node->name->id ?? null) : null;
        $nameId = is_string($rawNameId) ? self::cleanId($rawNameId, 'nm') : null;

        return array(
            'imdb' => $nameId,
            'name' => is_object($node) && isset($node->name->nameText->text) && is_string($node->name->nameText->text)
                ? $node->name->nameText->text : null,
            'alias' => $nameAlias,
            'credited' => $credited,
            'character' => $characters,
            'comment' => $comments,
            'thumb' => $images['thumb'],
        );
    }

    /**
     * Hydrate a crew credit edge into a standardized crew member record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param Image $imageFunctions Image helper
     * @return array{imdb: string, name: string, jobs: list<string>, attributes: list<string>, episode: array{total: int|null, year: int|null, endYear: int|null}|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null}
     */
    public static function hydrateCrewEdge(stdClass $edge, Image $imageFunctions): array
    {
        $node = $edge->node ?? null;
        $jobs = array();
        if (is_object($node) && isset($node->jobs) && is_array($node->jobs)) {
            foreach ($node->jobs as $job) {
                if (is_object($job) && isset($job->text) && is_string($job->text) && $job->text !== '') {
                    $jobs[] = $job->text;
                }
            }
        }

        $episodes = null;
        if (is_object($node) && isset($node->episodeCredits) && is_object($node->episodeCredits)) {
            $epTotal = $node->episodeCredits->total ?? null;
            $yearRange = $node->episodeCredits->yearRange ?? null;
            $episodes = array(
                'total' => is_int($epTotal) ? $epTotal : null,
                'year' => is_object($yearRange) && isset($yearRange->year) && is_int($yearRange->year)
                    ? $yearRange->year : null,
                'endYear' => is_object($yearRange) && isset($yearRange->endYear) && is_int($yearRange->endYear)
                    ? $yearRange->endYear : null,
            );
        }

        $attributes = self::extractTextAttributes(is_object($node) ? ($node->attributes ?? null) : null);

        $primaryImage = is_object($node) && isset($node->name->primaryImage) && is_object($node->name->primaryImage)
            ? $node->name->primaryImage
            : null;
        $images = self::buildImageUrls($primaryImage, $imageFunctions, 140, 207);

        $rawNameId = is_object($node) ? ($node->name->id ?? null) : null;
        $nameId = is_string($rawNameId) ? self::cleanId($rawNameId, 'nm') : '';

        return array(
            'imdb' => $nameId,
            'name' => is_object($node) && isset($node->name->nameText->text) && is_string($node->name->nameText->text)
                ? $node->name->nameText->text : '',
            'jobs' => $jobs,
            'attributes' => $attributes,
            'episode' => $episodes,
            'titleFullImageUrl' => $images['full'],
            'titleThumbImageUrl' => $images['thumb'],
        );
    }

    /**
     * Hydrate genre collection from titleGenres->genres
     *
     * @param array<mixed> $genreArray
     * @return list<array{mainGenre: string|null, subGenre: list<string>}>
     */
    public static function hydrateGenres(array $genreArray): array
    {
        $mainGenres = [];
        foreach ($genreArray as $edge) {
            if (!is_object($edge)) {
                continue;
            }
            $subGenres = [];
            if (
                isset($edge->subGenres) &&
                is_array($edge->subGenres)
            ) {
                foreach ($edge->subGenres as $subGenre) {
                    if (
                        is_object($subGenre)
                        && isset($subGenre->keyword->text->text)
                        && is_string($subGenre->keyword->text->text)
                        && $subGenre->keyword->text->text !== ''
                    ) {
                        $subGenres[] = $subGenre->keyword->text->text;
                    }
                }
            }
            $mainGenre = isset($edge->genre->text) && is_string($edge->genre->text)
                ? $edge->genre->text
                : null;
            $mainGenres[] = array(
                'mainGenre' => $mainGenre,
                'subGenre' => $subGenres,
            );
        }
        return $mainGenres;
    }

    /**
     * Hydrate principal credits array into category-grouped list
     *
     * @param array<mixed> $principalCredits
     * @return array<string, list<array{name: string|null, imdbid: string|null}>>
     */
    public static function hydratePrincipalCredits(array $principalCredits): array
    {
        $creditsPrincipal = [];
        foreach ($principalCredits as $value) {
            $category = 'Unknown';
            $credits = [];
            if (
                is_object($value)
                && isset($value->credits[0]->category->text)
                && is_string($value->credits[0]->category->text)
                && $value->credits[0]->category->text !== ''
            ) {
                $category = $value->credits[0]->category->text;
                if ($category === 'Actor' || $category === 'Actress') {
                    $category = 'Star';
                }
            }
            if (
                is_object($value)
                && isset($value->credits)
                && is_array($value->credits)
                && count($value->credits) > 0
            ) {
                foreach ($value->credits as $credit) {
                    $name = is_object($credit) && isset($credit->name->nameText->text) && is_string($credit->name->nameText->text)
                        ? $credit->name->nameText->text
                        : null;
                    $rawId = is_object($credit) && isset($credit->name->id) && is_string($credit->name->id)
                        ? $credit->name->id
                        : null;
                    $imdbid = is_string($rawId) ? self::cleanId($rawId, 'nm') : null;

                    $credits[] = array(
                        'name' => $name,
                        'imdbid' => $imdbid,
                    );
                }
            } elseif ($category === 'Unknown') {
                continue;
            }
            $creditsPrincipal[$category] = $credits;
        }
        return $creditsPrincipal;
    }

    /**
     * Hydrate a company credit edge into a standardized company credit record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @return array{name: string, id: string, country: string, attribute: list<string>|string, year: int}
     */
    public static function hydrateCompanyCreditEdge(stdClass $edge): array
    {
        $node = $edge->node ?? null;
        $companyAttribute = array();
        if (is_object($node) && isset($node->attributes) && is_array($node->attributes)) {
            foreach ($node->attributes as $attr) {
                if (is_object($attr) && isset($attr->text) && is_string($attr->text)) {
                    $companyAttribute[] = $attr->text;
                }
            }
        }

        $rawCompId = is_object($node) ? ($node->company->id ?? null) : null;
        $compId = is_string($rawCompId) ? self::cleanId($rawCompId, 'co') : '';

        $name = '';
        if (
            is_object($node)
            && isset($node->displayableProperty->value->plainText)
            && is_string($node->displayableProperty->value->plainText)
        ) {
            $name = $node->displayableProperty->value->plainText;
        }

        $country = '';
        if (
            is_object($node)
            && isset($node->countries[0]->text)
            && is_string($node->countries[0]->text)
        ) {
            $country = $node->countries[0]->text;
        }

        $year = 0;
        if (is_object($node) && isset($node->yearsInvolved->year) && is_int($node->yearsInvolved->year)) {
            $year = $node->yearsInvolved->year;
        }

        return array(
            'name' => $name,
            'id' => $compId,
            'country' => $country,
            'attribute' => $companyAttribute,
            'year' => $year,
        );
    }
}
