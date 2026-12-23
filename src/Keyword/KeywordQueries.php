<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Keyword;

/**
 * GraphQL query builders for the IMDb KeywordSearch domain.
 *
 * @see \Imdb\KeywordSearch
 */
final class KeywordQueries
{
    /**
     * Build the GraphQL query for searching keywords by term.
     *
     * @param int $amount Maximum number of search results to request
     * @param string $keywords Keyword search term
     * @return string
     */
    public static function buildKeywordSearchQuery(int $amount, string $keywords): string
    {
        $inputKeywords = '"' . trim($keywords) . '"';

        return <<<EOF
query SearchKeyword {
  mainSearch(
    first: $amount
    options: {
      searchTerm: $inputKeywords
      type: KEYWORD
      includeAdult: true
    }
  ) {
    edges {
      node {
        entity {
          ... on Keyword {
            id
            text {
              text
            }
            titles(first: 9999) {
              total
            }
          }
        }
      }
    }
  }
}
EOF;
    }
}
