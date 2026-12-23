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
 */
class NameCredits extends AbstractNameComponent
{
    /** @phpstan-var array<string, list<AwardsShort>|AwardsWins> */
    protected array $awards = [];
    /** @phpstan-var list<array{ title: string|null, titleId: string, titleYear: int|null, titleEndYear: int|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null, titleCharacters: list<string> }> */
    protected array $creditKnownFor = [];
    /** @phpstan-var array<string, list<array{ titleId: string, titleName: string|null, titleType: string|null, year: int|null, endYear: int|null, characters: list<string>|null, jobs: list<string>, titleFullImageUrl: string|null, titleThumbImageUrl: string|null }>> */
    protected array $credits = [];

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
        if ($this->awards === []) {
            $filter = $this->awardFilter($winsOnly, $event);
            $data = $this->graphQlGetAll('Award', 'awardNominations', NameQueries::FRAGMENT_AWARD, $filter);
            $winnerCount = 0;
            $nomineeCount = 0;
            /** @phpstan-var array<string, list<AwardsShort>> $awardsByEvent */
            $awardsByEvent = [];
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $eventName = isset($edge->node->award->event->text) && is_string($edge->node->award->event->text) ?
                        $edge->node->award->event->text : '';
                    $awardIsWinner = isset($edge->node->isWinner) && is_bool($edge->node->isWinner) ?
                        $edge->node->isWinner : false;
                    $conclusion = $awardIsWinner === true ? 'Winner' : 'Nominee';
                    $awardIsWinner === true ? $winnerCount++ : $nomineeCount++;
                    $titles = [];
                    if (
                        isset($edge->node->awardedEntities->secondaryAwardTitles) &&
                        is_array($edge->node->awardedEntities->secondaryAwardTitles) &&
                        count($edge->node->awardedEntities->secondaryAwardTitles) > 0
                    ) {
                        foreach ($edge->node->awardedEntities->secondaryAwardTitles as $title) {
                            $images = NameHydrator::buildFullAndThumbImageUrls(
                                $title->title->primaryImage ?? null,
                                $this->imageFunctions
                            );
                            $titles[] = [
                                'titleId' => NameHydrator::stripPrefix($title->title->id ?? null, 'tt'),
                                'titleName' => isset($title->title->titleText->text) && is_string($title->title->titleText->text) ?
                                    $title->title->titleText->text : null,
                                'titleNote' => isset($title->note->plainText) && is_string($title->note->plainText) ?
                                    trim($title->note->plainText, ' ()') : null,
                                'titleFullImageUrl' => $images['full'],
                                'titleThumbImageUrl' => $images['thumb']
                            ];
                        }
                    }
                    $awardsByEvent[$eventName][] = [
                        'awardYear' => isset($edge->node->award->eventEdition->year) && is_int($edge->node->award->eventEdition->year) ?
                            $edge->node->award->eventEdition->year : null,
                        'awardWinner' => $awardIsWinner,
                        'awardCategory' => isset($edge->node->award->category->text) && is_string($edge->node->award->category->text) ?
                            $edge->node->award->category->text : null,
                        'awardName' => isset($edge->node->award->text) && is_string($edge->node->award->text) ?
                            $edge->node->award->text : null,
                        'awardNotes' => isset($edge->node->award->notes->plainText) && is_string($edge->node->award->notes->plainText) ?
                            $edge->node->award->notes->plainText : null,
                        'awardTitles' => $titles,
                        'awardOutcome' => $conclusion
                    ];
                }
            }
            $this->awards = $awardsByEvent;
            if ($winnerCount > 0 || $nomineeCount > 0) {
                $this->awards['total'] = [
                    'win' => $winnerCount,
                    'nom' => $nomineeCount
                ];
            }
        }
        return $this->awards;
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
     * @phpstan-return list<array{
     *     title: string|null,
     *     titleId: string,
     *     titleYear: int|null,
     *     titleEndYear: int|null,
     *     titleFullImageUrl: string|null,
     *     titleThumbImageUrl: string|null,
     *     titleCharacters: list<string>
     * }>
     * @see IMDB person page /credits
     */
    public function creditKnownFor(): array
    {
        if ($this->creditKnownFor === []) {
            $data = $this->graphql->query(NameQueries::QUERY_KNOWN_FOR, 'KnownFor', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->creditKnownFor;
            }
            if (
                isset($data->name->knownFor->edges) &&
                is_array($data->name->knownFor->edges) &&
                count($data->name->knownFor->edges) > 0
            ) {
                foreach ($data->name->knownFor->edges as $edge) {
                    $images = NameHydrator::buildFullAndThumbImageUrls(
                        $edge->node->credit->title->primaryImage ?? null,
                        $this->imageFunctions
                    );
                    $characters = [];
                    if (
                        isset($edge->node->credit->characters) &&
                        is_array($edge->node->credit->characters) &&
                        count($edge->node->credit->characters) > 0
                    ) {
                        foreach ($edge->node->credit->characters as $character) {
                            if (isset($character->name) && is_string($character->name) && $character->name !== '') {
                                $characters[] = $character->name;
                            }
                        }
                    }
                    $this->creditKnownFor[] = [
                        'title' => isset($edge->node->credit->title->titleText->text) && is_string($edge->node->credit->title->titleText->text) ?
                            $edge->node->credit->title->titleText->text : null,
                        'titleId' => NameHydrator::stripPrefix($edge->node->credit->title->id ?? null, 'tt'),
                        'titleYear' => isset($edge->node->credit->title->releaseYear->year) && is_int($edge->node->credit->title->releaseYear->year) ?
                            $edge->node->credit->title->releaseYear->year : null,
                        'titleEndYear' => isset($edge->node->credit->title->releaseYear->endYear) && is_int($edge->node->credit->title->releaseYear->endYear) ?
                            $edge->node->credit->title->releaseYear->endYear : null,
                        'titleCharacters' => $characters,
                        'titleFullImageUrl' => $images['full'],
                        'titleThumbImageUrl' => $images['thumb']
                    ];
                }
            }
        }
        return $this->creditKnownFor;
    }

    /**
     * Get all credits for a person.
     *
     * @phpstan-return array<string, list<array{
     *     titleId: string,
     *     titleName: string|null,
     *     titleType: string|null,
     *     year: int|null,
     *     endYear: int|null,
     *     characters: list<string>|null,
     *     jobs: list<string>,
     *     titleFullImageUrl: string|null,
     *     titleThumbImageUrl: string|null
     * }>>
     * @see IMDB page /credits
     */
    public function credit(): array
    {
        if ($this->credits === []) {
            $edges = $this->graphQlGetAll('Credits', 'credits', NameQueries::FRAGMENT_CREDITS);
            if (count($edges) > 0) {
                foreach ($edges as $edge) {
                    $characters = [];
                    if (
                        isset($edge->node->characters) &&
                        is_array($edge->node->characters) &&
                        count($edge->node->characters) > 0
                    ) {
                        foreach ($edge->node->characters as $character) {
                            if (isset($character->name) && is_string($character->name) && $character->name !== '') {
                                $characters[] = $character->name;
                            }
                        }
                    }
                    $jobs = [];
                    if (
                        isset($edge->node->jobs) &&
                        is_array($edge->node->jobs) &&
                        count($edge->node->jobs) > 0
                    ) {
                        foreach ($edge->node->jobs as $job) {
                            if (isset($job->text) && is_string($job->text) && $job->text !== '') {
                                $jobs[] = $job->text;
                            }
                        }
                    }
                    $images = NameHydrator::buildFullAndThumbImageUrls(
                        $edge->node->title->primaryImage ?? null,
                        $this->imageFunctions
                    );
                    $categoryId = NameHydrator::camelCaseCategory($edge->node->category->id ?? null);
                    $this->credits[$categoryId][] = [
                        'titleId' => NameHydrator::stripPrefix($edge->node->title->id ?? null, 'tt'),
                        'titleName' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text) ?
                            $edge->node->title->titleText->text : null,
                        'titleType' => isset($edge->node->title->titleType->text) && is_string($edge->node->title->titleType->text) ?
                            $edge->node->title->titleType->text : null,
                        'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year) ?
                            $edge->node->title->releaseYear->year : null,
                        'endYear' => isset($edge->node->title->releaseYear->endYear) && is_int($edge->node->title->releaseYear->endYear) ?
                            $edge->node->title->releaseYear->endYear : null,
                        'characters' => $characters,
                        'jobs' => $jobs,
                        'titleFullImageUrl' => $images['full'],
                        'titleThumbImageUrl' => $images['thumb']
                    ];
                }
            }
        }
        return $this->credits;
    }
}
