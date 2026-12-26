<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Support;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Psr\Log\LoggerInterface;

/**
 * Shared base class for Title and Name domain components providing collaborators
 * and common paginated GraphQL field extraction.
 *
 * @see \Imdb\Title\Components\AbstractTitleComponent
 * @see \Imdb\Name\Components\AbstractNameComponent
 */
abstract class AbstractGraphQlComponent
{
    /**
     * @param string $imdbID 7-digit IMDb entity identifier (without 'tt'/'nm' prefix)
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
     * Execute a paginated GraphQL query for a connection field on a root entity object.
     *
     * @param callable(?string): array{query: string, variables: array<string, mixed>} $requestBuilder
     * @param string $rootField Root GraphQL field name (e.g. 'title' or 'name')
     * @param string $fieldName Connection field name on the root object
     * @param string $queryName GraphQL operation/cache name
     * @return list<\stdClass> List of edge objects
     */
    protected function paginateEntityField(
        callable $requestBuilder,
        string $rootField,
        string $fieldName,
        string $queryName
    ): array {
        return $this->graphql->paginate(
            $requestBuilder,
            static function (\stdClass $data) use ($rootField, $fieldName): ?\stdClass {
                $dataVars = get_object_vars($data);
                $rootObject = $dataVars[$rootField] ?? null;
                if (!$rootObject instanceof \stdClass) {
                    return null;
                }

                $rootVars = get_object_vars($rootObject);
                $field = $rootVars[$fieldName] ?? null;
                return $field instanceof \stdClass ? $field : null;
            },
            $queryName
        );
    }
}
