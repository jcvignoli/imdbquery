<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Company;

use Imdb\Dto\CompanyProfile;
use Imdb\Support\ValueHelper;

/**
 * Pure static hydration helpers for Company and CompanySearch GraphQL responses.
 *
 * @see \Imdb\Company
 * @see \Imdb\CompanySearch
 * @phpstan-import-type CompanyInfoResult from \Imdb\Company
 * @phpstan-import-type CompanySearchResult from \Imdb\CompanySearch
 */
final class CompanyHydrator
{
    /**
     * Strip an IMDb ID prefix (e.g. 'co', 'nm', 'tt') if the raw ID is a string.
     *
     * @param mixed $rawId Raw ID value from GraphQL response
     * @param string $prefix Prefix to remove
     * @return string|null
     */
    public static function stripPrefix(mixed $rawId, string $prefix): ?string
    {
        return ValueHelper::stripPrefixOrNull($rawId, $prefix);
    }

    /**
     * Hydrate a GraphQL company node into the public Company::companyInfo() structure.
     *
     * @param object $company Raw GraphQL company object
     * @return CompanyInfoResult
     */
    public static function hydrateCompanyInfo(object $company): array
    {
        $companyTypes = [];
        if (isset($company->companyTypes) && is_array($company->companyTypes)) {
            foreach ($company->companyTypes as $companyType) {
                if (isset($companyType->text) && is_string($companyType->text) && $companyType->text !== '') {
                    $companyTypes[] = $companyType->text;
                }
            }
        }

        $keyStaff = [];
        if (isset($company->keyStaff->edges) && is_array($company->keyStaff->edges)) {
            foreach ($company->keyStaff->edges as $staff) {
                $employments = [];
                if (isset($staff->node->summary->employment) && is_array($staff->node->summary->employment)) {
                    foreach ($staff->node->summary->employment as $list) {
                        $employments[] = [
                            'employmentTitle' => isset($list->title->text) && is_string($list->title->text) ?
                                $list->title->text : null,
                            'occupation' => isset($list->occupation->text) && is_string($list->occupation->text) ?
                                $list->occupation->text : null,
                            'branch' => isset($list->branch->text) && is_string($list->branch->text) ?
                                $list->branch->text : null
                        ];
                    }
                }
                $keyStaff[] = [
                    'id' => self::stripPrefix($staff->node->name->id ?? null, 'nm'),
                    'name' => isset($staff->node->name->nameText->text) && is_string($staff->node->name->nameText->text) ?
                        $staff->node->name->nameText->text : null,
                    'employments' => $employments
                ];
            }
        }

        $knownFor = [];
        if (isset($company->knownForTitles->edges) && is_array($company->knownForTitles->edges)) {
            foreach ($company->knownForTitles->edges as $title) {
                $jobs = [];
                if (isset($title->node->summary->jobs) && is_array($title->node->summary->jobs)) {
                    foreach ($title->node->summary->jobs as $job) {
                        $jobs[] = [
                            'category' => isset($job->category->text) && is_string($job->category->text) ?
                                $job->category->text : null,
                            'job' => isset($job->job->text) && is_string($job->job->text) ?
                                $job->job->text : null
                        ];
                    }
                }

                $countries = [];
                if (isset($title->node->summary->countries) && is_array($title->node->summary->countries)) {
                    foreach ($title->node->summary->countries as $country) {
                        if (isset($country->text) && is_string($country->text) && $country->text !== '') {
                            $countries[] = $country->text;
                        }
                    }
                }

                $knownFor[] = [
                    'id' => self::stripPrefix($title->node->title->id ?? null, 'tt'),
                    'name' => isset($title->node->title->titleText->text) && is_string($title->node->title->titleText->text) ?
                        $title->node->title->titleText->text : null,
                    'jobs' => $jobs,
                    'countries' => $countries,
                    'year' => isset($title->node->summary->yearRange->year) && is_int($title->node->summary->yearRange->year) ?
                        $title->node->summary->yearRange->year : null,
                    'endYear' => isset($title->node->summary->yearRange->endYear) && is_int($title->node->summary->yearRange->endYear) ?
                        $title->node->summary->yearRange->endYear : null
                ];
            }
        }

        $affiliations = [];
        if (isset($company->affiliations->edges) && is_array($company->affiliations->edges)) {
            foreach ($company->affiliations->edges as $affiliation) {
                $affiliations[] = [
                    'companyName' => isset($affiliation->node->company->companyText->text) && is_string($affiliation->node->company->companyText->text) ?
                        $affiliation->node->company->companyText->text : null,
                    'description' => isset($affiliation->node->text) && is_string($affiliation->node->text) ?
                        $affiliation->node->text : null
                ];
            }
        }

        $meterRanking = null;
        if (isset($company->meterRanking->currentRank)) {
            $rawChangeDirection = $company->meterRanking->rankChange->changeDirection ?? null;
            $changeDirection = in_array($rawChangeDirection, ['UP', 'DOWN', 'FLAT', 'SAME'], true) ?
                $rawChangeDirection : null;

            $meterRanking = [
                'currentRank' => is_int($company->meterRanking->currentRank) ?
                    $company->meterRanking->currentRank : null,
                'changeDirection' => $changeDirection,
                'difference' => isset($company->meterRanking->rankChange->difference) && is_int($company->meterRanking->rankChange->difference) ?
                    $company->meterRanking->rankChange->difference : null
            ];
        }

        return [
            'id' => self::stripPrefix($company->id ?? null, 'co'),
            'name' => isset($company->companyText->text) && is_string($company->companyText->text) ?
                $company->companyText->text : null,
            'country' => isset($company->country->text) && is_string($company->country->text) ?
                $company->country->text : null,
            'meterRanking' => $meterRanking,
            'type' => $companyTypes,
            'keyStaff' => $keyStaff,
            'knownFor' => $knownFor,
            'affiliations' => $affiliations
        ];
    }

    /**
     * Hydrate a GraphQL company node into an immutable CompanyProfile DTO.
     *
     * @param object $company Raw GraphQL company object
     * @return CompanyProfile
     */
    public static function hydrateCompanyInfoDto(object $company): CompanyProfile
    {
        return CompanyProfile::fromArray(self::hydrateCompanyInfo($company));
    }

    /**
     * Hydrate GraphQL mainSearch edges into CompanySearch result items.
     *
     * @param array<mixed> $edges Raw GraphQL edges array
     * @return CompanySearchResult
     */
    public static function hydrateCompanySearchEdges(array $edges): array
    {
        $results = [];
        foreach ($edges as $edge) {
            if (!is_object($edge)) {
                continue;
            }
            $id = self::stripPrefix($edge->node->entity->id ?? null, 'co');
            $results[] = [
                'id' => $id !== null ? $id : '',
                'name' => isset($edge->node->entity->companyText->text) && is_string($edge->node->entity->companyText->text) ?
                    $edge->node->entity->companyText->text : '',
                'country' => isset($edge->node->entity->country->text) && is_string($edge->node->entity->country->text) ?
                    $edge->node->entity->country->text : '',
                'type' => isset($edge->node->entity->companyTypes[0]->text) && is_string($edge->node->entity->companyTypes[0]->text) ?
                    $edge->node->entity->companyTypes[0]->text : ''
            ];
        }

        return $results;
    }
}
