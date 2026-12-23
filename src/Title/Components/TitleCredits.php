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
 * Cast and crew credits component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type CreditsArrayDef from Title
 */
class TitleCredits extends AbstractTitleComponent
{
    /**
     * Get the PrincipalCredits for this title (limited to 3 items per category)
     * @return array<string, list<array{name: string|null, imdbid: string}>>
     * Not all categories are always available
     */
    public function principalCredits(): array
    {
        $creditsPrincipal = [];
        $query = TitleQueries::QUERY_PRINCIPAL_CREDITS;
        $data = $this->graphql->query($query, "PrincipalCredits", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $creditsPrincipal;
        }
        if (
            isset($data->title->principalCredits) &&
            is_array($data->title->principalCredits) &&
            count($data->title->principalCredits) > 0
        ) {
            foreach ($data->title->principalCredits as $value) {
                $category = 'Unknown';
                $credits = array();
                if (isset($value->credits[0]->category->text) && is_string($value->credits[0]->category->text) && $value->credits[0]->category->text !== '') {
                    $category = $value->credits[0]->category->text;
                    if ($category === "Actor" || $category === "Actress") {
                        $category = "Star";
                    }
                }
                if (
                    isset($value->credits) &&
                    is_array($value->credits) &&
                    count($value->credits) > 0
                ) {
                    foreach ($value->credits as $credit) {
                        $rawPrincipalId = $credit->name->id ?? null;
                        $rawPrincipalName = $credit->name->nameText->text ?? null;
                        $credits[] = array(
                            'name' => is_string($rawPrincipalName) ? $rawPrincipalName : null,
                            'imdbid' => is_string($rawPrincipalId) ?
                                            str_replace('nm', '', $rawPrincipalId) : ''
                        );
                    }
                } elseif ($category === 'Unknown') {
                    continue;
                }
                $creditsPrincipal[$category] = $credits;
            }
        }
        return $creditsPrincipal;
    }

    /**
     * Get the actors/cast members for this title
     * @return list<array{imdb: string|null, name: string|null, alias: string|null, credited: bool, character: list<string>, comment: list<string>, thumb: string|null}>
     * @see IMDB page /fullcredits
     */
    public function cast(): array
    {
        $creditsCast = [];
        $filter = ', filter:{categories:["cast"]}';
        $query = TitleQueries::FRAGMENT_CAST;
        $data = $this->graphQlGetAll("CreditQuery", "credits", $query, $filter);
        foreach ($data as $edge) {
            $creditsCast[] = TitleHydrator::hydrateCastEdge(
                $edge,
                $this->imageFunctions,
                $this->config->castThumbnailWidth,
                $this->config->castThumbnailHeight
            );
        }
        return $creditsCast;
    }

    /**
     * Get the director(s) of the movie
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function director(): array
    {
        return $this->creditHelper("director");
    }

    /**
     * Get the cinematographer of the title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function cinematographer(): array
    {
        return $this->creditHelper("cinematographer");
    }

    /**
     * Get the writer(s)
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function writer(): array
    {
        return $this->creditHelper("writer");
    }

    /**
     * Obtain the producer credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function producer(): array
    {
        return $this->creditHelper("producer");
    }

    /**
     * Obtain the composer(s) ("Original Music by...")
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function composer(): array
    {
        return $this->creditHelper("composer");
    }

    /**
     * Obtain the stunts credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function stunts(): array
    {
        return $this->creditHelper("stunts");
    }

    /**
     * Obtain thanks credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function thanks(): array
    {
        return $this->creditHelper("thanks");
    }

    /**
     * Obtain Visual Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function visualEffects(): array
    {
        return $this->creditHelper("visual_effects");
    }

    /**
     * Obtain Special Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function specialEffects(): array
    {
        return $this->creditHelper("special_effects");
    }

    /**
     * helper for stunts, thanks, visualEffects, specialEffects, producer,
     *    writer, director, composer, cinematographer
     * @return list<array{imdb: string, name: string, jobs: list<string>, attributes: list<string>, episode: array{total: int|null, year: int|null, endYear: int|null}|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null}>
     * @see IMDB page /fullcredits
     */
    private function creditHelper(string $crewCategory): array
    {
        $filter = ', filter: { categories: ["' . $crewCategory . '"] }';
        $output = array();
        $query = TitleQueries::FRAGMENT_CREDIT_CREW;
        $data = $this->graphQlGetAll("CreditCrew", "credits", $query, $filter);
        foreach ($data as $edge) {
            $output[] = TitleHydrator::hydrateCrewEdge($edge, $this->imageFunctions);
        }
        return $output;
    }
}
