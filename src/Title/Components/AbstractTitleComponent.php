<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Support\AbstractGraphQlComponent;
use Imdb\Title\TitleQueries;

/**
 * Base class for Title domain components providing shared GraphQL, config, logging, and image collaborators.
 *
 * @see \Imdb\Title
 */
abstract class AbstractTitleComponent extends AbstractGraphQlComponent
{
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
        return $this->paginateEntityField(
            function (?string $cursor) use ($queryName, $propertyName, $query, $filter): array {
                $after = $cursor !== null && $cursor !== '' ? ', after: "' . $cursor . '"' : '';
                return [
                    'query' => TitleQueries::buildGraphQlAllQuery($queryName, $propertyName, $query, $filter, $after),
                    'variables' => ['id' => "tt{$this->imdbID}"],
                ];
            },
            'title',
            $propertyName,
            $queryName
        );
    }
}
