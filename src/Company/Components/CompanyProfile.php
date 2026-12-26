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
use Imdb\Dto\CompanyProfile as CompanyProfileDto;
use Imdb\GraphQL;

/**
 * Fetches and hydrates IMDb company profile details.
 *
 * @see \Imdb\Company
 * @phpstan-import-type CompanyInfoResult from \Imdb\Company
 */
final class CompanyProfile
{
    /**
     * @param GraphQL $graphql GraphQL client
     */
    public function __construct(protected readonly GraphQL $graphql)
    {
    }

    /**
     * Get all info about a specific company (only freely available info).
     *
     * @param string $companyId IMDb company ID (e.g. 'co0002663')
     * @return CompanyInfoResult|array{}
     */
    public function companyInfo(string $companyId): array
    {
        $query = CompanyQueries::buildCompanyInfoQuery($companyId);
        $data = $this->graphql->query($query, 'Company');
        if (!isset($data->company) || !is_object($data->company)) {
            return [];
        }

        return CompanyHydrator::hydrateCompanyInfo($data->company);
    }

    /**
     * Get all info about a specific company as an immutable CompanyProfile DTO.
     *
     * @param string $companyId IMDb company ID (e.g. 'co0002663')
     * @return CompanyProfileDto|null
     */
    public function companyInfoDto(string $companyId): ?CompanyProfileDto
    {
        $query = CompanyQueries::buildCompanyInfoQuery($companyId);
        $data = $this->graphql->query($query, 'Company');
        if (!isset($data->company) || !is_object($data->company)) {
            return null;
        }

        return CompanyHydrator::hydrateCompanyInfoDto($data->company);
    }
}
