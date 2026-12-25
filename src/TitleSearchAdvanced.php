<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Title\Components\TitleAdvancedSearchExecutor;
use Imdb\Title\Components\TitleSearchConstraints;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Title Search Advanced Class for advanced searches
 */
final class TitleSearchAdvanced extends MdbBase
{
    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     * @param Image $imageFunctions Image URL helper
     */
    public function __construct(
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        protected readonly Image $imageFunctions = new Image(),
        ?GraphQL $graphql = null
    ) {
        parent::__construct($config, $logger, $cache, $graphql);
    }

    /**
     * Get the search constraints builder component.
     *
     * @return TitleSearchConstraints
     */
    public function constraints(): TitleSearchConstraints
    {
        return new TitleSearchConstraints();
    }

    /**
     * Get the advanced title search executor component.
     *
     * @return TitleAdvancedSearchExecutor
     */
    public function executor(): TitleAdvancedSearchExecutor
    {
        return new TitleAdvancedSearchExecutor(
            $this->graphql,
            $this->config,
            $this->imageFunctions,
            $this->constraints(),
            $this->config->titleSearchAdvancedThumbnailWidth,
            $this->config->titleSearchAdvancedThumbnailHeight
        );
    }

    /**
     * Advanced Search IMDb on genres, titleTypes, creditId, startDate, endDate, countryId, languageId, $keywords
     *
     * @param string $searchTerm input searchTerm to search for specific titleText
     * @param string $genres if multiple genres separate by , (Horror,Action etc)
     * @param string $types if multiple types separate by , (movie,tvSeries etc)
     * @param string $creditId works only with nameID like "0001228" (without nm) (Peter Fonda)
     * @param string $startDate search from startDate til present date, iso date ("1975-01-01")
     * @param string $endDate search from endDate and earlier, iso date ("1975-01-01")
     * @param string $countryId iso 3166 country code like "US" or "US,DE" (separate by comma)
     * @param string $languageId iso 639 Language code like "en" or "en,de" (separate by comma)
     * @param string $keywords like "sex" or "sex,drugs" (separate by comma)
     * @param string $companyId like "0185428" (without co) (single companyid is supported)
     *
     * @return array{totalFoundResults: ?int, titles: array<int, array{imdbid: ?string, originalTitle: ?string, title: ?string, year: string, movietype: ?string, runtime: ?int, rating: ?float, voteCount: ?int, metacritic: ?int, plot: ?string, imgUrl: ?string}>}
     */
    public function advancedSearch(
        string $searchTerm = '',
        string $genres = '',
        string $types = '',
        string $creditId = '',
        string $startDate = '',
        string $endDate = '',
        string $countryId = '',
        string $languageId = '',
        string $keywords = '',
        string $companyId = ''
    ): array {
        return $this->executor()->advancedSearch(
            $searchTerm,
            $genres,
            $types,
            $creditId,
            $startDate,
            $endDate,
            $countryId,
            $languageId,
            $keywords,
            $companyId
        );
    }
}
