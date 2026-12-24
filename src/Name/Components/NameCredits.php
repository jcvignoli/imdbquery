<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use Imdb\Name\NameHydrator;
use Imdb\Name\NameQueries;

/**
 * Handles awards and title credits for an IMDb Name.
 *
 * @see \Imdb\Name
 * @phpstan-import-type AwardsShort from \Imdb\Name
 * @phpstan-import-type AwardsWins from \Imdb\Name
 * @phpstan-import-type KnownForDef from \Imdb\Name
 * @phpstan-import-type NameCreditsDef from \Imdb\Name
 */
final class NameCredits extends AbstractNameComponent
{
    /**
     * Get all awards for a name.
     *
     * @param bool $winsOnly Default: false, set to true to only get won awards
     * @param string $event Default: "" eventId Example "ev0000003" to only get Oscars
     * @phpstan-return array<string, list<AwardsShort>|AwardsWins>
     * @see IMDB page / (TitlePage)
     */
    public function award(bool $winsOnly = false, string $event = ''): array
    {
        $filter = $this->awardFilter($winsOnly, $event);
        $data = $this->graphQlGetAll('Award', 'awardNominations', NameQueries::FRAGMENT_AWARD, $filter);
        return NameHydrator::hydrateAwardEdges($data, $this->imageFunctions);
    }

    /**
     * Build award filter string.
     *
     * @param bool $winsOnly Whether to filter to wins only
     * @param string $event Event ID filter
     * @return string GraphQL filter fragment
     */
    public function awardFilter(bool $winsOnly, string $event): string
    {
        $filter = ', sort: {by: PRESTIGIOUS, order: DESC}';
        if ($event !== '' || $winsOnly === true) {
            $filter .= ', filter:{';
            if ($winsOnly === true) {
                $filter .= 'wins:WINS_ONLY';
                if ($event === '') {
                    $filter .= '}';
                } else {
                    $filter .= ', events:"' . trim($event) . '"}';
                }
            } else {
                $filter .= 'events:"' . trim($event) . '"}';
            }
        }
        return $filter;
    }

    /**
     * All prestigious title credits for this person.
     *
     * @phpstan-return KnownForDef
     * @see IMDB person page /credits
     */
    public function creditKnownFor(): array
    {
        $creditKnownFor = [];
        $data = $this->graphql->query(NameQueries::QUERY_KNOWN_FOR, 'KnownFor', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $creditKnownFor;
        }
        if (
            isset($data->name->knownFor->edges) &&
            is_array($data->name->knownFor->edges) &&
            count($data->name->knownFor->edges) > 0
        ) {
            foreach ($data->name->knownFor->edges as $edge) {
                $creditKnownFor[] = NameHydrator::hydrateKnownForEdge($edge, $this->imageFunctions);
            }
        }
        return $creditKnownFor;
    }

    /**
     * Get all credits for a person.
     *
     * @phpstan-return NameCreditsDef
     * @see IMDB page /credits
     */
    public function credit(): array
    {
        $credits = [];
        $edges = $this->graphQlGetAll('Credits', 'credits', NameQueries::FRAGMENT_CREDITS);
        if (count($edges) > 0) {
            foreach ($edges as $edge) {
                $hydrated = NameHydrator::hydrateCreditEdge($edge, $this->imageFunctions);
                $credits[$hydrated['categoryId']][] = $hydrated['item'];
            }
        }
        return $credits;
    }
}
