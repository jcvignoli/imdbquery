<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Box office, budgets, grosses, and company credits component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type CompCredits from Title
 */
class TitleBoxOffice extends AbstractTitleComponent
{
    /**
     * Info about Production Companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function prodCompany(): array
    {
        return $this->companyCredits("production");
    }

    /**
     * Info about distributors
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function distCompany(): array
    {
        return $this->companyCredits("distribution");
    }

    /**
     * Info about Special Effects companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function specialCompany(): array
    {
        return $this->companyCredits("specialEffects");
    }

    /**
     * Info about other companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function otherCompany(): array
    {
        return $this->companyCredits("miscellaneous");
    }

    /**
     * Fetch all company credits
     * @param string $category e.g. distribution, production
     * @return array<array{name: string, id: string, country: string, attribute: list<string>|string, year: int}>
     */
    protected function companyCredits(string $category): array
    {
        $filter = ', filter: { categories: ["' . $category . '"] }';
        $query = TitleQueries::FRAGMENT_COMPANY_CREDITS;
        $data = $this->graphQlGetAll("CompanyCredits", "companyCredits", $query, $filter);
        $results = array();
        foreach ($data as $edge) {
            $results[] = TitleHydrator::hydrateCompanyCreditEdge($edge);
        }
        return $results;
    }

    /**
     * Info about productionBudget
     * @return array{amount: int|float|null, currency: string|null}|array{}
     * @see IMDB page /title
     */
    public function budget(): array
    {
        $productionBudget = [];
        $query = TitleQueries::QUERY_PRODUCTION_BUDGET;
        $data = $this->graphql->query($query, "ProductionBudget", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $productionBudget;
        }
        if (isset($data->title->productionBudget->budget->amount) && $data->title->productionBudget->budget->amount !== 0) {
            $productionBudget = array(
                'amount' => $data->title->productionBudget->budget->amount,
                'currency' => isset($data->title->productionBudget->budget->currency) ?
                                    $data->title->productionBudget->budget->currency : null
            );
        }
        return $productionBudget;
    }

    /**
     * Info about Grosses, ranked by amount
     * @return list<array{areatype: string, amount: string|null, currency: string|null}>
     * @see IMDB page /title
     */
    public function gross(): array
    {
        $grosses = [];
        $query = TitleQueries::QUERY_RANKED_LIFETIME_GROSSES;
        $data = $this->graphql->query($query, "RankedLifetimeGrosses", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $grosses;
        }
        if (
            isset($data->title->rankedLifetimeGrosses->edges) &&
            is_array($data->title->rankedLifetimeGrosses->edges) &&
            count($data->title->rankedLifetimeGrosses->edges) > 0
        ) {
            foreach ($data->title->rankedLifetimeGrosses->edges as $edge) {
                if (isset($edge->node->boxOfficeAreaType->text) && $edge->node->boxOfficeAreaType->text !== '') {
                    $grosses[] = array(
                        'areatype' => $edge->node->boxOfficeAreaType->text,
                        'amount' => $edge->node->total->amount ?? null,
                        'currency' => $edge->node->total->currency ?? null
                    );
                }
            }
        }
        return $grosses;
    }
}
