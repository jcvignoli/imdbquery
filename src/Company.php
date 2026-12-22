<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

/**
 * Obtains information about Company
 * This info is only available for imdbPro users but throught GraphQL it is freely available!
 */
class Company extends MdbBase
{
    /**
     * Get all info about a specific company (only freely available info)
     * PrimaryImage and bio is available but returns always null so those are not included.
     * @return array{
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
     * }|array{}
     */
    public function companyInfo(string $companyId): array
    {
        $companyResults = array();
        $query = <<<EOF
query Company {
  company(id: "$companyId") {
    id
    companyText {
      text
    }
    country {
      text
    }
    companyTypes {
      text
    }
    keyStaff(first: 9999) {
      edges {
        node {
          name {
            id
            nameText {
              text
            }
          }
          summary {
            employment(limit: 9999) {
              title {
                text
              }
              branch {
                text
              }
              occupation {
                text
              }
            }
          }
        }
      }
    }
    knownForTitles(first: 9999) {
      edges {
        node {
          title {
            id
            titleText {
              text
            }
          }
          summary {
            countries {
              text
            }
            jobs {
              category {
                text
              }
              job {
                text
              }
            }
            yearRange {
              year
              endYear
            }
          }
        }
      }
    }
    affiliations(first: 9999) {
      edges {
        node {
          company {
            companyText {
              text
            }
          }
          text
        }
      }
    }
    meterRanking {
      currentRank
      rankChange {
        changeDirection
        difference
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "Company");
        if (!isset($data->company)) {
            return $companyResults;
        }
        //CompanyTypes
        $companyTypes = array();
        if (isset($data->company->companyTypes) && is_array($data->company->companyTypes)) {
            foreach ($data->company->companyTypes as $companyType) {
                if (isset($companyType->text) && $companyType->text !== '') {
                    $companyTypes[] = $companyType->text;
                }
            }
        }

        // KeyStaff
        $keyStaff = array();
        if (isset($data->company->keyStaff->edges) && is_array($data->company->keyStaff->edges)) {
            foreach ($data->company->keyStaff->edges as $staff) {
                // Employments
                $employments = array();
                if (isset($staff->node->summary->employment) && is_array($staff->node->summary->employment)) {
                    foreach ($staff->node->summary->employment as $list) {
                        $employments[] = array(
                            'employmentTitle' => isset($list->title->text) ?
                                                       $list->title->text : null,
                            'occupation' => isset($list->occupation->text) ?
                                                  $list->occupation->text : null,
                            'branch' => isset($list->branch->text) ?
                                              $list->branch->text : null
                        );
                    }
                }
                $staffRawId = $staff->node->name->id ?? null;
                $keyStaff[] = array(
                    'id' => is_string($staffRawId) ?
                                  str_replace('nm', '', $staffRawId) : null,
                    'name' => isset($staff->node->name->nameText->text) ?
                                    $staff->node->name->nameText->text : null,
                    'employments' => $employments
                );
            }
        }

        // KnownFor
        $knownFor = array();
        if (isset($data->company->knownForTitles->edges) && is_array($data->company->knownForTitles->edges)) {
            foreach ($data->company->knownForTitles->edges as $title) {
                // Jobs
                $jobs = array();
                if (isset($title->node->summary->jobs) && is_array($title->node->summary->jobs)) {
                    foreach ($title->node->summary->jobs as $job) {
                        $jobs[] = array(
                            'category' => isset($job->category->text) ?
                                                $job->category->text : null,
                            'job' => isset($job->job->text) ?
                                           $job->job->text : null
                        );
                    }
                }

                // Countries
                $countries = array();
                if (isset($title->node->summary->countries) && is_array($title->node->summary->countries)) {
                    foreach ($title->node->summary->countries as $country) {
                        if (isset($country->text) && $country->text !== '') {
                            $countries[] = $country->text;
                        }
                    }
                }
                $titleRawId = $title->node->title->id ?? null;
                $knownFor[] = array(
                    'id' => is_string($titleRawId) ?
                                  str_replace('tt', '', $titleRawId) : null,
                    'name' => isset($title->node->title->titleText->text) ?
                                    $title->node->title->titleText->text : null,
                    'jobs' =>  $jobs,
                    'countries' => $countries,
                    'year' => isset($title->node->summary->yearRange->year) ?
                                    $title->node->summary->yearRange->year : null,
                    'endYear' => isset($title->node->summary->yearRange->endYear) ?
                                       $title->node->summary->yearRange->endYear : null
                );
            }
        }

        //Affiliations
        $affiliations = array();
        if (isset($data->company->affiliations->edges) && is_array($data->company->affiliations->edges)) {
            foreach ($data->company->affiliations->edges as $affiliation) {
                    $affiliations[] = array(
                        'companyName' => isset($affiliation->node->company->companyText->text) ?
                                               $affiliation->node->company->companyText->text : null,
                        'description' => isset($affiliation->node->text) ?
                                               $affiliation->node->text : null
                    );
            }
        }

        //MeterRanking
        $meterRanking = null;
        if (isset($data->company->meterRanking->currentRank)) {
            $meterRanking = array(
                'currentRank' => $data->company->meterRanking->currentRank,
                'changeDirection' => isset($data->company->meterRanking->rankChange->changeDirection) ?
                                           $data->company->meterRanking->rankChange->changeDirection : null,
                'difference' => isset($data->company->meterRanking->rankChange->difference) ?
                                      $data->company->meterRanking->rankChange->difference : null
            );
        }

        // Results
        $companyRawId = $data->company->id ?? null;
        $companyResults = array(
            'id' => is_string($companyRawId) ?
                          str_replace('co', '', $companyRawId) : null,
            'name' => isset($data->company->companyText->text) ?
                            $data->company->companyText->text : null,
            'country' => isset($data->company->country->text) ?
                               $data->company->country->text : null,
            'meterRanking' => $meterRanking,
            'type' => $companyTypes,
            'keyStaff' => $keyStaff,
            'knownFor' => $knownFor,
            'affiliations' => $affiliations
        );
        return $companyResults;
    }
}
