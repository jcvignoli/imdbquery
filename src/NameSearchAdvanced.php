<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Name\Components\NameAdvancedSearchExecutor;
use Imdb\Name\Components\NameSearchConstraints;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Name Search Advanced Class for advanced searches
 */
class NameSearchAdvanced extends MdbBase
{
    protected Image $imageFunctions;
    protected int $newImageWidth;
    protected int $newImageHeight;
    private ?NameSearchConstraints $constraintsComponent = null;
    private ?NameAdvancedSearchExecutor $executorComponent = null;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->nameSearchAdvancedThumbnailWidth;
        $this->newImageHeight = $this->config->nameSearchAdvancedThumbnailHeight;
    }

    /**
     * Get the lazy-loaded search constraints builder component.
     *
     * @return NameSearchConstraints
     */
    public function constraints(): NameSearchConstraints
    {
        if ($this->constraintsComponent === null) {
            $this->constraintsComponent = new NameSearchConstraints();
        }

        return $this->constraintsComponent;
    }

    /**
     * Get the lazy-loaded advanced name search executor component.
     *
     * @return NameAdvancedSearchExecutor
     */
    public function executor(): NameAdvancedSearchExecutor
    {
        if ($this->executorComponent === null) {
            $this->executorComponent = new NameAdvancedSearchExecutor(
                $this->graphql,
                $this->config,
                $this->imageFunctions,
                $this->constraints()
            );
        }

        return $this->executorComponent;
    }

    /**
     * Advanced Name Search
     *
     * @param string $searchTerm input searchTerm to search with specific name
     *
     * @param string $birthDay like (month-day iso) "--11-19" or "11-19" (both are supported)
     *
     * @param string $birthDateRangeStart start date (iso date string) ("1975-01-01")
     * @param string $birthDateRangeEnd end date (iso date string) ("1995-01-01")
     * if both dates are provided searches within the date span ("1950-01-01" - "1980-01-01")
     *
     * @param string $deathDateRangeStart start date (iso date string) ("1975-01-01")
     * @param string  $deathDateRangeEnd end date (iso date string) ("1995-01-01")
     * if both dates are provided searches within the date span ("1950-01-01" - "1980-01-01")
     *
     * @param string $birthPlace input searchTerm to search names with specific birth places
     *
     * @return array{
     *     totalFoundResults: int|null,
     *     names: list<array{
     *         imdbid: string,
     *         name: string|null,
     *         bio: string|null,
     *         professions: list<string>,
     *         knownFor: list<array{
     *             titleId: string,
     *             title: string|null,
     *             year: int|null,
     *             endYear: int|null
     *         }>,
     *         imgUrl: string|null
     *     }>
     * }|array{}
     */
    public function advancedNameSearch(
        string $searchTerm = '',
        string $birthDay = '',
        string $birthDateRangeStart = '',
        string $birthDateRangeEnd = '',
        string $deathDateRangeStart = '',
        string $deathDateRangeEnd = '',
        string $birthPlace = ''
    ): array {
        return $this->executor()->advancedNameSearch(
            $searchTerm,
            $birthDay,
            $birthDateRangeStart,
            $birthDateRangeEnd,
            $deathDateRangeStart,
            $deathDateRangeEnd,
            $birthPlace
        );
    }
}
