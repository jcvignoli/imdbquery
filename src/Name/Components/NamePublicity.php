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
 * @phpstan-import-type PubPrintDef from \Imdb\Name
 * @phpstan-import-type PubMovieDef from \Imdb\Name
 * @phpstan-import-type PubPortrayalDef from \Imdb\Name
 */
final class NamePublicity extends AbstractNameComponent
{
    /**
     * Print media about this person.
     *
     * @phpstan-return PubPrintDef
     * @see IMDB person page /publicity
     */
    public function pubprints(): array
    {
        $pubPrints = [];
        $filter = ', filter: {categories: ["namePrintBiography"]}';
        $data = $this->graphQlGetAll('PubPrint', 'publicityListings', NameQueries::FRAGMENT_PUB_PRINT, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $pubPrints[] = NameHydrator::hydratePubPrintEdge($edge);
            }
        }
        return $pubPrints;
    }

    /**
     * Biographical movies.
     *
     * @phpstan-return PubMovieDef
     * @see IMDB person page /publicity
     */
    public function pubmovies(): array
    {
        $pubMovies = [];
        $filter = ', filter: {categories: ["nameFilmBiography"]}';
        $data = $this->graphQlGetAll('PubFilm', 'publicityListings', NameQueries::FRAGMENT_PUB_FILM, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $pubMovies[] = NameHydrator::hydratePubMovieEdge($edge);
            }
        }
        return $pubMovies;
    }

    /**
     * Portrayal listings about this person.
     *
     * @phpstan-return PubPortrayalDef
     * @see IMDB person page /publicity
     */
    public function pubportrayal(): array
    {
        $pubPortrayal = [];
        $filter = ', filter: {categories: ["namePortrayal"]}';
        $data = $this->graphQlGetAll('PubPortrayal', 'publicityListings', NameQueries::FRAGMENT_PUB_PORTRAYAL, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $pubPortrayal[] = NameHydrator::hydratePubPortrayalEdge($edge);
            }
        }
        return $pubPortrayal;
    }

    /**
     * Get the publicity articles of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubarticle(): array
    {
        return $this->pubOtherListing('PublicityArticle');
    }

    /**
     * Get the publicity interviews of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubinterview(): array
    {
        return $this->pubOtherListing('PublicityInterview');
    }

    /**
     * Get the publicity magazines of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubmagazine(): array
    {
        return $this->pubOtherListing('PublicityMagazineCover');
    }

    /**
     * Get the publicity pictorials of this name.
     *
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubpictorial(): array
    {
        return $this->pubOtherListing('PublicityPictorial');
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
                $results[] = NameHydrator::hydratePubOtherEdge($edge);
            }
        }
        return $results;
    }
}
