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
 * Handles core profile metadata for an IMDb Name: name, age, professions, rank, height, external sites, and redirects.
 *
 * @see \Imdb\Name
 */
class NameProfile extends AbstractNameComponent
{
    protected ?string $fullName = null;
    protected ?int $age = null;
    /** @var array<array-key, string> */
    protected array $professions = [];
    /** @phpstan-var array{ currentRank: int|null, changeDirection: string|null, difference: int|null }|array{} */
    protected array $popRank = [];
    /** @var array{imperial: array{feet: int, inches: float}, metric: int}|array{} */
    protected array $bodyheight = [];
    /** @phpstan-var array<'official'|'video'|'photo'|'sound'|'misc', list<array{ label: string|null, url: string|null, language: list<string> }>> */
    protected array $externalSites = [];

    /**
     * Get the name of the person.
     *
     * @return string|null Full name of the person
     * @see IMDB person page / (Main page)
     */
    public function name(): ?string
    {
        if ($this->fullName === null || $this->fullName === '') {
            $data = $this->graphql->query(NameQueries::QUERY_NAME, 'Name', ['id' => "nm$this->imdbID"]);
            if (isset($data->name->nameText->text) && is_string($data->name->nameText->text) && $data->name->nameText->text !== '') {
                $this->fullName = $data->name->nameText->text;
            }
        }
        return $this->fullName;
    }

    /**
     * Get the age of the person.
     *
     * @return int|null Age
     * @see IMDB person page / (Main page)
     */
    public function age(): ?int
    {
        if ($this->age === null) {
            $data = $this->graphql->query(NameQueries::QUERY_AGE, 'Age', ['id' => "nm$this->imdbID"]);
            if (isset($data->name->age->value) && is_int($data->name->age->value) && $data->name->age->value !== 0) {
                $this->age = $data->name->age->value;
            }
        }
        return $this->age;
    }

    /**
     * Get primary professions of this person.
     *
     * @return array<array-key, string> All professions
     * @see IMDB person page
     */
    public function profession(): array
    {
        if ($this->professions === []) {
            $data = $this->graphql->query(NameQueries::QUERY_PROFESSIONS, 'Professions', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->professions;
            }
            if (
                isset($data->name->primaryProfessions) &&
                is_array($data->name->primaryProfessions) &&
                count($data->name->primaryProfessions) > 0
            ) {
                foreach ($data->name->primaryProfessions as $primaryProfession) {
                    if (
                        isset($primaryProfession->category->text) &&
                        is_string($primaryProfession->category->text) &&
                        $primaryProfession->category->text !== ''
                    ) {
                        $this->professions[] = $primaryProfession->category->text;
                    }
                }
            }
        }
        return $this->professions;
    }

    /**
     * Get current popularity rank of a person.
     *
     * @return array{
     *     currentRank: int|null,
     *     changeDirection: string|null,
     *     difference: int|null
     * }|array{}
     * @see IMDB page / (NamePage)
     */
    public function rank(): array
    {
        if ($this->popRank === []) {
            $data = $this->graphql->query(NameQueries::QUERY_RANK, 'Rank', ['id' => "nm$this->imdbID"]);
            if (
                isset($data->name->meterRanking->currentRank) &&
                is_int($data->name->meterRanking->currentRank) &&
                $data->name->meterRanking->currentRank !== 0
            ) {
                $this->popRank = [
                    'currentRank' => $data->name->meterRanking->currentRank,
                    'changeDirection' => isset($data->name->meterRanking->rankChange->changeDirection) && is_string($data->name->meterRanking->rankChange->changeDirection) ?
                        $data->name->meterRanking->rankChange->changeDirection : null,
                    'difference' => isset($data->name->meterRanking->rankChange->difference) && is_int($data->name->meterRanking->rankChange->difference) ?
                        $data->name->meterRanking->rankChange->difference : null
                ];
            }
        }
        return $this->popRank;
    }

    /**
     * Get the body height (imperial: feet/inches, metric: cm).
     *
     * @return array{
     *     imperial: array{feet: int, inches: float},
     *     metric: int
     * }|array{}
     * @see IMDB person page /bio
     */
    public function height(): array
    {
        if ($this->bodyheight === []) {
            $data = $this->graphql->query(NameQueries::QUERY_BODY_HEIGHT, 'BodyHeight', ['id' => "nm$this->imdbID"]);
            if (
                isset($data->name->height->measurement->value) &&
                is_int($data->name->height->measurement->value) &&
                $data->name->height->measurement->value !== 0
            ) {
                $value = $data->name->height->measurement->value;
                $inchesTotal = (float) $value * 0.393701;
                $feet = intval($inchesTotal / 12.0);
                $inches = $inchesTotal - (float) ($feet * 12);
                $imperial = [
                    'feet' => $feet,
                    'inches' => $inches
                ];
                $this->bodyheight = [
                    'imperial' => $imperial,
                    'metric' => $value
                ];
            }
        }
        return $this->bodyheight;
    }

    /**
     * External websites with info of this name, excluding external reviews.
     *
     * @phpstan-return array<'official'|'video'|'photo'|'sound'|'misc', list<array{
     *     label: string|null,
     *     url: string|null,
     *     language: list<string>
     * }>>
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        $categoryIds = [
            'official' => 'official',
            'video' => 'video',
            'photo' => 'photo',
            'sound' => 'sound',
            'misc' => 'misc'
        ];
        if ($this->externalSites === []) {
            foreach ($categoryIds as $categoryId) {
                $this->externalSites[$categoryId] = [];
            }
            $filter = ' filter: {excludeCategories: "review"}';
            $edges = $this->graphQlGetAll('ExternalSites', 'externalLinks', NameQueries::FRAGMENT_EXTERNAL_SITES, $filter);
            if (count($edges) > 0) {
                foreach ($edges as $edge) {
                    $language = [];
                    if (isset($edge->node->externalLinkLanguages) && is_array($edge->node->externalLinkLanguages)) {
                        foreach ($edge->node->externalLinkLanguages as $lang) {
                            if (isset($lang->text) && is_string($lang->text) && $lang->text !== '') {
                                $language[] = $lang->text;
                            }
                        }
                    }
                    $catKey = isset($edge->node->externalLinkCategory->id) && is_string($edge->node->externalLinkCategory->id) ?
                        $edge->node->externalLinkCategory->id : 'misc';
                    $targetCategory = $categoryIds[$catKey] ?? 'misc';
                    $this->externalSites[$targetCategory][] = [
                        'label' => isset($edge->node->label) && is_string($edge->node->label) && $edge->node->label !== '' ?
                            $edge->node->label : null,
                        'url' => isset($edge->node->url) && is_string($edge->node->url) && $edge->node->url !== '' ?
                            $edge->node->url : null,
                        'language' => $language
                    ];
                }
            }
        }
        return $this->externalSites;
    }

    /**
     * Check if imdbid is redirected to another id or not.
     *
     * @return string|false The new redirected imdbId or false if no redirect
     * @see IMDB page / (TitlePage)
     */
    public function checkRedirect(): string|bool
    {
        $data = $this->graphql->query(NameQueries::QUERY_REDIRECT, 'Redirect', ['id' => "nm$this->imdbID"]);
        if (
            isset($data->name->meta->canonicalId) &&
            is_string($data->name->meta->canonicalId) &&
            $data->name->meta->canonicalId !== ''
        ) {
            $nameImdbId = NameHydrator::stripPrefix($data->name->meta->canonicalId, 'nm');
            if ($nameImdbId !== $this->imdbID) {
                return $nameImdbId;
            }
            return false;
        }
        return false;
    }
}
