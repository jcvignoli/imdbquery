<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Name\Components\NameSearchExecutor;

/**
 * Search for names on IMDb
 *
 * @phpstan-type SearchArray list<array{id: string, name: string|null, knownFor: array{title: mixed, titleYear: mixed}|null, primaryProfession: string|null, nameSearchObject: \Imdb\Name}>
 */
class NameSearch extends MdbBase
{
    private ?NameSearchExecutor $executorComponent = null;

    /**
     * Get the lazy-loaded name search executor component.
     *
     * @return NameSearchExecutor
     */
    public function executor(): NameSearchExecutor
    {
        if ($this->executorComponent === null) {
            $this->executorComponent = new NameSearchExecutor(
                $this->graphql,
                $this->config,
                $this->logger,
                $this->cache
            );
        }

        return $this->executorComponent;
    }

    /**
     * Search IMDb for names matching $searchTerms
     * @param string $searchTerms
     * @return list<array<string, string|list<string>|null|\Imdb\Name>>
     * @phpstan-return SearchArray
     */
    public function search(string $searchTerms): array
    {
        return $this->executor()->search($searchTerms);
    }
}
