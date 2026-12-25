<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Lightweight client factory sharing a single Config, LoggerInterface, CacheInterface, GraphQL, and Image instance
 * across all IMDbQuery facades.
 *
 * Sharing one GraphQL instance preserves the in-memory L1 response cache and cURL keep-alive connection
 * across multiple Title, Name, search, and list calls.
 *
 * @see MdbBase
 * @see GraphQL
 */
final class ImdbClient
{
    private readonly Config $config;
    private readonly LoggerInterface $logger;
    private readonly CacheInterface $cache;
    private readonly GraphQL $graphql;
    private readonly Image $imageFunctions;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger with a custom PSR-3 logger
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache
     * @param GraphQL|null $graphql OPTIONAL override the shared GraphQL client
     * @param Image|null $imageFunctions OPTIONAL override the shared Image helper
     */
    public function __construct(
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        ?GraphQL $graphql = null,
        ?Image $imageFunctions = null
    ) {
        $this->config = $config ?? new Config();
        $this->logger = $logger ?? new NullLogger();
        $this->cache = $cache ?? new Cache($this->config, $this->logger);
        $this->graphql = $graphql ?? new GraphQL($this->cache, $this->logger, $this->config);
        $this->imageFunctions = $imageFunctions ?? new Image();
    }

    /**
     * Get the shared configuration.
     *
     * @return Config
     */
    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Get the shared PSR-3 logger.
     *
     * @return LoggerInterface
     */
    public function logger(): LoggerInterface
    {
        return $this->logger;
    }

    /**
     * Get the shared PSR-16 cache.
     *
     * @return CacheInterface
     */
    public function cache(): CacheInterface
    {
        return $this->cache;
    }

    /**
     * Get the shared GraphQL client.
     *
     * @return GraphQL
     */
    public function graphql(): GraphQL
    {
        return $this->graphql;
    }

    /**
     * Get the shared Image helper.
     *
     * @return Image
     */
    public function image(): Image
    {
        return $this->imageFunctions;
    }

    /**
     * Create a Title facade sharing this client's dependencies.
     *
     * @param string $id IMDb title ID (e.g. '0133093' or 'tt0133093')
     * @return Title
     */
    public function title(string $id): Title
    {
        return new Title($id, $this->config, $this->logger, $this->cache, $this->graphql, $this->imageFunctions);
    }

    /**
     * Create a Name facade sharing this client's dependencies.
     *
     * @param string $id IMDb name ID (e.g. '0000206' or 'nm0000206')
     * @return Name
     */
    public function name(string $id): Name
    {
        return new Name($id, $this->config, $this->logger, $this->cache, $this->graphql, $this->imageFunctions);
    }

    /**
     * Create a TitleCombined facade sharing this client's dependencies.
     *
     * @param string $id IMDb title ID
     * @return TitleCombined
     */
    public function titleCombined(string $id): TitleCombined
    {
        return new TitleCombined($id, $this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a TitleSearch facade sharing this client's dependencies.
     *
     * @return TitleSearch
     */
    public function titleSearch(): TitleSearch
    {
        return new TitleSearch($this->config, $this->logger, $this->cache, $this->graphql);
    }

    /**
     * Create a TitleSearchAdvanced facade sharing this client's dependencies.
     *
     * @return TitleSearchAdvanced
     */
    public function titleSearchAdvanced(): TitleSearchAdvanced
    {
        return new TitleSearchAdvanced($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a NameSearch facade sharing this client's dependencies.
     *
     * @return NameSearch
     */
    public function nameSearch(): NameSearch
    {
        return new NameSearch($this->config, $this->logger, $this->cache, $this->graphql);
    }

    /**
     * Create a NameSearchAdvanced facade sharing this client's dependencies.
     *
     * @return NameSearchAdvanced
     */
    public function nameSearchAdvanced(): NameSearchAdvanced
    {
        return new NameSearchAdvanced($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a KeywordSearch facade sharing this client's dependencies.
     *
     * @return KeywordSearch
     */
    public function keywordSearch(): KeywordSearch
    {
        return new KeywordSearch($this->config, $this->logger, $this->cache, $this->graphql);
    }

    /**
     * Create a Company facade sharing this client's dependencies.
     *
     * @return Company
     */
    public function company(): Company
    {
        return new Company($this->config, $this->logger, $this->cache, $this->graphql);
    }

    /**
     * Create a CompanySearch facade sharing this client's dependencies.
     *
     * @return CompanySearch
     */
    public function companySearch(): CompanySearch
    {
        return new CompanySearch($this->config, $this->logger, $this->cache, $this->graphql);
    }

    /**
     * Create a Calendar facade sharing this client's dependencies.
     *
     * @return Calendar
     */
    public function calendar(): Calendar
    {
        return new Calendar($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a Chart facade sharing this client's dependencies.
     *
     * @return Chart
     */
    public function chart(): Chart
    {
        return new Chart($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a Trailers facade sharing this client's dependencies.
     *
     * @return Trailers
     */
    public function trailers(): Trailers
    {
        return new Trailers($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a News facade sharing this client's dependencies.
     *
     * @return News
     */
    public function news(): News
    {
        return new News($this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }

    /**
     * Create a User facade sharing this client's dependencies.
     *
     * @param string $id IMDb user ID
     * @return User
     */
    public function user(string $id): User
    {
        return new User($id, $this->config, $this->logger, $this->cache, $this->imageFunctions, $this->graphql);
    }
}
