<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use Imdb\Name\NameQueries;
use Imdb\Support\AbstractGraphQlComponent;

/**
 * Base class for Name domain components providing shared GraphQL, config, logging, and image collaborators.
 *
 * @see \Imdb\Name
 */
abstract class AbstractNameComponent extends AbstractGraphQlComponent
{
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

        return $this->paginateEntityField(
            fn (?string $cursor): array => [
                'query' => $fullQuery,
                'variables' => ['id' => "nm{$this->imdbID}", 'after' => $cursor],
            ],
            'name',
            $fieldName,
            $queryName
        );
    }
}
