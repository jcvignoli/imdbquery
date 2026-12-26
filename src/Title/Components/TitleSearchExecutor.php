<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Config;
use Imdb\Enum\TitleType;
use Imdb\GraphQL;
use Imdb\Support\ValueHelper;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Title search query executor component.
 *
 * @see \Imdb\TitleSearch
 * @phpstan-import-type SearchArray from \Imdb\TitleSearch
 */
final class TitleSearchExecutor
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
     * Search IMDb for titles matching $searchTerms.
     *
     * @param string $searchTerms Search query string
     * @param TitleType|array<int, TitleType|string>|string|null $types Input search types like TitleType::MOVIE, [TitleType::MOVIE, TitleType::TV], "MOVIE", or "MOVIE,TV"
     * @param string $startDate Search from startDate til present date, iso date ("1975-01-01")
     * @param string $endDate Search from endDate and earlier, iso date ("1975-01-01")
     * @return list<array<string, string|null|Title>>
     * @phpstan-return SearchArray
     * @throws \InvalidArgumentException When any provided title type is invalid
     */
    public function search(string $searchTerms, TitleType|array|string|null $types = null, string $startDate = '', string $endDate = ''): array
    {
        $normalizedTypes = TitleType::normalizeList($types);
        $amount = $this->config->titleSearchAmount;
        $results = [];
        $inputReleaseDates = $this->checkReleaseDates($startDate, $endDate);

        if (trim($searchTerms) === '' || $inputReleaseDates === false) {
            return $results;
        }

        $startDateVal = $inputReleaseDates['startDate'];
        $endDateVal = $inputReleaseDates['endDate'];

        $query = TitleQueries::buildMainSearchQuery(
            $amount,
            $searchTerms,
            $normalizedTypes,
            $startDateVal,
            $endDateVal
        );
        $data = $this->graphql->query($query, "Search");
        if (!isset($data->mainSearch)) {
            return $results;
        }
        if (
            isset($data->mainSearch->edges) &&
            is_array($data->mainSearch->edges) &&
            count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $edge) {
                $hydrated = TitleHydrator::hydrateTitleSearchEdge($edge);
                $return = Title::fromSearchResult(
                    $hydrated['imdbid'],
                    $hydrated['title'],
                    $hydrated['year'],
                    $hydrated['movietype'],
                    $this->config,
                    $this->logger,
                    $this->cache,
                    $this->graphql
                );
                $results[] = [
                    'imdbid' => $hydrated['imdbid'],
                    'title' => $hydrated['title'],
                    'originalTitle' => $hydrated['originalTitle'],
                    'year' => $hydrated['year'],
                    'movietype' => $hydrated['movietype'],
                    'titleSearchObject' => $return
                ];
            }
        }
        return $results;
    }

    /**
     * Check if provided date is valid Y-m-d format.
     *
     * @param string $date Input date
     * @return bool
     */
    private function validateDate(string $date): bool
    {
        return ValueHelper::isValidIsoDate($date);
    }

    /**
     * Check if input dates are valid and format GraphQL date range arguments.
     *
     * @param string $startDate ISO date string ('1975-01-01')
     * @param string $endDate ISO date string ('1975-01-01')
     * @return array<string, string>|false
     */
    private function checkReleaseDates(string $startDate, string $endDate): array|false
    {
        if (trim($startDate) === '' && trim($endDate) === '') {
            return [
                'startDate' => "null",
                'endDate' => "null"
            ];
        }
        if (trim($startDate) !== '' && trim($endDate) !== '') {
            if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                return [
                    'startDate' => '"' . trim($startDate) . '"',
                    'endDate' => '"' . trim($endDate) . '"'
                ];
            }
            return false;
        }
        if (trim($startDate) !== '') {
            if ($this->validateDate($startDate) !== false) {
                return [
                    'startDate' => '"' . trim($startDate) . '"',
                    'endDate' => "null"
                ];
            }
            return false;
        }
        if ($this->validateDate($endDate) !== false) {
            return [
                'startDate' => "null",
                'endDate' => '"' . trim($endDate) . '"'
            ];
        }
        return false;
    }
}
