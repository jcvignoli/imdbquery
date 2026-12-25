<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Name;
use Imdb\Name\NameHydrator;
use Imdb\Name\NameQueries;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Executes Name search queries and hydrates matching Name objects.
 *
 * @see \Imdb\NameSearch
 * @phpstan-import-type SearchArray from \Imdb\NameSearch
 */
final class NameSearchExecutor
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param CacheInterface $cache PSR-16 cache
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly LoggerInterface $logger,
        protected readonly CacheInterface $cache
    ) {
    }

    /**
     * Search IMDb for names matching $searchTerms.
     *
     * @param string $searchTerms Search query
     * @return list<array<string, string|list<string>|null|\Imdb\Name>>
     * @phpstan-return SearchArray
     */
    public function search(string $searchTerms): array
    {
        $amount = $this->config->nameSearchAmount;
        $results = [];
        $query = NameQueries::buildNameSearchQuery($amount, $searchTerms);
        $data = $this->graphql->query($query, 'Search');
        if (!isset($data->mainSearch)) {
            return $results;
        }
        if (
            isset($data->mainSearch->edges) &&
            is_array($data->mainSearch->edges) &&
            count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $edge) {
                $hydrated = NameHydrator::hydrateNameSearchEdge($edge);
                $return = Name::fromSearchResult(
                    $hydrated['id'],
                    $hydrated['name'],
                    $this->config,
                    $this->logger,
                    $this->cache,
                    $this->graphql
                );
                $results[] = [
                    'id' => $hydrated['id'],
                    'name' => $hydrated['name'],
                    'knownFor' => $hydrated['knownFor'],
                    'primaryProfession' => $hydrated['primaryProfession'],
                    'nameSearchObject' => $return
                ];
            }
        }
        return $results;
    }
}
