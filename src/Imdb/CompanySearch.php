<?php

/**
 * imdbGraphQLPHP
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

/**
 * Company Search Class
 */
class CompanySearch extends MdbBase
{
    /**
     * Search IMDb for companies matching input search string
     * @param string $company input company, ("warner brothers")
     * The results can be used as input for advancedTitleSearch class to get titles based on this company
     * Or the results can be used as input for Company class to get company info
     *
     * @phpstan-return list<array{
     *     id: string,
     *     name: string,
     *     country: string,
     *     type: string
     * }>
     */
    public function searchCompany($company)
    {
        $results = array();

        // check if $company is empty, return empty array
        if (empty(trim($company))) {
            return $results;
        }
        $inputCompany = '"' . trim($company) . '"';
        $amount = $this->config->companySearchAmount;

        $query = <<<EOF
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
        $data = $this->graphql->query($query, "CompanySearch");
        if (!isset($data->mainSearch)) {
            return $results;
        }
        if (
            isset($data->mainSearch->edges) &&
            is_array($data->mainSearch->edges) &&
            count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $edge) {
                $rawId = $edge->node->entity->id ?? null;
                $results[] = array(
                    'id' => is_string($rawId) ? str_replace('co', '', $rawId) : '',
                    'name' => isset($edge->node->entity->companyText->text) && is_string($edge->node->entity->companyText->text) ?
                                    $edge->node->entity->companyText->text : '',
                    'country' => isset($edge->node->entity->country->text) && is_string($edge->node->entity->country->text) ?
                                    $edge->node->entity->country->text : '',
                    'type' => isset($edge->node->entity->companyTypes[0]->text) && is_string($edge->node->entity->companyTypes[0]->text) ?
                                    $edge->node->entity->companyTypes[0]->text : ''
                );
            }
        }
        return $results;
    }
}
