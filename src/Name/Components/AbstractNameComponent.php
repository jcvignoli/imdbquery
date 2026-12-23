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
use Imdb\Image;
use Imdb\Name;
use Imdb\Name\NameQueries;
use Psr\Log\LoggerInterface;

/**
 * Base class for Name domain components providing shared GraphQL, config, logging, and image collaborators.
 *
 * @see \Imdb\Name
 */
abstract class AbstractNameComponent
{
    /**
     * @param Name $person Owning Name instance
     * @param string $imdbID 7-digit IMDb name identifier (without 'nm' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     */
    public function __construct(
        protected readonly Name $person,
        protected readonly string $imdbID,
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly LoggerInterface $logger,
        protected readonly Image $imageFunctions
    ) {
    }

    /**
     * Get all edges of a field on the GraphQL Name type.
     *
     * @param string $queryName The cached query name
     * @param string $fieldName The field on name to retrieve
     * @param string $nodeQuery GraphQL query fragment inside node { }
     * @param string $filter Optional extra GraphQL query filters
     * @return \stdClass[] List of edge objects
     */
    protected function graphQlGetAll(
        string $queryName,
        string $fieldName,
        string $nodeQuery,
        string $filter = ''
    ): array {
        $fullQuery = NameQueries::buildGraphQlAllQuery($queryName, $fieldName, $nodeQuery, $filter);

        // Results are paginated, so loop until we've got all the data
        $endCursor = null;
        $hasNextPage = true;
        $edges = [];
        while ($hasNextPage) {
            $data = $this->graphql->query($fullQuery, $queryName, ['id' => "nm$this->imdbID", 'after' => $endCursor]);

            if (isset($data->name) && is_object($data->name)) {
                $nameVars = get_object_vars($data->name);
                if (isset($nameVars[$fieldName]) && is_object($nameVars[$fieldName])) {
                    $field = $nameVars[$fieldName];
                    if (isset($field->edges) && is_array($field->edges)) {
                        foreach ($field->edges as $edge) {
                            if ($edge instanceof \stdClass) {
                                $edges[] = $edge;
                            }
                        }
                    }
                    $hasNextPage = isset($field->pageInfo->hasNextPage) && $field->pageInfo->hasNextPage === true;
                    $endCursor = $field->pageInfo->endCursor ?? null;
                    continue;
                }
            }

            $hasNextPage = false;
        }
        return $edges;
    }

    /**
     * Log a debug scalar message when debug mode is enabled.
     *
     * @param string $scalar Debug message
     * @return void
     */
    protected function debugScalar(string $scalar): void
    {
        if ($this->config->debug) {
            $this->logger->debug($scalar);
        }
    }
}
