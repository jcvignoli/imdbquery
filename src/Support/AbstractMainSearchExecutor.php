<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Support;

use Imdb\Config;
use Imdb\GraphQL;

/**
 * Shared base class for mainSearch-backed search executors (CompanySearchExecutor, KeywordSearchExecutor).
 *
 * @see \Imdb\Company\Components\CompanySearchExecutor
 * @see \Imdb\Keyword\Components\KeywordSearchExecutor
 */
abstract class AbstractMainSearchExecutor
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config
    ) {
    }

    /**
     * Execute a mainSearch GraphQL query and return non-empty edges, or an empty list
     * when the search input is blank or no edges are present.
     *
     * @param string $searchInput Raw user search string
     * @param callable(): string $queryBuilder Callback returning the GraphQL query string
     * @param string $queryName GraphQL operation/cache name
     * @return list<mixed> List of mainSearch edge objects
     */
    protected function fetchMainSearchEdges(
        string $searchInput,
        callable $queryBuilder,
        string $queryName
    ): array {
        if (trim($searchInput) === '') {
            return [];
        }

        $data = $this->graphql->query($queryBuilder(), $queryName);
        if (
            !isset($data->mainSearch->edges) ||
            !is_array($data->mainSearch->edges) ||
            count($data->mainSearch->edges) === 0
        ) {
            return [];
        }

        return array_values($data->mainSearch->edges);
    }
}
