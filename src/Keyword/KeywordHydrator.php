<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Keyword;

/**
 * Pure static hydration helpers for KeywordSearch GraphQL responses.
 *
 * @see \Imdb\KeywordSearch
 * @phpstan-import-type KeywordSearchResult from \Imdb\KeywordSearch
 */
final class KeywordHydrator
{
    /**
     * Hydrate GraphQL mainSearch edges into KeywordSearch result items keyed by camelCased keyword text.
     *
     * @param array<mixed> $edges Raw GraphQL edges array
     * @return KeywordSearchResult
     */
    public static function hydrateKeywordSearchEdges(array $edges): array
    {
        $results = [];
        foreach ($edges as $edge) {
            if (!is_object($edge)) {
                continue;
            }

            $keywordText = isset($edge->node->entity->text->text) && is_string($edge->node->entity->text->text)
                ? $edge->node->entity->text->text
                : null;
            if ($keywordText === null || $keywordText === '') {
                continue;
            }

            $keywordKey = lcfirst(str_replace(' ', '', ucwords($keywordText, ' ')));
            $rawKeywordId = $edge->node->entity->id ?? null;
            $totalTitles = isset($edge->node->entity->titles->total) && is_int($edge->node->entity->titles->total)
                ? $edge->node->entity->titles->total
                : null;

            $results[$keywordKey] = [
                'keywordId' => is_string($rawKeywordId) ? str_replace('kw', '', $rawKeywordId) : null,
                'totalTitles' => $totalTitles
            ];
        }

        return $results;
    }
}
