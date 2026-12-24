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
 * @phpstan-import-type AkaDef from Title
 * @phpstan-import-type BudgetDef from Title
 * @phpstan-import-type CastMemberDef from Title
 * @phpstan-import-type CompCredits from Title
 * @phpstan-import-type ConnectionDef from Title
 * @phpstan-import-type CreditsArrayDef from Title
 * @phpstan-import-type EpisodeDef from Title
 * @phpstan-import-type FeaturedReviewDef from Title
 * @phpstan-import-type GenreDef from Title
 * @phpstan-import-type GoofDef from Title
 * @phpstan-import-type GrossDef from Title
 * @phpstan-import-type KeywordDef from Title
 * @phpstan-import-type LocationDef from Title
 * @phpstan-import-type MainAwardDef from Title
 * @phpstan-import-type MetacriticDef from Title
 * @phpstan-import-type MpaaDef from Title
 * @phpstan-import-type ParentsGuideDef from Title
 * @phpstan-import-type PrincipalCreditsDef from Title
 * @phpstan-import-type RecommendationDef from Title
 * @phpstan-import-type ReleaseDateDef from Title
 * @phpstan-import-type RuntimeDef from Title
 * @phpstan-import-type SoundtrackDef from Title
 * @phpstan-import-type TechSpecDef from Title
 * @phpstan-import-type TitleAwardDef from Title
 * @phpstan-import-type TitleAwardItemDef from Title
 * @phpstan-import-type TitleCombinedMainDef from \Imdb\TitleCombined
 * @phpstan-import-type TitleExtSitesDef from Title
 * @phpstan-import-type TitleNewsDef from Title
 * @phpstan-import-type TitleRankDef from Title
 * @phpstan-import-type TitleVideoDef from Title
 * @phpstan-import-type TrailerDef from Title
 * @phpstan-import-type TriviaArrayDef from Title
 * @phpstan-import-type WatchOptionDef from Title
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
        $airDate = '';
        if (isset($date['day']) && $date['day'] !== 0) {
            $airDate .= (string) $date['day'];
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
            $airDate .= (string) $date['year'];
        }
        return $airDate !== '' ? $airDate : null;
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
     * @phpstan-return EpisodeDef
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
     * @phpstan-return CastMemberDef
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

    /**
     * Hydrate an advancedTitleSearch edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image helper
     * @param int $thumbWidth Configured thumbnail width
     * @param int $thumbHeight Configured thumbnail height
     * @return array{imdbid: ?string, originalTitle: ?string, title: ?string, year: string, movietype: ?string, runtime: ?int, rating: ?float, voteCount: ?int, metacritic: ?int, plot: ?string, imgUrl: ?string}
     */
    public static function hydrateAdvancedSearchEdge(
        object $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $yearRange = '';
        if (isset($edge->node->title->releaseYear->year)) {
            $yearRange .= (string) $edge->node->title->releaseYear->year;
            if (isset($edge->node->title->releaseYear->endYear)) {
                $yearRange .= '-' . $edge->node->title->releaseYear->endYear;
            }
        }

        $imgUrl = null;
        if (
            isset($edge->node->title->primaryImage->url)
            && is_string($edge->node->title->primaryImage->url)
            && $edge->node->title->primaryImage->url !== ''
            && isset($edge->node->title->primaryImage->width, $edge->node->title->primaryImage->height)
        ) {
            $fullImageWidth = (int) $edge->node->title->primaryImage->width;
            $fullImageHeight = (int) $edge->node->title->primaryImage->height;
            $img = str_replace('.jpg', '', $edge->node->title->primaryImage->url);
            $parameter = $imageFunctions->resultParameter(
                $fullImageWidth,
                $fullImageHeight,
                $thumbWidth,
                $thumbHeight
            );
            $imgUrl = $img . $parameter;
        }

        $imdbid = isset($edge->node->title->id) && is_string($edge->node->title->id)
            ? self::cleanId($edge->node->title->id, 'tt')
            : null;

        $originalTitle = isset($edge->node->title->originalTitleText->text)
            && is_string($edge->node->title->originalTitleText->text)
            ? $edge->node->title->originalTitleText->text
            : null;

        $title = isset($edge->node->title->titleText->text)
            && is_string($edge->node->title->titleText->text)
            ? $edge->node->title->titleText->text
            : null;

        $movietype = isset($edge->node->title->titleType->text)
            && is_string($edge->node->title->titleType->text)
            ? $edge->node->title->titleType->text
            : null;

        $runtime = isset($edge->node->title->runtime->seconds)
            ? (int) $edge->node->title->runtime->seconds
            : null;

        $rating = isset($edge->node->title->ratingsSummary->aggregateRating)
            ? (float) $edge->node->title->ratingsSummary->aggregateRating
            : null;

        $voteCount = isset($edge->node->title->ratingsSummary->voteCount)
            ? (int) $edge->node->title->ratingsSummary->voteCount
            : null;

        $metacritic = isset($edge->node->title->metacritic->metascore->score)
            ? (int) $edge->node->title->metacritic->metascore->score
            : null;

        $plot = isset($edge->node->title->plot->plotText->plainText)
            && is_string($edge->node->title->plot->plotText->plainText)
            ? $edge->node->title->plot->plotText->plainText
            : null;

        return [
            'imdbid' => $imdbid,
            'originalTitle' => $originalTitle,
            'title' => $title,
            'year' => $yearRange,
            'movietype' => $movietype,
            'runtime' => $runtime,
            'rating' => $rating,
            'voteCount' => $voteCount,
            'metacritic' => $metacritic,
            'plot' => $plot,
            'imgUrl' => $imgUrl,
        ];
    }

    /**
     * Hydrate a mainSearch edge for TitleSearchExecutor.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{imdbid: string, title: string|null, originalTitle: string|null, year: string|null, movietype: string|null}
     */
    public static function hydrateTitleSearchEdge(object $edge): array
    {
        $yearRange = null;
        if (isset($edge->node->entity->releaseYear->year)) {
            $yearRange = (string) $edge->node->entity->releaseYear->year;
            if (isset($edge->node->entity->releaseYear->endYear)) {
                $yearRange .= '-' . $edge->node->entity->releaseYear->endYear;
            }
        }
        $rawId = $edge->node->entity->id ?? null;
        $id = is_string($rawId) ? self::cleanId($rawId, 'tt') : '';
        $title = isset($edge->node->entity->titleText->text) && is_string($edge->node->entity->titleText->text)
            ? $edge->node->entity->titleText->text
            : null;
        $origTitle = isset($edge->node->entity->originalTitleText->text)
            && is_string($edge->node->entity->originalTitleText->text)
            ? $edge->node->entity->originalTitleText->text
            : null;
        $movieType = isset($edge->node->entity->titleType->text) && is_string($edge->node->entity->titleType->text)
            ? $edge->node->entity->titleType->text
            : null;

        return [
            'imdbid' => $id,
            'title' => $title,
            'originalTitle' => $origTitle,
            'year' => $yearRange,
            'movietype' => $movieType,
        ];
    }

    /**
     * Hydrate production budget from a GraphQL Title object.
     *
     * @param object $titleNode GraphQL title node
     * @phpstan-return BudgetDef
     */
    public static function hydrateBudget(object $titleNode): array
    {
        if (isset($titleNode->productionBudget->budget->amount) && $titleNode->productionBudget->budget->amount !== 0) {
            return [
                'amount' => $titleNode->productionBudget->budget->amount,
                'currency' => $titleNode->productionBudget->budget->currency ?? null,
            ];
        }
        return [];
    }

    /**
     * Hydrate rankedLifetimeGrosses edges.
     *
     * @param array<mixed> $edges Raw GraphQL edges
     * @phpstan-return GrossDef
     */
    public static function hydrateGrossEdges(array $edges): array
    {
        $grosses = [];
        foreach ($edges as $edge) {
            if (is_object($edge) && isset($edge->node->boxOfficeAreaType->text) && $edge->node->boxOfficeAreaType->text !== '') {
                $grosses[] = [
                    'areatype' => $edge->node->boxOfficeAreaType->text,
                    'amount' => $edge->node->total->amount ?? null,
                    'currency' => $edge->node->total->currency ?? null,
                ];
            }
        }
        return $grosses;
    }

    /**
     * Build poster URL (thumbnail or 1000px full) for TitleCombinedOverview.
     *
     * @param object $primaryImage GraphQL primaryImage object
     * @param bool $thumb Whether to return thumbnail URL
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Configured thumbnail width
     * @param int $thumbHeight Configured thumbnail height
     * @return string|null
     */
    public static function buildCombinedPosterUrl(
        object $primaryImage,
        bool $thumb,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): ?string {
        if (isset($primaryImage->url) && is_string($primaryImage->url)) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            if ($thumb === true && isset($primaryImage->width, $primaryImage->height) && is_int($primaryImage->width) && is_int($primaryImage->height)) {
                $parameter = $imageFunctions->resultParameter(
                    $primaryImage->width,
                    $primaryImage->height,
                    $thumbWidth,
                    $thumbHeight
                );
                return $img . $parameter;
            }
            return $img . 'QL100_SX1000_.jpg';
        }
        return null;
    }

    /**
     * Hydrate TitleCombined overview data from a GraphQL Title node.
     *
     * @param object $titleNode GraphQL title node
     * @param string $imdbID 7-digit IMDb title ID
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Configured thumbnail width
     * @param int $thumbHeight Configured thumbnail height
     * @return array{title: string|null, originalTitle: string|null, imdbid: string, reDirectId: string|false, movieType: string|null, year: int|string|null, endYear: int|string|null, imgThumb: string|null, imgFull: string|null, runtime: int|float, rating: float|int, genre: list<array{mainGenre: string|null, subGenre: list<string>}>|null, plotoutline: string|null, credits: array<string, list<array{name: string|null, imdbid: string|null}>>|null}
     */
    public static function hydrateCombinedMain(
        object $titleNode,
        string $imdbID,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $canonicalId = is_object($titleNode->meta ?? null)
            && isset($titleNode->meta->canonicalId)
            && is_string($titleNode->meta->canonicalId)
            ? $titleNode->meta->canonicalId
            : null;
        $reDirectId = false;
        if ($canonicalId !== null) {
            $cleanCanonical = str_replace('tt', '', $canonicalId);
            if ($cleanCanonical !== $imdbID) {
                $reDirectId = $cleanCanonical;
            }
        }

        $titleText = isset($titleNode->titleText->text) && is_string($titleNode->titleText->text)
            ? trim(str_replace('"', ':', trim($titleNode->titleText->text, '"')))
            : null;
        $originalTitleText = isset($titleNode->originalTitleText->text)
            && is_string($titleNode->originalTitleText->text)
            ? trim(str_replace('"', ':', trim($titleNode->originalTitleText->text, '"')))
            : null;

        $primaryImage = is_object($titleNode->primaryImage ?? null) ? $titleNode->primaryImage : null;
        $imgThumb = $primaryImage !== null ? self::buildCombinedPosterUrl($primaryImage, true, $imageFunctions, $thumbWidth, $thumbHeight) : null;
        $imgFull = $primaryImage !== null ? self::buildCombinedPosterUrl($primaryImage, false, $imageFunctions, $thumbWidth, $thumbHeight) : null;

        $genres = isset($titleNode->titleGenres->genres) && is_array($titleNode->titleGenres->genres)
            ? self::hydrateGenres($titleNode->titleGenres->genres)
            : null;

        $credits = isset($titleNode->principalCredits) && is_array($titleNode->principalCredits)
            ? self::hydratePrincipalCredits($titleNode->principalCredits)
            : null;

        return [
            'title' => $titleText,
            'originalTitle' => $originalTitleText,
            'imdbid' => $imdbID,
            'reDirectId' => $reDirectId,
            'movieType' => isset($titleNode->titleType->text) && is_string($titleNode->titleType->text)
                ? $titleNode->titleType->text : null,
            'year' => isset($titleNode->releaseYear->year)
                && (is_int($titleNode->releaseYear->year) || is_string($titleNode->releaseYear->year))
                ? $titleNode->releaseYear->year : null,
            'endYear' => isset($titleNode->releaseYear->endYear)
                && (is_int($titleNode->releaseYear->endYear) || is_string($titleNode->releaseYear->endYear))
                ? $titleNode->releaseYear->endYear : null,
            'imgThumb' => $imgThumb,
            'imgFull' => $imgFull,
            'runtime' => isset($titleNode->runtime->seconds)
                && (is_int($titleNode->runtime->seconds) || is_float($titleNode->runtime->seconds))
                ? (float) $titleNode->runtime->seconds / 60.0 : 0,
            'rating' => isset($titleNode->ratingsSummary->aggregateRating)
                && (is_float($titleNode->ratingsSummary->aggregateRating)
                    || is_int($titleNode->ratingsSummary->aggregateRating))
                ? $titleNode->ratingsSummary->aggregateRating : 0,
            'genre' => $genres,
            'plotoutline' => isset($titleNode->plot->plotText->plainText)
                && is_string($titleNode->plot->plotText->plainText)
                ? $titleNode->plot->plotText->plainText : null,
            'credits' => $credits,
        ];
    }

    /**
     * Hydrate principalCredits for TitleCredits::principalCredits() (non-null empty string imdbid).
     *
     * @param array<mixed> $principalCredits Raw GraphQL principalCredits array
     * @phpstan-return PrincipalCreditsDef
     */
    public static function hydratePrincipalCreditsList(array $principalCredits): array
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
                    $rawPrincipalId = is_object($credit) ? ($credit->name->id ?? null) : null;
                    $rawPrincipalName = is_object($credit) ? ($credit->name->nameText->text ?? null) : null;
                    $credits[] = [
                        'name' => is_string($rawPrincipalName) ? $rawPrincipalName : null,
                        'imdbid' => is_string($rawPrincipalId) ? self::cleanId($rawPrincipalId, 'nm') : '',
                    ];
                }
            } elseif ($category === 'Unknown') {
                continue;
            }
            $creditsPrincipal[$category] = $credits;
        }
        return $creditsPrincipal;
    }

    /**
     * Hydrate a FAQ edge.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @return array{question: string|null, answer: string|null, isSpoiler: bool|null}
     */
    public static function hydrateFaqEdge(stdClass $edge): array
    {
        return [
            'question' => $edge->node->question->plainText,
            'answer' => $edge->node->answer->plainText,
            'isSpoiler' => $edge->node->isSpoiler,
        ];
    }

    /**
     * Hydrate a recommendation (moreLikeThisTitles) edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Configured recommendation thumbnail width
     * @param int $thumbHeight Configured recommendation thumbnail height
     * @return array{title: string|null, imdbid: string|null, rating: int|null, img: string|null, year: int|null}
     */
    public static function hydrateRecommendationEdge(
        object $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $thumb = null;
        if (isset($edge->node->primaryImage->url, $edge->node->primaryImage->width, $edge->node->primaryImage->height) && is_string($edge->node->primaryImage->url) && $edge->node->primaryImage->url !== '') {
            $img = str_replace('.jpg', '', $edge->node->primaryImage->url);
            $parameter = $imageFunctions->resultParameter(
                $edge->node->primaryImage->width,
                $edge->node->primaryImage->height,
                $thumbWidth,
                $thumbHeight
            );
            $thumb = $img . $parameter;
        }
        $rawRecId = $edge->node->id ?? null;
        return [
            'title' => $edge->node->titleText->text ?? null,
            'imdbid' => is_string($rawRecId) ? self::cleanId($rawRecId, 'tt') : null,
            'rating' => $edge->node->ratingsSummary->aggregateRating ?? null,
            'img' => $thumb,
            'year' => $edge->node->releaseYear->year ?? null,
        ];
    }

    /**
     * Hydrate parentsGuide categories array.
     *
     * @param array<mixed> $categories Raw GraphQL parentsGuide categories
     * @phpstan-return ParentsGuideDef
     */
    public static function hydrateParentsGuideCategories(array $categories): array
    {
        $parentsGuide = [];
        foreach ($categories as $category) {
            if (!is_object($category)) {
                continue;
            }
            $guideItems = [];
            if (
                isset($category->guideItems->edges)
                && is_array($category->guideItems->edges)
                && count($category->guideItems->edges) > 0
            ) {
                foreach ($category->guideItems->edges as $edge) {
                    $guideItems[] = [
                        'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler)
                            ? $edge->node->isSpoiler
                            : false,
                        'guideText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText)
                            ? $edge->node->text->plainText
                            : null,
                    ];
                }
            }
            $categoryId = isset($category->category->id) && is_string($category->category->id)
                ? strtolower($category->category->id)
                : '';
            $parentsGuide[$categoryId] = [
                'severity' => isset($category->severity->text) && is_string($category->severity->text)
                    ? $category->severity->text
                    : null,
                'severityVotedFor' => isset($category->severity->votedFor) && is_int($category->severity->votedFor)
                    ? $category->severity->votedFor
                    : null,
                'totalSeverityVotes' => isset($category->totalSeverityVotes) && is_int($category->totalSeverityVotes)
                    ? $category->totalSeverityVotes
                    : null,
                'guideItems' => $guideItems,
            ];
        }
        return $parentsGuide;
    }

    /**
     * Hydrate a featuredReview edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{authorNickName: string|null, authorRating: int|null, summaryText: string|null, reviewText: string|null, submissionDate: string|null}
     */
    public static function hydrateFeaturedReviewEdge(object $edge): array
    {
        return [
            'authorNickName' => $edge->node->author->nickName ?? null,
            'authorRating' => $edge->node->authorRating ?? null,
            'summaryText' => $edge->node->summary->originalText ?? null,
            'reviewText' => $edge->node->text->originalText->plainText ?? null,
            'submissionDate' => $edge->node->submissionDate ?? null,
        ];
    }

    /**
     * Hydrate watchOptionsByCategory->categorizedWatchOptionsList.
     *
     * @param array<mixed> $list Raw GraphQL categorizedWatchOptionsList
     * @phpstan-return WatchOptionDef
     */
    public static function hydrateWatchOptionsList(array $list): array
    {
        $watchOptionsByCategory = [];
        foreach ($list as $item) {
            if (!is_object($item)) {
                continue;
            }
            $watchOptions = [];
            $rawCategoryName = isset($item->categoryName->value) && is_string($item->categoryName->value)
                ? $item->categoryName->value
                : '';
            $categoryName = strtolower(str_replace('/', '-', $rawCategoryName));
            if (
                isset($item->watchOptions)
                && is_array($item->watchOptions)
                && count($item->watchOptions) > 0
            ) {
                foreach ($item->watchOptions as $option) {
                    $logoUrl = null;
                    if (
                        isset($option->provider->logos->icon->url)
                        && is_string($option->provider->logos->icon->url)
                        && $option->provider->logos->icon->url !== ''
                    ) {
                        $img = str_replace('.png', '', $option->provider->logos->icon->url);
                        $logoUrl = $img . 'QL100_UX250_.png';
                    }
                    $watchOptions[] = [
                        'providerId' => isset($option->provider->id) && is_string($option->provider->id)
                            ? $option->provider->id
                            : null,
                        'providerName' => isset($option->provider->name->value) && is_string($option->provider->name->value)
                            ? $option->provider->name->value
                            : null,
                        'logoUrl' => $logoUrl,
                    ];
                }
            }
            $watchOptionsByCategory[$categoryName] = $watchOptions;
        }
        return $watchOptionsByCategory;
    }

    /**
     * Hydrate a Title news edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null}
     */
    public static function hydrateNewsEdge(object $edge, Image $imageFunctions): array
    {
        $thumbUrl = null;
        if (isset($edge->node->image->url, $edge->node->image->width, $edge->node->image->height) && is_string($edge->node->image->url) && $edge->node->image->url !== '') {
            $img = str_replace('.jpg', '', $edge->node->image->url);
            $parameter = $imageFunctions->resultParameter($edge->node->image->width, $edge->node->image->height, 500, 281);
            $thumbUrl = $img . $parameter;
        }
        $rawNewsId = $edge->node->id ?? null;
        return [
            'id' => is_string($rawNewsId) ? str_replace('ni', '', $rawNewsId) : '',
            'title' => isset($edge->node->articleTitle->plainText) && is_string($edge->node->articleTitle->plainText)
                ? $edge->node->articleTitle->plainText
                : null,
            'author' => isset($edge->node->byline) && is_string($edge->node->byline)
                ? $edge->node->byline
                : null,
            'date' => isset($edge->node->date) && is_string($edge->node->date)
                ? $edge->node->date
                : null,
            'extUrl' => isset($edge->node->externalUrl) && is_string($edge->node->externalUrl)
                ? $edge->node->externalUrl
                : null,
            'extHomepageUrl' => isset($edge->node->source->homepage->url) && is_string($edge->node->source->homepage->url)
                ? $edge->node->source->homepage->url
                : null,
            'extHomepageLabel' => isset($edge->node->source->homepage->label) && is_string($edge->node->source->homepage->label)
                ? $edge->node->source->homepage->label
                : null,
            'textHtml' => isset($edge->node->text->plaidHtml) && is_string($edge->node->text->plaidHtml)
                ? $edge->node->text->plaidHtml
                : null,
            'textText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText)
                ? $edge->node->text->plainText
                : null,
            'thumbnailUrl' => $thumbUrl,
        ];
    }

    /**
     * Hydrate main award summary from prestigiousAwardSummary object.
     *
     * @param mixed $summary Raw GraphQL prestigiousAwardSummary
     * @phpstan-return MainAwardDef
     */
    public static function hydrateMainAward(mixed $summary): array
    {
        if ($summary instanceof stdClass) {
            return [
                'award' => $summary->award->text,
                'nominations' => $summary->nominations,
                'wins' => $summary->wins,
            ];
        }
        return [
            'award' => null,
            'nominations' => null,
            'wins' => null,
        ];
    }

    /**
     * Hydrate Title award edges into event-grouped awards and total counts.
     *
     * @param array<int, stdClass> $edges Raw GraphQL award edges
     * @param Image $imageFunctions Image URL helper
     * @phpstan-return TitleAwardDef
     */
    public static function hydrateAwardEdges(array $edges, Image $imageFunctions): array
    {
        $winnerCount = 0;
        $nomineeCount = 0;
        /** @phpstan-var array<string, list<TitleAwardItemDef>> $awardsByEvent */
        $awardsByEvent = [];
        foreach ($edges as $edge) {
            $eventName = isset($edge->node->award->event->text) && is_string($edge->node->award->event->text)
                ? $edge->node->award->event->text
                : '';
            $awardIsWinner = $edge->node->isWinner;
            $conclusion = $awardIsWinner === true ? 'Winner' : 'Nominee';
            $awardIsWinner === true ? $winnerCount++ : $nomineeCount++;
            $names = [];
            if (
                isset($edge->node->awardedEntities->secondaryAwardNames)
                && is_array($edge->node->awardedEntities->secondaryAwardNames)
                && count($edge->node->awardedEntities->secondaryAwardNames) > 0
            ) {
                foreach ($edge->node->awardedEntities->secondaryAwardNames as $creditor) {
                    $images = self::buildImageUrls($creditor->name->primaryImage ?? null, $imageFunctions, 140, 207);
                    $rawCreditId = $creditor->name->id ?? null;
                    $names[] = [
                        'creditId' => is_string($rawCreditId) ? self::cleanId($rawCreditId, 'nm') : null,
                        'creditName' => $creditor->name->nameText->text ?? null,
                        'creditNote' => isset($creditor->note->plainText)
                            ? trim($creditor->note->plainText, ' ()')
                            : null,
                        'nameFullImageUrl' => $images['full'],
                        'nameThumbImageUrl' => $images['thumb'],
                    ];
                }
            }

            $awardsByEvent[$eventName][] = [
                'awardYear' => $edge->node->award->eventEdition->year ?? null,
                'awardWinner' => $awardIsWinner,
                'awardCategory' => $edge->node->award->category->text ?? null,
                'awardName' => $edge->node->award->text ?? null,
                'awardNotes' => $edge->node->award->notes->plainText ?? null,
                'awardPersons' => $names,
                'awardOutcome' => $conclusion,
            ];
        }
        $awards = $awardsByEvent;
        if ($winnerCount > 0 || $nomineeCount > 0) {
            $awards['total'] = [
                'win' => $winnerCount,
                'nom' => $nomineeCount,
            ];
        }
        return $awards;
    }

    /**
     * Hydrate a Title mainphoto image edge into a resized or full image URL, or null if invalid.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbHeight Configured thumbnail height
     * @param bool $thumb True for thumbnail, false for full size (1000px)
     * @return string|null
     */
    public static function hydrateMainPhotoEdge(
        object $edge,
        Image $imageFunctions,
        int $thumbHeight,
        bool $thumb
    ): ?string {
        $rawUrl = $edge->node->url ?? null;
        if (!is_string($rawUrl) || $rawUrl === '') {
            return null;
        }
        $imgUrl = str_replace('.jpg', '', $rawUrl);
        if ($thumb === true && isset($edge->node->width, $edge->node->height)) {
            $newImageWidth = $imageFunctions->thumbUrlNewWidth($edge->node->width, $edge->node->height, $thumbHeight);
            return $imgUrl . 'QL75_UX' . (string) $newImageWidth . '_.jpg';
        }
        return $imgUrl . 'QL100_UX1000_.jpg';
    }

    /**
     * Hydrate a Title trailer edge into a standardized trailer record.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param string|null $embedUrl Validated embed URL
     * @param bool $customThumb Whether to build custom legacy IMDb overlay thumbnail
     * @param Image $imageFunctions Image URL helper
     * @return array{name: string, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, videoUrl: string|null, videoImageUrl: string|null}
     */
    public static function hydrateTrailerEdge(
        stdClass $edge,
        ?string $embedUrl,
        bool $customThumb,
        Image $imageFunctions
    ): array {
        $titleName = $edge->node->primaryTitle->titleText->text ?? null;
        $runtime = $edge->node->runtime->value ?? null;
        $thumbnailUrl = isset($edge->node->thumbnail->url) && is_string($edge->node->thumbnail->url)
            ? $edge->node->thumbnail->url
            : null;
        $thumbUrl = '';
        if ($thumbnailUrl !== null && $thumbnailUrl !== '') {
            if ($customThumb !== false) {
                $timeString = '';
                if ($runtime !== null && $runtime !== 0) {
                    $timeString .= sprintf('%02d', ($runtime / 60)) . '%253A' . sprintf('%02d', $runtime % 60);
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
                $img = str_replace('.jpg', '', $thumbnailUrl);
                $parameter = $imageFunctions->resultParameter(
                    $edge->node->thumbnail->width,
                    $edge->node->thumbnail->height,
                    500,
                    281
                );
                $thumbUrl = $img . $parameter;
            }
        }

        return [
            'name' => $edge->node->name->value,
            'runtime' => $runtime,
            'description' => $edge->node->description->value,
            'titleName' => $titleName,
            'titleYear' => (int) $edge->node->primaryTitle->releaseYear->year,
            'videoUrl' => $embedUrl,
            'videoImageUrl' => $thumbUrl,
        ];
    }

    /**
     * Hydrate a Title videoStrip edge along with its contentType key.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{contentType: string, item: array{id: string|null, name: string, runtime: string, description: string, titleName: string, titleYear: int, playbackUrl: string|null, imageUrl: string|null}}
     */
    public static function hydrateVideoEdge(stdClass $edge, Image $imageFunctions): array
    {
        $thumbUrl = null;
        $rawVideoId = $edge->node->id ?? null;
        $videoId = is_string($rawVideoId) ? str_replace('vi', '', $rawVideoId) : null;
        if (isset($edge->node->thumbnail->url, $edge->node->thumbnail->width, $edge->node->thumbnail->height) && is_string($edge->node->thumbnail->url) && $edge->node->thumbnail->url !== '') {
            $img = str_replace('.jpg', '', $edge->node->thumbnail->url);
            $parameter = $imageFunctions->resultParameter($edge->node->thumbnail->width, $edge->node->thumbnail->height, 500, 281);
            $thumbUrl = $img . $parameter;
        }
        return [
            'contentType' => $edge->node->contentType->displayName->value,
            'item' => [
                'id' => $videoId,
                'name' => $edge->node->name->value,
                'runtime' => $edge->node->runtime->value,
                'description' => $edge->node->description->value,
                'titleName' => $edge->node->primaryTitle->titleText->text,
                'titleYear' => (int) $edge->node->primaryTitle?->releaseYear?->year,
                'playbackUrl' => $videoId !== null && $videoId !== ''
                    ? 'https://www.imdb.com/video/vi' . $videoId . '/'
                    : null,
                'imageUrl' => $thumbUrl,
            ],
        ];
    }

    /**
     * Hydrate a Title runtime edge.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @return array{time: int|float|null, annotations: list<string>, country: string|null}
     */
    public static function hydrateRuntimeEdge(stdClass $edge): array
    {
        return [
            'time' => isset($edge->node->seconds) ? $edge->node->seconds / 60 : null,
            'annotations' => self::extractTextAttributes($edge->node->attributes ?? null),
            'country' => $edge->node->country?->text,
        ];
    }

    /**
     * Hydrate Metacritic data from a GraphQL metacritic object.
     *
     * @param stdClass $metacritic GraphQL metacritic object
     * @return array{url: string|null, score: int, reviewCount: int, reviews: array<int, array{reviewer: string|null, score: int, quote: string|null, siteName: string|null, siteUrl: string|null}>}
     */
    public static function hydrateMetacritic(stdClass $metacritic): array
    {
        $reviews = [];
        if (
            isset($metacritic->reviews->edges)
            && is_array($metacritic->reviews->edges)
            && count($metacritic->reviews->edges) > 0
        ) {
            foreach ($metacritic->reviews->edges as $edge) {
                $reviews[] = [
                    'reviewer' => $edge->node->reviewer,
                    'score' => $edge->node->score ?? 0,
                    'quote' => $edge->node->quote->value,
                    'siteName' => $edge->node->site,
                    'siteUrl' => $edge->node->url,
                ];
            }
        }
        return [
            'url' => $metacritic->url,
            'score' => $metacritic->metascore->score ?? 0,
            'reviewCount' => $metacritic->metascore->reviewCount ?? 0,
            'reviews' => $reviews,
        ];
    }

    /**
     * Hydrate popularity rank from a GraphQL Title node.
     *
     * @param mixed $titleNode GraphQL title node
     * @phpstan-return TitleRankDef
     */
    public static function hydrateRank(mixed $titleNode): array
    {
        if (
            is_object($titleNode)
            && isset($titleNode->meterRanking->currentRank)
            && is_int($titleNode->meterRanking->currentRank)
            && $titleNode->meterRanking->currentRank !== 0
        ) {
            return [
                'currentRank' => $titleNode->meterRanking->currentRank,
                'changeDirection' => isset($titleNode->meterRanking->rankChange->changeDirection) && is_string($titleNode->meterRanking->rankChange->changeDirection)
                    ? $titleNode->meterRanking->rankChange->changeDirection
                    : null,
                'difference' => isset($titleNode->meterRanking->rankChange->difference) && is_int($titleNode->meterRanking->rankChange->difference)
                    ? $titleNode->meterRanking->rankChange->difference
                    : null,
            ];
        }
        return [];
    }

    /**
     * Hydrate genre collection for TitleTechnical::genre() (with ucwords subgenres).
     *
     * @param array<mixed> $genreArray Raw GraphQL genres array
     * @phpstan-return GenreDef
     */
    public static function hydrateGenresTitleCase(array $genreArray): array
    {
        $genres = [];
        foreach ($genreArray as $edge) {
            if (!is_object($edge)) {
                continue;
            }
            $subGenres = [];
            if (
                isset($edge->subGenres)
                && is_array($edge->subGenres)
                && count($edge->subGenres) > 0
            ) {
                foreach ($edge->subGenres as $subGenre) {
                    if (isset($subGenre->keyword->text->text) && $subGenre->keyword->text->text !== '') {
                        $subGenres[] = ucwords($subGenre->keyword->text->text);
                    }
                }
            }
            $genres[] = [
                'mainGenre' => $edge->genre->text ?? null,
                'subGenre' => $subGenres,
            ];
        }
        return $genres;
    }

    /**
     * Hydrate a releaseDate edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{country: string|null, day: int|null, month: int|null, year: int|null, attributes: list<string>}
     */
    public static function hydrateReleaseDateEdge(object $edge): array
    {
        return [
            'country' => isset($edge->node->country->text) && is_string($edge->node->country->text)
                ? $edge->node->country->text
                : null,
            'day' => isset($edge->node->day) && is_int($edge->node->day)
                ? $edge->node->day
                : null,
            'month' => isset($edge->node->month) && is_int($edge->node->month)
                ? $edge->node->month
                : null,
            'year' => isset($edge->node->year) && is_int($edge->node->year)
                ? $edge->node->year
                : null,
            'attributes' => self::extractTextAttributes($edge->node->attributes ?? null),
        ];
    }

    /**
     * Hydrate an aka edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{title: string|null, country: string, countryId: string|null, language: string|null, languageId: string|null, comment: list<string>}
     */
    public static function hydrateAkaEdge(object $edge): array
    {
        return [
            'title' => isset($edge->node->text) && is_string($edge->node->text)
                ? $edge->node->text
                : null,
            'country' => isset($edge->node->country->text) && is_string($edge->node->country->text)
                ? ucwords($edge->node->country->text)
                : 'Unknown',
            'countryId' => isset($edge->node->country->id) && is_string($edge->node->country->id)
                ? $edge->node->country->id
                : null,
            'language' => isset($edge->node->language->text) && is_string($edge->node->language->text)
                ? ucwords($edge->node->language->text)
                : null,
            'languageId' => isset($edge->node->language->id) && is_string($edge->node->language->id)
                ? $edge->node->language->id
                : null,
            'comment' => self::extractTextAttributes($edge->node->attributes ?? null),
        ];
    }

    /**
     * Hydrate an MPAA certificate edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{country: string|null, rating: string|null, comment: list<string>}
     */
    public static function hydrateMpaaEdge(object $edge): array
    {
        return [
            'country' => $edge->node->country->text ?? null,
            'rating' => $edge->node->rating ?? null,
            'comment' => self::extractTextAttributes($edge->node->attributes ?? null),
        ];
    }

    /**
     * Hydrate a connection edge along with its camelCase category key.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @return array{categoryId: string, item: array{titleId: string|null, titleName: string|null, titleType: string|null, year: string|null, endYear: string|null, seriesName: string|null, description: string|null}}
     */
    public static function hydrateConnectionEdge(stdClass $edge): array
    {
        $catId = isset($edge->node->category->id) && $edge->node->category->id !== ''
            ? $edge->node->category->id
            : 'unknown';
        $catIdSplit = explode('_', $catId);
        $categoryId = '';
        foreach ($catIdSplit as $catIdItem) {
            $categoryId .= ucwords($catIdItem);
        }
        $categoryId = lcfirst($categoryId);
        $rawConnId = $edge->node->associatedTitle->id ?? null;

        return [
            'categoryId' => $categoryId,
            'item' => [
                'titleId' => is_string($rawConnId) ? self::cleanId($rawConnId, 'tt') : null,
                'titleName' => $edge->node->associatedTitle->titleText?->text,
                'titleType' => $edge->node->associatedTitle->titleType?->text,
                'year' => $edge->node->associatedTitle->releaseYear?->year,
                'endYear' => $edge->node->associatedTitle->releaseYear?->endYear,
                'seriesName' => $edge->node->associatedTitle?->series?->series?->titleText?->text,
                'description' => $edge->node->description?->plainText,
            ],
        ];
    }

    /**
     * Hydrate an externalLinks edge along with its category ID.
     *
     * @param stdClass $edge Raw GraphQL edge
     * @return array{categoryId: string, item: array{label: string, url: string, language: list<string>}}
     */
    public static function hydrateExtSiteEdge(stdClass $edge): array
    {
        $language = [];
        if (
            isset($edge->node->externalLinkLanguages)
            && is_array($edge->node->externalLinkLanguages)
            && count($edge->node->externalLinkLanguages) > 0
        ) {
            foreach ($edge->node->externalLinkLanguages as $lang) {
                if (isset($lang->text) && $lang->text !== '') {
                    $language[] = $lang->text;
                }
            }
        }
        return [
            'categoryId' => $edge->node->externalLinkCategory->id,
            'item' => [
                'label' => $edge->node->label,
                'url' => $edge->node->url,
                'language' => $language,
            ],
        ];
    }

    /**
     * Hydrate a keyword edge along with its category key, or null if keyword text is empty.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{category: string, item: array{id: string|null, text: string}}|null
     */
    public static function hydrateKeywordEdge(object $edge): ?array
    {
        if (!isset($edge->node->keyword->text->text) || $edge->node->keyword->text->text === '') {
            return null;
        }
        $category = $edge->node->itemCategory->itemCategoryId ?? 'Unknown';
        return [
            'category' => $category,
            'item' => [
                'id' => $edge->node->keyword->id ?? null,
                'text' => $edge->node->keyword->text->text,
            ],
        ];
    }

    /**
     * Hydrate a filmingLocation edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{real: string|null, movie: list<string>}
     */
    public static function hydrateLocationEdge(object $edge): array
    {
        $movie = [];
        if (
            isset($edge->node->displayableProperty->qualifiersInMarkdownList)
            && is_array($edge->node->displayableProperty->qualifiersInMarkdownList)
            && count($edge->node->displayableProperty->qualifiersInMarkdownList) > 0
        ) {
            foreach ($edge->node->displayableProperty->qualifiersInMarkdownList as $attribute) {
                if (isset($attribute->plainText) && is_string($attribute->plainText) && $attribute->plainText !== '') {
                    $movie[] = $attribute->plainText;
                }
            }
        }
        return [
            'real' => isset($edge->node->displayableProperty->value->plainText) && is_string($edge->node->displayableProperty->value->plainText)
                ? $edge->node->displayableProperty->value->plainText
                : null,
            'movie' => $movie,
        ];
    }

    /**
     * Hydrate a techSpec edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param string $property Field name on edge->node
     * @return array{text: string|null, attributes: list<string>}
     */
    public static function hydrateTechSpecEdge(object $edge, string $property): array
    {
        $attributes = self::extractTextAttributes($edge->node->attributes ?? null);
        $nodeVars = is_object($edge->node ?? null) ? get_object_vars($edge->node) : [];
        $propObj = $nodeVars[$property] ?? null;
        $text = is_object($propObj) && isset($propObj->text) && is_string($propObj->text) ? $propObj->text : null;
        return ['text' => $text, 'attributes' => $attributes];
    }

    /**
     * Hydrate a goof edge along with its camelCase category key.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{categoryId: string, item: array{content: string|null, isSpoiler: bool}}
     */
    public static function hydrateGoofEdge(object $edge): array
    {
        $catId = isset($edge->node->category->id) && is_string($edge->node->category->id) && $edge->node->category->id !== ''
            ? $edge->node->category->id
            : 'unknown';
        $catIdSplit = explode('_', $catId);
        $categoryId = '';
        foreach ($catIdSplit as $catIdItem) {
            $categoryId .= ucwords($catIdItem);
        }
        $categoryId = lcfirst($categoryId);

        return [
            'categoryId' => $categoryId,
            'item' => [
                'content' => isset($edge->node->displayableArticle->body->plainText) && is_string($edge->node->displayableArticle->body->plainText)
                    ? $edge->node->displayableArticle->body->plainText
                    : null,
                'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler)
                    ? $edge->node->isSpoiler
                    : false,
            ],
        ];
    }

    /**
     * Hydrate a quote edge into a list of stripped quote lines, or null if empty.
     *
     * @param object $edge Raw GraphQL edge
     * @return list<string>|null
     */
    public static function hydrateQuoteEdge(object $edge): ?array
    {
        if (!isset($edge->node->displayableArticle->body->plaidHtml) || $edge->node->displayableArticle->body->plaidHtml === '') {
            return null;
        }
        $lines = [];
        $quoteParts = explode('<li>', $edge->node->displayableArticle->body->plaidHtml);
        foreach ($quoteParts as $quoteItem) {
            if (trim(strip_tags($quoteItem)) !== '') {
                $lines[] = trim(strip_tags($quoteItem));
            }
        }
        return $lines !== [] ? $lines : null;
    }

    /**
     * Hydrate a trivia edge along with its camelCase category key.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{categoryId: string, item: array{content: string|null, names: list<array{name: string|null, id: string|null}>, trademark: string|null, isSpoiler: bool}}
     */
    public static function hydrateTriviaEdge(object $edge): array
    {
        $names = [];
        if (
            isset($edge->node->relatedNames)
            && is_array($edge->node->relatedNames)
            && count($edge->node->relatedNames) > 0
        ) {
            foreach ($edge->node->relatedNames as $name) {
                $rawTriviaNameId = $name->id ?? null;
                $names[] = [
                    'name' => isset($name->nameText->text) && is_string($name->nameText->text)
                        ? $name->nameText->text
                        : null,
                    'id' => is_string($rawTriviaNameId)
                        ? self::cleanId($rawTriviaNameId, 'nm')
                        : null,
                ];
            }
        }
        $catId = isset($edge->node->category->id) && is_string($edge->node->category->id) && $edge->node->category->id !== ''
            ? $edge->node->category->id
            : 'unknown';
        $catIdSplit = explode('-', $catId);
        $categoryId = '';
        foreach ($catIdSplit as $catIdItem) {
            $categoryId .= ucwords($catIdItem);
        }
        $categoryId = lcfirst($categoryId);
        $rawContent = isset($edge->node->displayableArticle->body->plainText) && is_string($edge->node->displayableArticle->body->plainText)
            ? preg_replace('/\s\s+/', ' ', $edge->node->displayableArticle->body->plainText)
            : null;

        return [
            'categoryId' => $categoryId,
            'item' => [
                'content' => is_string($rawContent) ? $rawContent : null,
                'names' => $names,
                'trademark' => isset($edge->node->trademark->plainText) && is_string($edge->node->trademark->plainText)
                    ? $edge->node->trademark->plainText
                    : null,
                'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler)
                    ? $edge->node->isSpoiler
                    : false,
            ],
        ];
    }

    /**
     * Hydrate a soundtrack edge including HTML anchor credit parsing.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{soundtrack: string, credits: list<string>, creditSplit: array{creditors: list<array{creditType: string|null, name: string, nameId: string|null, attribute: string|null}>, comment: list<string>}}
     */
    public static function hydrateSoundtrackEdge(object $edge): array
    {
        $title = 'Unknown';
        if (isset($edge->node->text) && $edge->node->text !== '') {
            $title = trim($edge->node->text);
        }
        $credits = [];
        $creditComments = [];
        $crediters = [];
        if (
            isset($edge->node->comments)
            && is_array($edge->node->comments)
            && count($edge->node->comments) > 0
        ) {
            foreach ($edge->node->comments as $comment) {
                if (trim(strip_tags($comment->plaidHtml)) !== '') {
                    $comment = $comment->plaidHtml;
                } else {
                    continue;
                }
                if (stripos($comment, 'arrangement with') === false) {
                    if (($posArrangement = stripos($comment, ':')) !== false) {
                        $comment = substr_replace($comment, ' by', $posArrangement, strlen(':'));
                    }
                    if (($posBy = stripos($comment, 'by')) !== false) {
                        $creditRaw = substr($comment, $posBy + 2);
                        $creditType = trim(substr($comment, 0, $posBy + 2), '[] ');
                        $patterns = [
                            '/^.*?\K&amp;(?![^>]*\/\s*a\s*>)/',
                            '/^.*?\Kand(?![^>]*\/\s*a\s*>)/',
                        ];
                        $creditRaw = preg_replace($patterns, ',', $creditRaw);
                        if ($creditRaw !== null) {
                            $creditRawParts = explode(',', $creditRaw);
                            $creditRawParts = array_values(array_filter($creditRawParts, fn($value) => (bool) $value));
                            foreach ($creditRawParts as $value) {
                                $attribute = '';
                                if (($posAttribute = strripos($value, '>')) !== false) {
                                    $valueExtention = trim(substr($value, $posAttribute + 1), ' ()[]"');
                                    if ($valueExtention !== '') {
                                        $attribute = $valueExtention;
                                    }
                                }
                                libxml_use_internal_errors(true);
                                $doc = new \DOMDocument();
                                $doc->loadHTML('<?xml encoding="UTF-8">' . $value);
                                $anchors = $doc->getElementsByTagName('a');
                                if ($anchors->length > 0) {
                                    $anchorItem = $anchors->item(0);
                                    $hrefAttr = $anchorItem !== null ? $anchorItem->attributes->getNamedItem('href') : null;
                                    $href = $hrefAttr?->nodeValue;
                                    $nameId = is_string($href) ? (string) preg_replace('/[^0-9]+/', '', $href) : '';
                                    $nameNodeValue = $anchorItem?->nodeValue;
                                    $name = is_string($nameNodeValue) ? trim($nameNodeValue) : '';
                                } else {
                                    $nameId = '';
                                    $name = trim($value, '[] ');
                                    if (preg_match('/(nm?\d+)/', $value, $match) === 1) {
                                        $nameId = preg_replace('/[^0-9]+/', '', $match[0]);
                                        $name = '';
                                    }
                                }
                                $crediters[] = [
                                    'creditType' => $creditType,
                                    'name' => $name,
                                    'nameId' => $nameId,
                                    'attribute' => $attribute,
                                ];
                            }
                        }
                    } else {
                        $creditComments[] = trim(strip_tags($comment));
                    }
                } else {
                    $creditComments[] = trim(strip_tags($comment));
                }
                $credits[] = trim(strip_tags($comment));
            }
        }
        return [
            'soundtrack' => $title,
            'credits' => $credits,
            'creditSplit' => ['creditors' => $crediters, 'comment' => $creditComments],
        ];
    }
}
