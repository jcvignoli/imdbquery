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
class TitleSearchAdvanced extends MdbBase
{
    protected readonly Image $imageFunctions;
    protected readonly int $newImageWidth;
    protected readonly int $newImageHeight;
    private ?TitleSearchConstraints $constraintsComponent = null;
    private ?TitleAdvancedSearchExecutor $executorComponent = null;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->titleSearchAdvancedThumbnailWidth;
        $this->newImageHeight = $this->config->titleSearchAdvancedThumbnailHeight;
    }

    /**
     * Get the lazy-loaded search constraints builder component.
     *
     * @return TitleSearchConstraints
     */
    public function constraints(): TitleSearchConstraints
    {
        if ($this->constraintsComponent === null) {
            $this->constraintsComponent = new TitleSearchConstraints();
        }

        return $this->constraintsComponent;
    }

    /**
     * Get the lazy-loaded advanced title search executor component.
     *
     * @return TitleAdvancedSearchExecutor
     */
    public function executor(): TitleAdvancedSearchExecutor
    {
        if ($this->executorComponent === null) {
            $this->executorComponent = new TitleAdvancedSearchExecutor(
                $this->graphql,
                $this->config,
                $this->imageFunctions,
                $this->constraints(),
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->executorComponent;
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
