<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Config;
use Imdb\GraphQL;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Accessing Movie information
 * @created by Giorgos Giagas and by Itzchak Rehberg
 * @author Georgos Giagas (2002-2004)
 * @author Izzy (2004-2009) (izzysoft AT qumran DOT org)
 * @author Tom Boothman
 * @author Ed
 * @author jcv (2026-)
 */
class MdbBase
{
    protected readonly CacheInterface $cache;
    protected readonly LoggerInterface $logger;
    protected readonly Config $config;
    protected readonly GraphQL $graphql;

    /** @var string 7 or 8 digit identifier for this person or title */
    protected string $imdbID = '';

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     * @param GraphQL|null $graphql OPTIONAL override the GraphQL client (useful for sharing L1 cache and HTTP keep-alive)
     */
    public function __construct(
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        ?GraphQL $graphql = null
    ) {
        $this->config = $config ?? new Config();
        $this->logger = $logger ?? new NullLogger();
        $this->cache = $cache ?? new Cache($this->config, $this->logger);
        $this->graphql = $graphql ?? new GraphQL($this->cache, $this->logger, $this->config);
    }

    /**
     * Retrieve the IMDB ID
     * @return string id IMDBID currently used
     */
    public function imdbid()
    {
        return $this->imdbID;
    }

    /**
     * Set and validate the IMDb ID.
     *
     * @param string $id IMDb ID (e.g. '0133093', 'tt0133093', or 'nm0000206')
     * @throws \InvalidArgumentException When the IMDb ID format is invalid
     */
    protected function setid(string $id): void
    {
        if (preg_match('/^\d{1,8}$/', $id) === 1) {
            $this->imdbID = str_pad($id, 7, '0', STR_PAD_LEFT);
        } elseif (preg_match('/^(?:nm|tt)(\d{7,8})$/', $id, $matches) === 1) {
            $this->imdbID = $matches[1];
        } else {
            $this->logger->error("[MdbBase] Invalid IMDb ID [{$id}]");
            throw new \InvalidArgumentException("Invalid IMDb ID: '{$id}'.");
        }
    }
}
