<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Company\Components\CompanySearchExecutor;

/**
 * Company Search Class
 *
 * @phpstan-type CompanySearchResult list<array{
 *     id: string,
 *     name: string,
 *     country: string,
 *     type: string
 * }>
 */
class CompanySearch extends MdbBase
{
    private ?CompanySearchExecutor $executorComponent = null;

    /**
     * Get the lazy-loaded company search executor component.
     *
     * @return CompanySearchExecutor
     */
    public function executor(): CompanySearchExecutor
    {
        if ($this->executorComponent === null) {
            $this->executorComponent = new CompanySearchExecutor(
                $this->graphql,
                $this->config
            );
        }

        return $this->executorComponent;
    }

    /**
     * Search IMDb for companies matching input search string
     * @param string $company input company, ("warner brothers")
     * The results can be used as input for advancedTitleSearch class to get titles based on this company
     * Or the results can be used as input for Company class to get company info
     *
     * @return CompanySearchResult
     */
    public function searchCompany(string $company): array
    {
        return $this->executor()->searchCompany($company);
    }
}
