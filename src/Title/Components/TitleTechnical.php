<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Closure;
use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;

/**
 * Technical specifications, metadata, genres, certifications, and release details component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type AkaDef from Title
 * @phpstan-import-type ConnectionDef from Title
 * @phpstan-import-type CountryDef from Title
 * @phpstan-import-type GenreDef from Title
 * @phpstan-import-type KeywordDef from Title
 * @phpstan-import-type LanguageDef from Title
 * @phpstan-import-type LocationDef from Title
 * @phpstan-import-type MetacriticDef from Title
 * @phpstan-import-type MpaaDef from Title
 * @phpstan-import-type ReleaseDateDef from Title
 * @phpstan-import-type RuntimeDef from Title
 * @phpstan-import-type TechSpecDef from Title
 * @phpstan-import-type TitleExtSitesDef from Title
 * @phpstan-import-type TitleRankDef from Title
 */
final class TitleTechnical extends AbstractTitleComponent
{
    /**
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     * @param null|(Closure(): ?string) $originalTitleProvider Optional callback resolving the title's originalTitle
     */
    public function __construct(
        string $imdbID,
        GraphQL $graphql,
        Config $config,
        LoggerInterface $logger,
        Image $imageFunctions,
        private readonly ?Closure $originalTitleProvider = null
    ) {
        parent::__construct($imdbID, $graphql, $config, $logger, $imageFunctions);
    }

    /**
     * Retrieve all runtimes and their descriptions
     *
     * @phpstan-return RuntimeDef
     * time is the length in minutes, country optionally exists for alternate cuts, annotations is an array of comments
     */
    public function runtime(): array
    {
        $runtimes = [];
        $query = TitleQueries::QUERY_RUNTIMES;
        $data = $this->graphql->query($query, "Runtimes", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $runtimes;
        }
        if (
            isset($data->title->runtimes->edges) &&
            is_array($data->title->runtimes->edges) &&
            count($data->title->runtimes->edges) > 0
        ) {
            foreach ($data->title->runtimes->edges as $edge) {
                $runtimes[] = TitleHydrator::hydrateRuntimeEdge($edge);
            }
        }
        return $runtimes;
    }

    /**
     * Metacritic data like score and reviews
     *
     * @phpstan-return MetacriticDef
     */
    public function metacritic(): array
    {
        $query = TitleQueries::QUERY_METACRITIC;
        $data = $this->graphql->query($query, "Metacritic", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title->metacritic) || !$data->title->metacritic instanceof \stdClass) {
            return [];
        }
        return TitleHydrator::hydrateMetacritic($data->title->metacritic);
    }

    /**
     * Get movie popularity rank
     *
     * @phpstan-return TitleRankDef
     * @see IMDB page / (TitlePage)
     */
    public function rank(): array
    {
        $query = TitleQueries::QUERY_RANK;
        $data = $this->graphql->query($query, "Rank", ["id" => "tt$this->imdbID"]);
        return TitleHydrator::hydrateRank($data->title ?? null);
    }

    /**
     * Get all spoken languages spoken in this title
     *
     * @phpstan-return LanguageDef
     * @see IMDB page / (TitlePage)
     */
    public function language(): array
    {
        $languages = [];
        $query = TitleQueries::QUERY_LANGUAGES;
        $data = $this->graphql->query($query, "Languages", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $languages;
        }
        if (
            isset($data->title->spokenLanguages->spokenLanguages) &&
            is_array($data->title->spokenLanguages->spokenLanguages) &&
            count($data->title->spokenLanguages->spokenLanguages) > 0
        ) {
            foreach ($data->title->spokenLanguages->spokenLanguages as $language) {
                if (isset($language->text) && is_string($language->text) && $language->text !== '') {
                    $languages[] = $language->text;
                }
            }
        }
        return $languages;
    }

    /**
     * Get all genres the movie is registered for
     *
     * @phpstan-return GenreDef
     * @see IMDB page / (TitlePage)
     */
    public function genre(): array
    {
        $genres = [];
        $query = TitleQueries::QUERY_GENRES;
        $data = $this->graphql->query($query, "Genres", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $genres;
        }
        if (
            isset($data->title->titleGenres->genres) &&
            is_array($data->title->titleGenres->genres) &&
            count($data->title->titleGenres->genres) > 0
        ) {
            return TitleHydrator::hydrateGenresTitleCase($data->title->titleGenres->genres);
        }
        return $genres;
    }

    /**
     * Get country of origin
     *
     * @phpstan-return CountryDef
     * @see IMDB page / (TitlePage)
     */
    public function country(): array
    {
        $countries = [];
        $query = TitleQueries::QUERY_COUNTRIES;
        $data = $this->graphql->query($query, "Countries", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $countries;
        }
        if (
            isset($data->title->countriesOfOrigin->countries) &&
            is_array($data->title->countriesOfOrigin->countries) &&
            count($data->title->countriesOfOrigin->countries) > 0
        ) {
            foreach ($data->title->countriesOfOrigin->countries as $country) {
                if (isset($country->text) && is_string($country->text) && $country->text !== '') {
                    $countries[] = $country->text;
                }
            }
        }
        return $countries;
    }

    /**
     * Get all release dates for this title
     *
     * @phpstan-return ReleaseDateDef
     * @see IMDB page / (TitlePage)
     */
    public function releaseDate(): array
    {
        $releaseDates = [];
        $query = TitleQueries::FRAGMENT_RELEASE_DATES;
        $data = $this->graphQlGetAll("ReleaseDates", "releaseDates", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $releaseDates[] = TitleHydrator::hydrateReleaseDateEdge($edge);
            }
        }
        return $releaseDates;
    }

    /**
     * Get movie's alternative names
     * The first item in the list will be the original title
     *
     * @phpstan-return AkaDef
     * Ordered Ascending by Country
     * @see IMDB page ReleaseInfo
     */
    public function alsoknow(): array
    {
        $akas = [];
        $filter = ', sort: {order: ASC by: COUNTRY}';
        $query = TitleQueries::FRAGMENT_ALSO_KNOW;
        $data = $this->graphQlGetAll("AlsoKnow", "akas", $query, $filter);
        $originalTitle = $this->originalTitleProvider !== null ? ($this->originalTitleProvider)() : null;
        if ($originalTitle !== null && $originalTitle !== '') {
            $akas[] = array(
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
                $akas[] = TitleHydrator::hydrateAkaEdge($edge);
            }
        }
        return $akas;
    }

    /**
     * Get the MPAA rating / Parental Guidance / Age rating for this title by country
     *
     * @phpstan-return MpaaDef comment whithout brackets
     * @see IMDB Parental Guidance page / (parentalguide)
     */
    public function mpaa(): array
    {
        $mpaas = [];
        $query = TitleQueries::FRAGMENT_MPAA;
        $data = $this->graphQlGetAll("Mpaa", "certificates", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $mpaas[] = TitleHydrator::hydrateMpaaEdge($edge);
            }
        }
        return $mpaas;
    }

    /**
     * Info about connections or references with other titles
     *
     * @phpstan-return ConnectionDef
     * @see IMDB page /companycredits
     */
    public function connection(): array
    {
        $connections = [];
        $query = TitleQueries::FRAGMENT_CONNECTIONS;
        $edges = $this->graphQlGetAll("Connections", "connections", $query);
        if (count($edges) > 0) {
            foreach ($edges as $edge) {
                $hydrated = TitleHydrator::hydrateConnectionEdge($edge);
                $connections[$hydrated['categoryId']][] = $hydrated['item'];
            }
        }
        return $connections;
    }

    /**
     * external websites with info of this title, excluding external reviews.
     *
     * @phpstan-return TitleExtSitesDef
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        $externalSites = [];
        $query = TitleQueries::FRAGMENT_EXT_SITES;
        $filter = ' filter: {excludeCategories: "review"}';
        $edges = $this->graphQlGetAll("ExternalSites", "externalLinks", $query, $filter);
        if (count($edges) > 0) {
            foreach ($edges as $edge) {
                $hydrated = TitleHydrator::hydrateExtSiteEdge($edge);
                $externalSites[$hydrated['categoryId']][] = $hydrated['item'];
            }
        }
        return $externalSites;
    }

    /**
     * Get all keywords from movie
     *
     * @phpstan-return KeywordDef keywords
     * @see IMDB page /keywords
     */
    public function keyword(): array
    {
        $keywords = [];
        $query = TitleQueries::FRAGMENT_KEYWORDS;
        $data = $this->graphQlGetAll("Keywords", "keywords", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $hydrated = TitleHydrator::hydrateKeywordEdge($edge);
                if ($hydrated !== null) {
                    $keywords[$hydrated['category']][] = $hydrated['item'];
                }
            }
        }
        return $keywords;
    }

    /**
     * Get movie sound mixes
     *
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function sound(): array
    {
        return $this->techSpec("soundMixes", "text");
    }

    /**
     * Get movie aspect ratio like 1.66:1 or 16:9
     *
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function aspectRatio(): array
    {
        return $this->techSpec("aspectRatios", "aspectRatio");
    }

    /**
     * Get cameras used in this title
     *
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function camera(): array
    {
        return $this->techSpec("cameras", "camera");
    }

    /**
     * Get adult status of a title
     *
     * @return bool|null
     * @see IMDB page / (TitlePage)
     */
    public function isAdult(): ?bool
    {
        $query = TitleQueries::QUERY_ADULT;
        $data = $this->graphql->query($query, "Adult", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return null;
        }
        return $data->title->isAdult;
    }

    /**
     * Get current production status of a title e.g. Released, In Development, Pre-Production, Complete, Production etc
     *
     * @return string|null status
     */
    public function productionStatus(): ?string
    {
        $query = TitleQueries::QUERY_PRODUCTION_STATUS;
        $data = $this->graphql->query($query, "ProductionStatus", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return null;
        }
        return $data->title->productionStatus->currentProductionStage->text ?? null;
    }

    /**
     * Filming locations
     *
     * real: Real filming location, movie: location in the movie
     * @phpstan-return LocationDef
     * @see IMDB page /locations
     */
    public function location(): array
    {
        $locations = [];
        $query = TitleQueries::FRAGMENT_LOCATIONS;
        $data = $this->graphQlGetAll("FilmingLocations", "filmingLocations", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $locations[] = TitleHydrator::hydrateLocationEdge($edge);
            }
        }
        return $locations;
    }

    /**
     * Get movie tech specs
     *
     * @param string $spec input techspec type like soundMixes or aspectRatios
     * @param string $property input type like text or soundMix
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    protected function techSpec(string $spec, string $property): array
    {
        $results = [];
        $query = TitleQueries::getTechSpecQuery($spec, $property);
        $data = $this->graphql->query($query, "TechSpec", ["id" => "tt{$this->imdbID}"]);
        $titleVars = is_object($data->title ?? null) ? get_object_vars($data->title) : [];
        $specData = $titleVars[$spec] ?? null;
        if (!isset($specData->edges) || !is_array($specData->edges)) {
            return $results;
        }
        foreach ($specData->edges as $edge) {
            $results[] = TitleHydrator::hydrateTechSpecEdge($edge, $property);
        }
        return $results;
    }
}
