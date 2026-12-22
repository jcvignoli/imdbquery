<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;

/**
 * Base class for Title domain components providing shared GraphQL, config, logging, and image collaborators.
 *
 * @see \Imdb\Title
 */
abstract class AbstractTitleComponent
{
    /**
     * @param Title $title Owning Title instance
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     */
    public function __construct(
        protected readonly Title $title,
        protected readonly string $imdbID,
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly LoggerInterface $logger,
        protected readonly Image $imageFunctions
    ) {
    }

    /**
     * Execute a paginated GraphQL query until all edges are fetched.
     *
     * @param string $queryName GraphQL operation name
     * @param string $propertyName Field name on Title object
     * @param string $query Inner node GraphQL fragment
     * @param string $filter Optional filter argument
     * @return \stdClass[] List of edge objects
     */
    protected function graphQlGetAll(string $queryName, string $propertyName, string $query, string $filter = ''): array
    {
        $results = array();
        $after = '';
        $hasNextPage = true;
        while ($hasNextPage) {
            $gqlQuery = TitleQueries::buildGraphQlAllQuery($queryName, $propertyName, $query, $filter, $after);
            $data = $this->graphql->query($gqlQuery, $queryName, ["id" => "tt$this->imdbID"]);
            $titleVars = is_object($data->title ?? null) ? get_object_vars($data->title) : [];
            $propData = $titleVars[$propertyName] ?? null;
            if (!is_object($propData) || !isset($propData->edges) || !is_array($propData->edges)) {
                return $results;
            }
            foreach ($propData->edges as $edge) {
                $results[] = $edge;
            }
            $hasNextPage = $propData->pageInfo->hasNextPage ?? false;
            $endCursor = $propData->pageInfo->endCursor ?? '';
            if ($hasNextPage === true && is_string($endCursor) && $endCursor !== '') {
                $after = ', after: "' . $endCursor . '"';
            } else {
                $hasNextPage = false;
            }
        }
        return $results;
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
