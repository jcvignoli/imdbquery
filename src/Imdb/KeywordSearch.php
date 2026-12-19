<?php

/**
 * imdbGraphQLPHP
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

/**
 * Keyword Search Class
 */
class KeywordSearch extends MdbBase
{
    /**
     * Search IMDb for titles matching $keywords
     * @param string $keywords input keywords, ("nihilism" or "sex drugs")
     *
     * @phpstan-return array<string, array{
     *     keywordId: string|null,
     *     totalTitles: int|null
     * }>|array{}
     */
    public function searchKeyword(string $keywords): array
    {
        $results = array();

        // check if $keywords is empty, return empty array
        if (empty(trim($keywords))) {
            return $results;
        }
        $inputKeywords = '"' . trim($keywords) . '"';
        $amount = $this->config->keywordSearchAmount;

        $query = <<<EOF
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
        $data = $this->graphql->query($query, "SearchKeyword");
        if (!isset($data->mainSearch)) {
            return $results;
        }
        if (
            isset($data->mainSearch->edges) &&
            is_array($data->mainSearch->edges) &&
            count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $edge) {
                $keywordText = isset($edge->node->entity->text->text) ?
                                    $edge->node->entity->text->text : null;
                if ($keywordText === null || $keywordText === '') {
                    continue;
                }
                $keywordText = lcfirst(str_replace(' ', '', ucwords($keywordText, ' ')));
                $rawKwId = $edge->node->entity->id ?? null;
                $results[$keywordText] = array(
                    'keywordId' => is_string($rawKwId) ?
                                        str_replace('kw', '', $rawKwId) : null,
                    'totalTitles' => isset($edge->node->entity->titles->total) ?
                                        $edge->node->entity->titles->total : null
                );
            }
        }
        return $results;
    }
}
