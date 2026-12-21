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
use Imdb\Title;
use Imdb\Title\Hydration\TitleHydrator;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Title search query executor component.
 *
 * @see \Imdb\TitleSearch
 * @phpstan-import-type SearchArray from \Imdb\TitleSearch
 */
class TitleSearchExecutor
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
     * @param string|null $types Input search types like "MOVIE" or "MOVIE,TV"
     * @param string $startDate Search from startDate til present date, iso date ("1975-01-01")
     * @param string $endDate Search from endDate and earlier, iso date ("1975-01-01")
     * @return list<array<string, string|null|Title>>
     * @phpstan-return SearchArray
     */
    public function search(string $searchTerms, ?string $types = null, string $startDate = '', string $endDate = ''): array
    {
        $amount = $this->config->titleSearchAmount;
        $results = array();
        $inputReleaseDates = $this->checkReleaseDates($startDate, $endDate);

        if (trim($searchTerms) === '' || $inputReleaseDates === false) {
            return $results;
        }

        $startDateVal = $inputReleaseDates['startDate'];
        $endDateVal = $inputReleaseDates['endDate'];

        $query = TitleQueries::buildMainSearchQuery(
            $amount,
            $searchTerms,
            $types ?? '',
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
                $yearRange = null;
                if (isset($edge->node->entity->releaseYear->year)) {
                    $yearRange .= $edge->node->entity->releaseYear->year;
                    if (isset($edge->node->entity->releaseYear->endYear)) {
                        $yearRange .= '-' . $edge->node->entity->releaseYear->endYear;
                    }
                }
                $rawId = $edge->node->entity->id ?? null;
                $id = is_string($rawId) ? TitleHydrator::cleanId($rawId, 'tt') : '';
                $title = isset($edge->node->entity->titleText->text) && is_string($edge->node->entity->titleText->text)
                    ? $edge->node->entity->titleText->text : null;
                $origTitle = isset($edge->node->entity->originalTitleText->text)
                    && is_string($edge->node->entity->originalTitleText->text)
                    ? $edge->node->entity->originalTitleText->text : null;
                $movieType = isset($edge->node->entity->titleType->text) && is_string($edge->node->entity->titleType->text)
                    ? $edge->node->entity->titleType->text : null;

                $return = Title::fromSearchResult(
                    $id,
                    $title,
                    $origTitle,
                    $yearRange,
                    $movieType,
                    $this->config,
                    $this->logger,
                    $this->cache
                );
                $results[] = array(
                    'imdbid' => $id,
                    'title' => $title,
                    'originalTitle' => $origTitle,
                    'year' => $yearRange,
                    'movietype' => $movieType,
                    'titleSearchObject' => $return
                );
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
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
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
            return array(
                'startDate' => "null",
                'endDate' => "null"
            );
        }
        if (trim($startDate) !== '' && trim($endDate) !== '') {
            if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                return array(
                    'startDate' => '"' . trim($startDate) . '"',
                    'endDate' => '"' . trim($endDate) . '"'
                );
            }
            return false;
        }
        if (trim($startDate) !== '') {
            if ($this->validateDate($startDate) !== false) {
                return array(
                    'startDate' => '"' . trim($startDate) . '"',
                    'endDate' => "null"
                );
            }
            return false;
        }
        if ($this->validateDate($endDate) !== false) {
            return array(
                'startDate' => "null",
                'endDate' => '"' . trim($endDate) . '"'
            );
        }
        return false;
    }
}
