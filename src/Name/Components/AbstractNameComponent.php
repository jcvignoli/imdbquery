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
     * @param string $imdbID 7-digit IMDb name identifier (without 'nm' prefix)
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
     * Get all edges of a field on the GraphQL Name type.
     *
     * @param string $queryName The cached query name
     * @param string $fieldName The field on name to retrieve
     * @param string $nodeQuery GraphQL query fragment inside node { }
     * @param string $filter Optional extra GraphQL query filters
     * @return list<\stdClass> List of edge objects
     */
    protected function graphQlGetAll(
        string $queryName,
        string $fieldName,
        string $nodeQuery,
        string $filter = ''
    ): array {
        $fullQuery = NameQueries::buildGraphQlAllQuery($queryName, $fieldName, $nodeQuery, $filter);

        return $this->graphql->paginate(
            fn (?string $cursor): array => [
                'query' => $fullQuery,
                'variables' => ['id' => "nm{$this->imdbID}", 'after' => $cursor],
            ],
            static function (\stdClass $data) use ($fieldName): ?\stdClass {
                $nameVars = isset($data->name) && is_object($data->name) ? get_object_vars($data->name) : [];
                $field = $nameVars[$fieldName] ?? null;
                return $field instanceof \stdClass ? $field : null;
            },
            $queryName
        );
    }
}
