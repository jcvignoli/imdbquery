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
use Imdb\Name\NameHydrator;
use Imdb\Name\NameQueries;

/**
 * Executes advanced Name search queries and hydrates matching results.
 *
 * @see \Imdb\NameSearchAdvanced
 */
final class NameAdvancedSearchExecutor
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param Image $imageFunctions Image URL helper
     * @param NameSearchConstraints $constraints Search constraints builder
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly Image $imageFunctions,
        protected readonly NameSearchConstraints $constraints
    ) {
    }

    /**
     * Execute an advanced name search query.
     *
     * @param string $searchTerm Search term for person name
     * @param string $birthDay Month-day ISO string ('--11-19' or '11-19')
     * @param string $birthDateRangeStart Start ISO date ('1975-01-01')
     * @param string $birthDateRangeEnd End ISO date ('1995-01-01')
     * @param string $deathDateRangeStart Start ISO date ('1975-01-01')
     * @param string $deathDateRangeEnd End ISO date ('1995-01-01')
     * @param string $birthPlace Birth place search term
     * @return array{
     *     totalFoundResults: int|null,
     *     names: list<array{
     *         imdbid: string,
     *         name: string|null,
     *         bio: string|null,
     *         professions: list<string>,
     *         knownFor: list<array{
     *             titleId: string,
     *             title: string|null,
     *             year: int|null,
     *             endYear: int|null
     *         }>,
     *         imgUrl: string|null
     *     }>
     * }|array{}
     */
    public function advancedNameSearch(
        string $searchTerm = '',
        string $birthDay = '',
        string $birthDateRangeStart = '',
        string $birthDateRangeEnd = '',
        string $deathDateRangeStart = '',
        string $deathDateRangeEnd = '',
        string $birthPlace = ''
    ): array {
        $results = [];
        $names = [];
        $constraints = $this->constraints->build(
            $searchTerm,
            $birthDay,
            $birthDateRangeStart,
            $birthDateRangeEnd,
            $deathDateRangeStart,
            $deathDateRangeEnd,
            $birthPlace
        );
        if ($constraints === '') {
            return $results;
        }

        $amount = $this->config->nameSearchAdvancedAmount;
        $sortBy = $this->config->nameSortBy;
        $sortOrder = $this->config->nameSortOrder;

        $query = NameQueries::buildAdvancedNameSearchQuery($amount, $sortBy, $sortOrder, $constraints);
        $data = $this->graphql->query($query, 'AdvancedNameSearch');
        if (!isset($data->advancedNameSearch)) {
            return $results;
        }

        $newImageWidth = $this->config->nameSearchAdvancedThumbnailWidth;
        $newImageHeight = $this->config->nameSearchAdvancedThumbnailHeight;

        if (
            isset($data->advancedNameSearch->edges) &&
            is_array($data->advancedNameSearch->edges) &&
            count($data->advancedNameSearch->edges) > 0
        ) {
            foreach ($data->advancedNameSearch->edges as $edge) {
                $names[] = NameHydrator::hydrateAdvancedSearchEdge(
                    $edge,
                    $this->imageFunctions,
                    $newImageWidth,
                    $newImageHeight
                );
            }
        }
        if ($names !== []) {
            $rawTotal = $data->advancedNameSearch->total ?? null;
            $results = [
                'totalFoundResults' => is_int($rawTotal) ? $rawTotal : null,
                'names' => $names
            ];
        }
        return $results;
    }
}
