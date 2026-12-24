<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Keyword\Components\KeywordSearchExecutor;

/**
 * Keyword Search Class
 *
 * @phpstan-type KeywordSearchResult array<string, array{
 *     keywordId: string|null,
 *     totalTitles: int|null
 * }>|array{}
 */
final class KeywordSearch extends MdbBase
{
    /**
     * Get the keyword search executor component.
     *
     * @return KeywordSearchExecutor
     */
    public function executor(): KeywordSearchExecutor
    {
        return new KeywordSearchExecutor(
            $this->graphql,
            $this->config
        );
    }

    /**
     * Search IMDb for titles matching $keywords
     * @param string $keywords input keywords, ("nihilism" or "sex drugs")
     *
     * @phpstan-return KeywordSearchResult
     */
    public function searchKeyword(string $keywords): array
    {
        return $this->executor()->searchKeyword($keywords);
    }
}
