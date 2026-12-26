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
use Imdb\Support\AbstractMainSearchExecutor;

/**
 * Executes Company search queries and hydrates matching company entries.
 *
 * @see \Imdb\CompanySearch
 * @phpstan-import-type CompanySearchResult from \Imdb\CompanySearch
 */
final class CompanySearchExecutor extends AbstractMainSearchExecutor
{
    /**
     * Search IMDb for companies matching input search string.
     *
     * @param string $company Input company search string (e.g. "warner brothers")
     * @return CompanySearchResult
     */
    public function searchCompany(string $company): array
    {
        $edges = $this->fetchMainSearchEdges(
            $company,
            fn (): string => CompanyQueries::buildCompanySearchQuery($this->config->companySearchAmount, $company),
            'CompanySearch'
        );

        if (count($edges) === 0) {
            return [];
        }

        return CompanyHydrator::hydrateCompanySearchEdges($edges);
    }
}
