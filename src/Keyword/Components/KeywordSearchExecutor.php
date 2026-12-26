<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Keyword\Components;

use Imdb\Keyword\KeywordHydrator;
use Imdb\Keyword\KeywordQueries;
use Imdb\Support\AbstractMainSearchExecutor;

/**
 * Executes Keyword search queries and hydrates matching keyword entries.
 *
 * @see \Imdb\KeywordSearch
 * @phpstan-import-type KeywordSearchResult from \Imdb\KeywordSearch
 */
final class KeywordSearchExecutor extends AbstractMainSearchExecutor
{
    /**
     * Search IMDb for keywords matching $keywords.
     *
     * @param string $keywords Input keywords (e.g. "nihilism" or "sex drugs")
     * @return KeywordSearchResult
     */
    public function searchKeyword(string $keywords): array
    {
        $edges = $this->fetchMainSearchEdges(
            $keywords,
            fn (): string => KeywordQueries::buildKeywordSearchQuery($this->config->keywordSearchAmount, $keywords),
            'SearchKeyword'
        );

        if (count($edges) === 0) {
            return [];
        }

        return KeywordHydrator::hydrateKeywordSearchEdges($edges);
    }
}
