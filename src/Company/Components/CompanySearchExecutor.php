<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Company\Components;

use Imdb\Company\CompanyHydrator;
use Imdb\Company\CompanyQueries;
use Imdb\Config;
use Imdb\GraphQL;

/**
 * Executes Company search queries and hydrates matching company entries.
 *
 * @see \Imdb\CompanySearch
 * @phpstan-import-type CompanySearchResult from \Imdb\CompanySearch
 */
final class CompanySearchExecutor
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config
    ) {
    }

    /**
     * Search IMDb for companies matching input search string.
     *
     * @param string $company Input company search string (e.g. "warner brothers")
     * @return CompanySearchResult
     */
    public function searchCompany(string $company): array
    {
        if (trim($company) === '') {
            return [];
        }

        $amount = $this->config->companySearchAmount;
        $query = CompanyQueries::buildCompanySearchQuery($amount, $company);
        $data = $this->graphql->query($query, 'CompanySearch');
        if (
            !isset($data->mainSearch->edges) ||
            !is_array($data->mainSearch->edges) ||
            count($data->mainSearch->edges) === 0
        ) {
            return [];
        }

        return CompanyHydrator::hydrateCompanySearchEdges($data->mainSearch->edges);
    }
}
