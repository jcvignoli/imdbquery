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

/**
 * Handles publicity listings for an IMDb Name: print biographies, movies, portrayals, articles, interviews, magazines, and pictorials.
 *
 * @see \Imdb\Name
 * @phpstan-import-type PublicityDef from \Imdb\Name
 */
class NamePublicity extends AbstractNameComponent
{
    /** @phpstan-var list<array{ title: string|null, author: list<string>|null, publisher: string|null, isbn: string|null }> */
    protected array $pubPrints = [];
    /** @phpstan-var list<array{ title: string|null, id: string, year: int|null, seriesTitle: string|null, seriesSeason: int|null, seriesEpisode: int|null }> */
    protected array $pubMovies = [];
    /** @phpstan-var list<array{ title: string|null, id: string, year: int|null }> */
    protected array $pubPortrayal = [];
    /** @phpstan-var list<PublicityDef> */
    protected array $pubArticle = [];
    /** @phpstan-var list<PublicityDef> */
    protected array $pubInterview = [];
    /** @phpstan-var list<PublicityDef> */
    protected array $pubMagazine = [];
    /** @phpstan-var list<PublicityDef> */
    protected array $pubPictorial = [];

    /**
     * Print media about this person.
     *
     * @phpstan-return list<array{
     *     title: string|null,
     *     author: list<string>|null,
     *     publisher: string|null,
     *     isbn: string|null
     * }>
     * @see IMDB person page /publicity
     */
    public function pubprints(): array
    {
        if ($this->pubPrints === []) {
            $filter = ', filter: {categories: ["namePrintBiography"]}';
            $data = $this->graphQlGetAll('PubPrint', 'publicityListings', NameQueries::FRAGMENT_PUB_PRINT, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $authors = [];
                    if (isset($edge->node->authors) && is_array($edge->node->authors)) {
                        foreach ($edge->node->authors as $author) {
                            if (isset($author->plainText) && is_string($author->plainText) && $author->plainText !== '') {
                                $authors[] = $author->plainText;
                            }
                        }
                    }
                    $this->pubPrints[] = [
                        'title' => isset($edge->node->title->text) && is_string($edge->node->title->text) ?
                            $edge->node->title->text : null,
                        'author' => $authors,
                        'publisher' => isset($edge->node->publisher) && is_string($edge->node->publisher) ?
                            $edge->node->publisher : null,
                        'isbn' => isset($edge->node->isbn) && is_string($edge->node->isbn) ?
                            $edge->node->isbn : null
                    ];
                }
            }
        }
        return $this->pubPrints;
    }

    /**
     * Biographical movies.
     *
     * @phpstan-return list<array{
     *     title: string|null,
     *     id: string,
     *     year: int|null,
     *     seriesTitle: string|null,
     *     seriesSeason: int|null,
     *     seriesEpisode: int|null
     * }>
     * @see IMDB person page /publicity
     */
    public function pubmovies(): array
    {
        if ($this->pubMovies === []) {
            $filter = ', filter: {categories: ["nameFilmBiography"]}';
            $data = $this->graphQlGetAll('PubFilm', 'publicityListings', NameQueries::FRAGMENT_PUB_FILM, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $this->pubMovies[] = [
                        'title' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text) ?
                            $edge->node->title->titleText->text : null,
                        'id' => NameHydrator::stripPrefix($edge->node->title->id ?? null, 'tt'),
                        'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year) ?
                            $edge->node->title->releaseYear->year : null,
                        'seriesTitle' => isset($edge->node->title->series->series->titleText->text) && is_string($edge->node->title->series->series->titleText->text) ?
                            $edge->node->title->series->series->titleText->text : null,
                        'seriesSeason' => isset($edge->node->title->series->displayableEpisodeNumber->displayableSeason->text) && is_int($edge->node->title->series->displayableEpisodeNumber->displayableSeason->text) ?
                            $edge->node->title->series->displayableEpisodeNumber->displayableSeason->text : null,
                        'seriesEpisode' => isset($edge->node->title->series->displayableEpisodeNumber->episodeNumber->text) && is_int($edge->node->title->series->displayableEpisodeNumber->episodeNumber->text) ?
                            $edge->node->title->series->displayableEpisodeNumber->episodeNumber->text : null,
                    ];
                }
            }
        }
        return $this->pubMovies;
    }

    /**
     * Portrayal listings about this person.
     *
     * @phpstan-return list<array{
     *     title: string|null,
     *     id: string,
     *     year: int|null
     * }>
     * @see IMDB person page /publicity
     */
    public function pubportrayal(): array
    {
        if ($this->pubPortrayal === []) {
            $filter = ', filter: {categories: ["namePortrayal"]}';
            $data = $this->graphQlGetAll('PubPortrayal', 'publicityListings', NameQueries::FRAGMENT_PUB_PORTRAYAL, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $this->pubPortrayal[] = [
                        'title' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text) ?
                            $edge->node->title->titleText->text : null,
                        'id' => NameHydrator::stripPrefix($edge->node->title->id ?? null, 'tt'),
                        'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year) ?
                            $edge->node->title->releaseYear->year : null
                    ];
                }
            }
        }
        return $this->pubPortrayal;
    }

    /**
     * Get the publicity articles of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubarticle(): array
    {
        if ($this->pubArticle === []) {
            $this->pubArticle = $this->pubOtherListing('PublicityArticle');
        }
        return $this->pubArticle;
    }

    /**
     * Get the publicity interviews of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubinterview(): array
    {
        if ($this->pubInterview === []) {
            $this->pubInterview = $this->pubOtherListing('PublicityInterview');
        }
        return $this->pubInterview;
    }

    /**
     * Get the publicity magazines of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubmagazine(): array
    {
        if ($this->pubMagazine === []) {
            $this->pubMagazine = $this->pubOtherListing('PublicityMagazineCover');
        }
        return $this->pubMagazine;
    }

    /**
     * Get the publicity pictorials of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubpictorial(): array
    {
        if ($this->pubPictorial === []) {
            $this->pubPictorial = $this->pubOtherListing('PublicityPictorial');
        }
        return $this->pubPictorial;
    }

    /**
     * Helper for Article, Interview, Magazine and Pictorial publicity listings about this person.
     *
     * @param string $listingType GraphQL listing type name
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    protected function pubOtherListing(string $listingType): array
    {
        $results = [];
        $filter = ', filter: {categories: ["' . lcfirst($listingType) . '"]}';
        $query = NameQueries::getPubOtherListingFragment($listingType);
        $data = $this->graphQlGetAll($listingType, 'publicityListings', $query, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $date = NameHydrator::extractSimpleDate($edge->node->date ?? null);
                $authors = [];
                if (
                    isset($edge->node->authors) &&
                    is_array($edge->node->authors) &&
                    count($edge->node->authors) > 0
                ) {
                    foreach ($edge->node->authors as $author) {
                        if (isset($author->plainText) && is_string($author->plainText) && $author->plainText !== '') {
                            $authors[] = $author->plainText;
                        }
                    }
                }
                $results[] = [
                    'publication' => isset($edge->node->publication) && is_string($edge->node->publication) ?
                        $edge->node->publication : null,
                    'regionId' => isset($edge->node->region->id) && is_string($edge->node->region->id) ?
                        $edge->node->region->id : null,
                    'title' => isset($edge->node->title->text) && is_string($edge->node->title->text) ?
                        $edge->node->title->text : null,
                    'date' => $date,
                    'reference' => isset($edge->node->reference) && is_string($edge->node->reference) ?
                        $edge->node->reference : null,
                    'authors' => $authors
                ];
            }
        }
        return $results;
    }
}
