<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title;
use Imdb\Title\Hydration\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Cast and crew credits component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type CreditsArrayDef from Title
 */
class TitleCredits extends AbstractTitleComponent
{
    /** @var list<array{imdb: string|null, name: string|null, alias: string|null, credited: bool, character: list<string>, comment: list<string>, thumb: string|null}> */
    protected array $creditsCast = array();
    /** @var array<string, list<array{name: string, imdbid: string}>> */
    protected array $creditsPrincipal = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsComposer = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsStunts = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsThanks = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsVisualEffects = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsSpecialEffects = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsDirector = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsProducer = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsWriter = array();
    /** @phpstan-var CreditsArrayDef */
    protected array $creditsCinematographer = array();

    /**
     * Get the PrincipalCredits for this title (limited to 3 items per category)
     * @return array<string, list<array{name: string, imdbid: string}>>
     * Not all categories are always available
     */
    public function principalCredits(): array
    {
        if (empty($this->creditsPrincipal)) {
            $query = TitleQueries::QUERY_PRINCIPAL_CREDITS;
            $data = $this->graphql->query($query, "PrincipalCredits", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->creditsPrincipal;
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
                            $credits[] = array(
                                'name' => isset($credit->name->nameText->text) ?
                                                $credit->name->nameText->text : null,
                                'imdbid' => is_string($rawPrincipalId) ?
                                                str_replace('nm', '', $rawPrincipalId) : ''
                            );
                        }
                    } elseif ($category === 'Unknown') {
                            continue;
                    }
                    $this->creditsPrincipal[$category] = $credits;
                }
            }
        }
            return $this->creditsPrincipal;
    }

    /**
     * Get the actors/cast members for this title
     * @return list<array{imdb: string|null, name: string|null, alias: string|null, credited: bool, character: list<string>, comment: list<string>, thumb: string|null}>
     * @see IMDB page /fullcredits
     */
    public function cast(): array
    {
        if (empty($this->creditsCast)) {
            $filter = ', filter:{categories:["cast"]}';
            $query = TitleQueries::FRAGMENT_CAST;
            $data = $this->graphQlGetAll("CreditQuery", "credits", $query, $filter);
            foreach ($data as $edge) {
                $this->creditsCast[] = TitleHydrator::hydrateCastEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->config->castThumbnailWidth,
                    $this->config->castThumbnailHeight
                );
            }
        }
            return $this->creditsCast;
    }

    /**
     * Get the director(s) of the movie
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function director(): array
    {
        if (!empty($this->creditsDirector)) {
            return $this->creditsDirector;
        }
            $directorData = $this->creditHelper("director");

            return $this->creditsDirector = $directorData;
    }

    /**
     * Get the cinematographer of the title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function cinematographer(): array
    {
        if (!empty($this->creditsCinematographer)) {
            return $this->creditsCinematographer;
        }
            $cinematographerData = $this->creditHelper("cinematographer");

            return $this->creditsCinematographer = $cinematographerData;
    }

    /**
     * Get the writer(s)
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function writer(): array
    {
        if (!empty($this->creditsWriter)) {
            return $this->creditsWriter;
        }
            $writerData = $this->creditHelper("writer");
            return $this->creditsWriter = $writerData;
    }

    /**
     * Obtain the producer credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function producer(): array
    {
        if (!empty($this->creditsProducer)) {
            return $this->creditsProducer;
        }
            $producerData = $this->creditHelper("producer");
            return $this->creditsProducer = $producerData;
    }

    /**
     * Obtain the composer(s) ("Original Music by...")
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function composer(): array
    {
        if (!empty($this->creditsComposer)) {
            return $this->creditsComposer;
        }
            $composerData = $this->creditHelper("composer");
            return $this->creditsComposer = $composerData;
    }

    /**
     * Obtain the stunts credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function stunts(): array
    {
        if (!empty($this->creditsStunts)) {
            return $this->creditsStunts;
        }
            $stuntsData = $this->creditHelper("stunts");
            return $this->creditsStunts = $stuntsData;
    }

    /**
     * Obtain thanks credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function thanks(): array
    {
        if (!empty($this->creditsThanks)) {
            return $this->creditsThanks;
        }
            $thanksData = $this->creditHelper("thanks");
            return $this->creditsThanks = $thanksData;
    }

    /**
     * Obtain Visual Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function visualEffects(): array
    {
        if (!empty($this->creditsVisualEffects)) {
            return $this->creditsVisualEffects;
        }
            $visualEffectsData = $this->creditHelper("visual_effects");
            return $this->creditsVisualEffects = $visualEffectsData;
    }

    /**
     * Obtain Special Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function specialEffects(): array
    {
        if (!empty($this->creditsSpecialEffects)) {
            return $this->creditsSpecialEffects;
        }
            $specialEffectsData = $this->creditHelper("special_effects");
            return $this->creditsSpecialEffects = $specialEffectsData;
    }

    /**
     * helper for stunts, thanks, visualEffects, specialEffects, producer,
     *      writer, director, composer, cinematographer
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
