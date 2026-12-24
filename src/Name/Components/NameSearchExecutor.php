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
                $creditKnownFor = [
                    'title' => $edge->node->entity->knownFor->edges[0]->node->credit->title->titleText->text ?? null,
                    'titleYear' => $edge->node->entity->knownFor->edges[0]->node->credit->title->releaseYear->year ?? null
                ];
                $id = NameHydrator::stripPrefix($edge->node->entity->id ?? null, 'nm');
                $name = isset($edge->node->entity->nameText->text) && is_string($edge->node->entity->nameText->text) ?
                    $edge->node->entity->nameText->text : null;
                $primaryProfession = isset($edge->node->entity->primaryProfessions[0]->category->text) && is_string($edge->node->entity->primaryProfessions[0]->category->text) ?
                    $edge->node->entity->primaryProfessions[0]->category->text : null;
                $return = Name::fromSearchResult(
                    $id,
                    $name,
                    $this->config,
                    $this->logger,
                    $this->cache
                );
                $results[] = [
                    'id' => $id,
                    'name' => $name,
                    'knownFor' => $creditKnownFor,
                    'primaryProfession' => $primaryProfession,
                    'nameSearchObject' => $return
                ];
            }
        }
        return $results;
    }
}
