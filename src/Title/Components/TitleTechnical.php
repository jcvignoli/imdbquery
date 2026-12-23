<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title\TitleQueries;

/**
 * Technical specifications, metadata, genres, certifications, and release details component for Title.
 *
 * @see \Imdb\Title
 */
class TitleTechnical extends AbstractTitleComponent
{
    /** @var array<array{title: string|null, country: string, countryId: string|null, language: string|null, languageId: string|null, comment: array<string>|null}> */
    protected array $akas = array();
    /** @var array<array-key, array{country: string|null, day: int|null, month: int|null, year: int|null, attributes: list<mixed>}|string> */
    protected array $releaseDates = array();
    /** @var string[] */
    protected array $countries = array();
    /** @var string[] */
    protected array $languages = array();
    /** @var array<string, list<array{id: string|null, text: string}>> */
    protected array $keywords = array();
    /** @var array{url: string|null, score: int, reviewCount: int, reviews: array<int, array{reviewer: string|null, score: int, quote: string|null, siteName: string|null, siteUrl: string|null}>}|array{} */
    protected array $mainMetacritics = array();
    /** @var array{currentRank: int, changeDirection: string|null, difference: int|null}|array{} */
    protected array $mainRank = array();
    /** @var array<array-key, array{mainGenre: string|null, subGenre: list<string>}> */
    protected array $genres = array();
    /** @var list<array{time: int|float|null, country: string|null, annotations: list<string>}> */
    protected array $runtimes = array();
    /** @var list<array{country: string|null, rating: string|null, comment: list<string>}> */
    protected array $mpaas = array();
    /** @var list<array{real: string|null, movie: list<string>}> */
    protected array $locations = array();
    /** @var array<array<array{titleId: string|null, titleName: string|null, titleType: string|null, year: string|null, endYear: string|null, seriesName: string|null, description: string|null}>> */
    protected array $connections = array();
    /** @var array<array<array{label: string, url: string, language: list<string>}>> */
    protected array $externalSites = array();
    /** @var list<array<string, list<string>|string|null>> */
    protected array $soundMix = array();
    /** @var list<array<string, list<string>|string|null>> */
    protected array $aspectRatio = array();
    /** @var list<array<string, list<string>|string|null>> */
    protected array $cameras = array();
    protected ?bool $isAdult = null;
    protected ?string $status = null;

    /**
     * Retrieve all runtimes and their descriptions
     *
     * @return list<array{time: int|float|null, country: string|null, annotations: list<string>}>
     * time is the length in minutes, country optionally exists for alternate cuts, annotations is an array of comments
     */
    public function runtime(): array
    {
        if ($this->runtimes === []) {
            $query = TitleQueries::QUERY_RUNTIMES;
            $data = $this->graphql->query($query, "Runtimes", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->runtimes;
            }
            if (
                isset($data->title->runtimes->edges) &&
                is_array($data->title->runtimes->edges) &&
                count($data->title->runtimes->edges) > 0
            ) {
                foreach ($data->title->runtimes->edges as $edge) {
                    $attributes = array();
                    if (
                        isset($edge->node->attributes) &&
                        is_array($edge->node->attributes) &&
                        count($edge->node->attributes) > 0
                    ) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (isset($attribute->text) && $attribute->text !== '') {
                                $attributes[] = $attribute->text;
                            }
                        }
                    }
                    $this->runtimes[] = array(
                        'time' => isset($edge->node->seconds) ?
                                        $edge->node->seconds / 60 : null,
                        'annotations' => $attributes,
                        'country' => $edge->node->country?->text
                    );
                }
            }
        }
        return $this->runtimes;
    }

    /**
     * Metacritic data like score and reviews
     *
     * @return array{url: string|null, score: int, reviewCount: int, reviews: array<int, array{reviewer: string|null, score: int, quote: string|null, siteName: string|null, siteUrl: string|null}>}|array{}
     */
    public function metacritic(): array
    {
        if ($this->mainMetacritics === []) {
            $query = TitleQueries::QUERY_METACRITIC;
            $data = $this->graphql->query($query, "Metacritic", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title->metacritic)) {
                return [];
            }
            $reviews = array();
            if (
                isset($data->title->metacritic->reviews->edges) &&
                is_array($data->title->metacritic->reviews->edges) &&
                count($data->title->metacritic->reviews->edges) > 0
            ) {
                foreach ($data->title->metacritic->reviews->edges as $edge) {
                    $reviews[] = array(
                        'reviewer' => $edge->node->reviewer,
                        'score' => $edge->node->score ?? 0,
                        'quote' => $edge->node->quote->value,
                        'siteName' => $edge->node->site,
                        'siteUrl' => $edge->node->url
                    );
                }
            }
            $this->mainMetacritics = array(
                    'url' => $data->title->metacritic->url,
                    'score' => $data->title->metacritic->metascore->score ?? 0,
                    'reviewCount' => $data->title->metacritic->metascore->reviewCount ?? 0,
                    'reviews' => $reviews
                );
        }
        return $this->mainMetacritics;
    }

    /**
     * Get movie popularity rank
     *
     * @return array{currentRank: int, changeDirection: string|null, difference: int|null}|array{}
     * @see IMDB page / (TitlePage)
     */
    public function rank(): array
    {
        if ($this->mainRank === []) {
            $query = TitleQueries::QUERY_RANK;
            $data = $this->graphql->query($query, "Rank", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->meterRanking->currentRank) &&
                is_int($data->title->meterRanking->currentRank) &&
                $data->title->meterRanking->currentRank !== 0
            ) {
                $this->mainRank = array(
                    'currentRank' => $data->title->meterRanking->currentRank,
                    'changeDirection' => isset($data->title->meterRanking->rankChange->changeDirection) && is_string($data->title->meterRanking->rankChange->changeDirection) ?
                                               $data->title->meterRanking->rankChange->changeDirection : null,
                    'difference' => isset($data->title->meterRanking->rankChange->difference) && is_int($data->title->meterRanking->rankChange->difference) ?
                                          $data->title->meterRanking->rankChange->difference : null
                );
            }
        }
        return $this->mainRank;
    }

    /**
     * Get all spoken languages spoken in this title
     *
     * @return string[]
     * @see IMDB page / (TitlePage)
     */
    public function language(): array
    {
        if ($this->languages === []) {
            $query = TitleQueries::QUERY_LANGUAGES;
            $data = $this->graphql->query($query, "Languages", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->languages;
            }
            if (
                isset($data->title->spokenLanguages->spokenLanguages) &&
                is_array($data->title->spokenLanguages->spokenLanguages) &&
                count($data->title->spokenLanguages->spokenLanguages) > 0
            ) {
                foreach ($data->title->spokenLanguages->spokenLanguages as $language) {
                    if (isset($language->text) && $language->text !== '') {
                        $this->languages[] = $language->text;
                    }
                }
            }
        }
        return $this->languages;
    }

    /**
     * Get all genres the movie is registered for
     *
     * @return array<array-key, array{mainGenre: string|null, subGenre: list<string>}>
     * @see IMDB page / (TitlePage)
     */
    public function genre(): array
    {
        if ($this->genres === []) {
            $query = TitleQueries::QUERY_GENRES;
            $data = $this->graphql->query($query, "Genres", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->genres;
            }
            if (
                isset($data->title->titleGenres->genres) &&
                is_array($data->title->titleGenres->genres) &&
                count($data->title->titleGenres->genres) > 0
            ) {
                foreach ($data->title->titleGenres->genres as $edge) {
                    $subGenres = array();
                    if (
                        isset($edge->subGenres) &&
                        is_array($edge->subGenres) &&
                        count($edge->subGenres) > 0
                    ) {
                        foreach ($edge->subGenres as $subGenre) {
                            if (isset($subGenre->keyword->text->text) && $subGenre->keyword->text->text !== '') {
                                $subGenres[] = ucwords($subGenre->keyword->text->text);
                            }
                        }
                    }
                    $this->genres[] = array(
                        'mainGenre' => isset($edge->genre->text) ?
                                             $edge->genre->text : null,
                        'subGenre' => $subGenres
                    );
                }
            }
        }
        return $this->genres;
    }

    /**
     * Get country of origin
     *
     * @return string[]
     * @see IMDB page / (TitlePage)
     */
    public function country(): array
    {
        if ($this->countries === []) {
            $query = TitleQueries::QUERY_COUNTRIES;
            $data = $this->graphql->query($query, "Countries", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->countries;
            }
            if (
                isset($data->title->countriesOfOrigin->countries) &&
                is_array($data->title->countriesOfOrigin->countries) &&
                count($data->title->countriesOfOrigin->countries) > 0
            ) {
                foreach ($data->title->countriesOfOrigin->countries as $country) {
                    if (isset($country->text) && $country->text !== '') {
                        $this->countries[] = $country->text;
                    }
                }
            }
        }
        return $this->countries;
    }

    /**
     * Get all release dates for this title
     *
     * @return array<array-key, array{country: string|null, day: int|null, month: int|null, year: int|null, attributes: list<mixed>}|string>
     * @see IMDB page / (TitlePage)
     */
    public function releaseDate(): array
    {
        if ($this->releaseDates === []) {
            $query = TitleQueries::FRAGMENT_RELEASE_DATES;
            $data = $this->graphQlGetAll("ReleaseDates", "releaseDates", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $attributes = array();
                    if (
                        isset($edge->node->attributes) &&
                        is_array($edge->node->attributes) &&
                        count($edge->node->attributes) > 0
                    ) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (isset($attribute->text) && $attribute->text !== '') {
                                $attributes[] = $attribute->text;
                            }
                        }
                    }
                    $this->releaseDates[] = array(
                        'country' => isset($edge->node->country->text) && is_string($edge->node->country->text) ?
                                           $edge->node->country->text : null,
                        'day' => isset($edge->node->day) && is_int($edge->node->day) ?
                                       $edge->node->day : null,
                        'month' => isset($edge->node->month) && is_int($edge->node->month) ?
                                         $edge->node->month : null,
                        'year' => isset($edge->node->year) && is_int($edge->node->year) ?
                                       $edge->node->year : null,
                        'attributes' => $attributes
                    );
                }
            }
        }
        return $this->releaseDates;
    }

    /**
     * Get movie's alternative names
     * The first item in the list will be the original title
     *
     * @return array<array{title: string|null, country: string, countryId: string|null, language: string|null, languageId: string|null, comment: array<string>|null}>
     * Ordered Ascending by Country
     * @see IMDB page ReleaseInfo
     */
    public function alsoknow(): array
    {
        if ($this->akas === []) {
            $filter = ', sort: {order: ASC by: COUNTRY}';
            $query = TitleQueries::FRAGMENT_ALSO_KNOW;
            $data = $this->graphQlGetAll("AlsoKnow", "akas", $query, $filter);
            $originalTitle = $this->title->originalTitle();
            if ($originalTitle !== null && $originalTitle !== '') {
                $this->akas[] = array(
                    'title' => $originalTitle,
                    'country' => "(Original Title)",
                    'countryId' => null,
                    'language' => null,
                    'languageId' => null,
                    'comment' => array()
                );
            }
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $comments = array();
                    if (
                        isset($edge->node->attributes) &&
                        is_array($edge->node->attributes) &&
                        count($edge->node->attributes) > 0
                    ) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                                $comments[] = $attribute->text;
                            }
                        }
                    }
                    $this->akas[] = array(
                        'title' => isset($edge->node->text) && is_string($edge->node->text) ?
                                        $edge->node->text : null,
                        'country' => isset($edge->node->country->text) && is_string($edge->node->country->text) ?
                                        ucwords($edge->node->country->text) : 'Unknown',
                        'countryId' => isset($edge->node->country->id) && is_string($edge->node->country->id) ?
                                            $edge->node->country->id : null,
                        'language' => isset($edge->node->language->text) && is_string($edge->node->language->text) ?
                                            ucwords($edge->node->language->text) : null,
                        'languageId' => isset($edge->node->language->id) && is_string($edge->node->language->id) ?
                                            $edge->node->language->id : null,
                        'comment' => $comments
                    );
                }
            }
        }
        return $this->akas;
    }

    /**
     * Get the MPAA rating / Parental Guidance / Age rating for this title by country
     *
     * @return list<array{country: string|null, rating: string|null, comment: list<string>}> comment whithout brackets
     * @see IMDB Parental Guidance page / (parentalguide)
     */
    public function mpaa(): array
    {
        if ($this->mpaas === []) {
            $query = TitleQueries::FRAGMENT_MPAA;
            $data = $this->graphQlGetAll("Mpaa", "certificates", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $comments = array();
                    if (
                        isset($edge->node->attributes) &&
                        is_array($edge->node->attributes) &&
                        count($edge->node->attributes) > 0
                    ) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (isset($attribute->text) && $attribute->text !== '') {
                                $comments[] = $attribute->text;
                            }
                        }
                    }
                    $this->mpaas[] = array(
                        'country' => isset($edge->node->country->text) ?
                                        $edge->node->country->text : null,
                        'rating' => isset($edge->node->rating) ?
                                        $edge->node->rating : null,
                        'comment' => $comments
                    );
                }
            }
        }
        return $this->mpaas;
    }

    /**
     * Info about connections or references with other titles
     *
     * @return array<array<array{titleId: string|null, titleName: string|null, titleType: string|null, year: string|null, endYear: string|null, seriesName: string|null, description: string|null}>>
     * @see IMDB page /companycredits
     */
    public function connection(): array
    {
        if ($this->connections === []) {
            $query = TitleQueries::FRAGMENT_CONNECTIONS;
            $edges = $this->graphQlGetAll("Connections", "connections", $query);
            if (count($edges) > 0) {
                foreach ($edges as $edge) {
                   // category Id
                    $catId = isset($edge->node->category->id) && $edge->node->category->id !== '' ? $edge->node->category->id : "unknown";
                    $catIdSplit = explode('_', $catId);
                    $categoryId = '';
                    foreach ($catIdSplit as $catIdItem) {
                        $categoryId .= ucwords($catIdItem);
                    }
                    $categoryId = lcfirst($categoryId);
                    $rawConnId = $edge->node->associatedTitle->id ?? null;
                    $this->connections[$categoryId][] = array(
                        'titleId' => is_string($rawConnId) ?
                                        str_replace('tt', '', $rawConnId) : null,
                        'titleName' => $edge->node->associatedTitle->titleText?->text,
                        'titleType' => $edge->node->associatedTitle->titleType?->text,
                        'year' => $edge->node->associatedTitle->releaseYear?->year,
                        'endYear' => $edge->node->associatedTitle->releaseYear?->endYear,
                        'seriesName' => $edge->node->associatedTitle?->series?->series?->titleText?->text,
                        'description' => $edge->node->description?->plainText
                    );
                }
            }
        }
        return $this->connections;
    }

    /**
     * external websites with info of this title, excluding external reviews.
     *
     * @return array<array<array{label: string, url: string, language: list<string>}>>
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        if ($this->externalSites === []) {
            $query = TitleQueries::FRAGMENT_EXT_SITES;
            $filter = ' filter: {excludeCategories: "review"}';
            $edges = $this->graphQlGetAll("ExternalSites", "externalLinks", $query, $filter);
            if (count($edges) > 0) {
                foreach ($edges as $edge) {
                    $language = array();
                    if (
                        isset($edge->node->externalLinkLanguages) &&
                        is_array($edge->node->externalLinkLanguages) &&
                        count($edge->node->externalLinkLanguages) > 0
                    ) {
                        foreach ($edge->node->externalLinkLanguages as $lang) {
                            if (isset($lang->text) && $lang->text !== '') {
                                $language[] = $lang->text;
                            }
                        }
                    }
                    $this->externalSites[$edge->node->externalLinkCategory->id][] = array(
                        'label' => $edge->node->label,
                        'url' => $edge->node->url,
                        'language' => $language
                    );
                }
            }
        }
        return $this->externalSites;
    }

    /**
     * Get all keywords from movie
     *
     * @return array<string, list<array{id: string|null, text: string}>> keywords
     * @see IMDB page /keywords
     */
    public function keyword(): array
    {
        if ($this->keywords === []) {
            $query = TitleQueries::FRAGMENT_KEYWORDS;
            $data = $this->graphQlGetAll("Keywords", "keywords", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $category = isset($edge->node->itemCategory->itemCategoryId) ?
                                      $edge->node->itemCategory->itemCategoryId : 'Unknown';
                    if (isset($edge->node->keyword->text->text) && $edge->node->keyword->text->text !== '') {
                        $this->keywords[$category][] = array(
                            'id' => isset($edge->node->keyword->id) ?
                                          $edge->node->keyword->id : null,
                            'text' => $edge->node->keyword->text->text
                        );
                    }
                }
            }
        }
        return $this->keywords;
    }

    /**
     * Get movie sound mixes
     *
     * @return list<array<string, list<string>|string|null>>
     * @see IMDB page / (specifications)
     */
    public function sound(): array
    {
        if ($this->soundMix === []) {
            return $this->techSpec("soundMixes", "text", $this->soundMix);
        }
        return $this->soundMix;
    }

    /**
     * Get movie aspect ratio like 1.66:1 or 16:9
     *
     * @return list<array<string, list<string>|string|null>>
     * @see IMDB page / (specifications)
     */
    public function aspectRatio(): array
    {
        if ($this->aspectRatio === []) {
            return $this->techSpec("aspectRatios", "aspectRatio", $this->aspectRatio);
        }
        return $this->aspectRatio;
    }

    /**
     * Get cameras used in this title
     *
     * @return list<array<string, list<string>|string|null>>
     * @see IMDB page / (specifications)
     */
    public function camera(): array
    {
        if ($this->cameras === []) {
            return $this->techSpec("cameras", "camera", $this->cameras);
        }
        return $this->cameras;
    }

    /**
     * Get adult status of a title
     *
     * @return bool|null
     * @see IMDB page / (TitlePage)
     */
    public function isAdult(): ?bool
    {
        if ($this->isAdult === null) {
            $query = TitleQueries::QUERY_ADULT;
            $data = $this->graphql->query($query, "Adult", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->isAdult;
            }
            $this->isAdult = $data->title->isAdult;
        }
        return $this->isAdult;
    }

    /**
     * Get current production status of a title e.g. Released, In Development, Pre-Production, Complete, Production etc
     *
     * @return string|null status
     */
    public function productionStatus(): ?string
    {
        if ($this->status === null || $this->status === '') {
            $query = TitleQueries::QUERY_PRODUCTION_STATUS;
            $data = $this->graphql->query($query, "ProductionStatus", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->status;
            }
            $this->status = $data->title->productionStatus->currentProductionStage->text;
        }
            return $this->status;
    }

    /**
     * Filming locations
     *
     * real: Real filming location, movie: location in the movie
     * @return list<array{real: string|null, movie: list<string>}>
     * @see IMDB page /locations
     */
    public function location(): array
    {
        if ($this->locations === []) {
            $query = TitleQueries::FRAGMENT_LOCATIONS;
            $data = $this->graphQlGetAll("FilmingLocations", "filmingLocations", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $movie = array();
                    if (
                        isset($edge->node->displayableProperty->qualifiersInMarkdownList) &&
                        is_array($edge->node->displayableProperty->qualifiersInMarkdownList) &&
                        count($edge->node->displayableProperty->qualifiersInMarkdownList) > 0
                    ) {
                        foreach ($edge->node->displayableProperty->qualifiersInMarkdownList as $attribute) {
                            if (isset($attribute->plainText) && is_string($attribute->plainText) && $attribute->plainText !== '') {
                                $movie[] = $attribute->plainText;
                            }
                        }
                    }
                    $this->locations[] = array(
                        'real' => isset($edge->node->displayableProperty->value->plainText) && is_string($edge->node->displayableProperty->value->plainText) ?
                                        $edge->node->displayableProperty->value->plainText : null,
                        'movie' => $movie
                    );
                }
            }
        }
        return $this->locations;
    }

    /**
     * Get movie tech specs
     *
     * @param string $spec input techspec type like soundMixes or aspectRatios
     * @param string $property input type like text or soundMix
     * @param list<array<string, list<string>|string|null>> $target output array name
     * @return list<array<string, list<string>|string|null>>
     * @see IMDB page / (specifications)
     */
    protected function techSpec(string $spec, string $property, array $target): array
    {
            $query = TitleQueries::getTechSpecQuery($spec, $property);
            $data = $this->graphql->query($query, "TechSpec", ["id" => "tt{$this->imdbID}"]);
            $titleVars = is_object($data->title ?? null) ? get_object_vars($data->title) : [];
            $specData = $titleVars[$spec] ?? null;
        if (!isset($specData->edges) || !is_array($specData->edges)) {
            return $target;
        }
        foreach ($specData->edges as $edge) {
            $attributes = array();
            if (isset($edge->node->attributes) && is_array($edge->node->attributes) && count($edge->node->attributes) > 0) {
                foreach ($edge->node->attributes as $attribute) {
                    if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                        $attributes[] = $attribute->text;
                    }
                }
            }
            $nodeVars = is_object($edge->node ?? null) ? get_object_vars($edge->node) : [];
            $propObj = $nodeVars[$property] ?? null;
            $text = is_object($propObj) && isset($propObj->text) && is_string($propObj->text) ? $propObj->text : null;
            $target[] = array('text' => $text, 'attributes' => $attributes);
        }
        return $target;
    }
}
