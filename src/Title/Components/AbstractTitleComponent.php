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
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     */
    public function __construct(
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
     * @return list<\stdClass> List of edge objects
     */
    protected function graphQlGetAll(string $queryName, string $propertyName, string $query, string $filter = ''): array
    {
        return $this->graphql->paginate(
            function (?string $cursor) use ($queryName, $propertyName, $query, $filter): array {
                $after = $cursor !== null && $cursor !== '' ? ', after: "' . $cursor . '"' : '';
                return [
                    'query' => TitleQueries::buildGraphQlAllQuery($queryName, $propertyName, $query, $filter, $after),
                    'variables' => ['id' => "tt{$this->imdbID}"],
                ];
            },
            static function (\stdClass $data) use ($propertyName): ?\stdClass {
                $titleVars = isset($data->title) && is_object($data->title) ? get_object_vars($data->title) : [];
                $propData = $titleVars[$propertyName] ?? null;
                return $propData instanceof \stdClass ? $propData : null;
            },
            $queryName
        );
    }
}
