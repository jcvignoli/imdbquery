<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Keyword\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Keyword\KeywordHydrator;
use Imdb\Keyword\KeywordQueries;

/**
 * Executes Keyword search queries and hydrates matching keyword entries.
 *
 * @see \Imdb\KeywordSearch
 * @phpstan-import-type KeywordSearchResult from \Imdb\KeywordSearch
 */
final class KeywordSearchExecutor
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
     * Search IMDb for keywords matching $keywords.
     *
     * @param string $keywords Input keywords (e.g. "nihilism" or "sex drugs")
     * @return KeywordSearchResult
     */
    public function searchKeyword(string $keywords): array
    {
        if (trim($keywords) === '') {
            return [];
        }

        $amount = $this->config->keywordSearchAmount;
        $query = KeywordQueries::buildKeywordSearchQuery($amount, $keywords);
        $data = $this->graphql->query($query, 'SearchKeyword');
        if (
            !isset($data->mainSearch->edges) ||
            !is_array($data->mainSearch->edges) ||
            count($data->mainSearch->edges) === 0
        ) {
            return [];
        }

        return KeywordHydrator::hydrateKeywordSearchEdges($data->mainSearch->edges);
    }
}
