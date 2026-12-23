<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Company\Components\CompanyProfile;

/**
 * Obtains information about Company
 * This info is only available for imdbPro users but throught GraphQL it is freely available!
 *
 * @phpstan-type CompanyInfoResult array{
 *      id: string|null,
 *      name: string|null,
 *      country: string|null,
 *      meterRanking: array{
 *          currentRank: int|null,
 *          changeDirection: 'UP'|'DOWN'|'FLAT'|'SAME'|null,
 *          difference: int|null
 *      }|null,
 *      type: list<string>,
 *      keyStaff: list<array{
 *          id: string|null,
 *          name: string|null,
 *          employments: list<array{
 *              employmentTitle: string|null,
 *              occupation: string|null,
 *              branch: string|null
 *          }>
 *      }>,
 *      knownFor: list<array{
 *          id: string|null,
 *          name: string|null,
 *          jobs: list<array{
 *              category: string|null,
 *              job: string|null
 *          }>,
 *          countries: list<string>,
 *          year: int|null,
 *          endYear: int|null
 *      }>,
 *      affiliations: list<array{
 *          companyName: string|null,
 *          description: string|null
 *      }>
 * }
 */
class Company extends MdbBase
{
    private ?CompanyProfile $profileComponent = null;

    /**
     * Get the lazy-loaded company profile component.
     *
     * @return CompanyProfile
     */
    public function profile(): CompanyProfile
    {
        if ($this->profileComponent === null) {
            $this->profileComponent = new CompanyProfile($this->graphql);
        }

        return $this->profileComponent;
    }

    /**
     * Get all info about a specific company (only freely available info)
     * PrimaryImage and bio is available but returns always null so those are not included.
     *
     * @param string $companyId IMDb company ID (e.g. 'co0002663')
     * @return CompanyInfoResult|array{}
     */
    public function companyInfo(string $companyId): array
    {
        return $this->profile()->companyInfo($companyId);
    }
}
