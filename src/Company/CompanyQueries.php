<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Company;

/**
 * GraphQL query builders for IMDb Company and CompanySearch domains.
 *
 * @see \Imdb\Company
 * @see \Imdb\CompanySearch
 */
final class CompanyQueries
{
    /**
     * Build the GraphQL query for a company profile by IMDb company ID.
     *
     * @param string $companyId IMDb company ID (e.g. 'co0002663')
     * @return string
     */
    public static function buildCompanyInfoQuery(string $companyId): string
    {
        return <<<EOF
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
    }

    /**
     * Build the GraphQL query for searching companies by term.
     *
     * @param int $amount Maximum number of search results to request
     * @param string $searchTerm Company search term
     * @return string
     */
    public static function buildCompanySearchQuery(int $amount, string $searchTerm): string
    {
        $inputCompany = '"' . trim($searchTerm) . '"';

        return <<<EOF
query CompanySearch {
  mainSearch(
    first: $amount
    options: {
      searchTerm: $inputCompany
      type: COMPANY
      includeAdult: true
    }
  ) {
    edges {
      node {
        entity {
          ... on Company {
            id
            country {
              text
            }
            companyText {
              text
            }
            companyTypes(limit: 1) {
              text
            }
          }
        }
      }
    }
  }
}
EOF;
    }
}
