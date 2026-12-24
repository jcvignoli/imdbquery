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
 * @phpstan-import-type RankDef from \Imdb\Name
 * @phpstan-import-type HeightDef from \Imdb\Name
 * @phpstan-import-type ExtSitesDef from \Imdb\Name
 */
final class NameProfile extends AbstractNameComponent
{
    /**
     * Get the name of the person.
     *
     * @return string|null Full name of the person
     * @see IMDB person page / (Main page)
     */
    public function name(): ?string
    {
        $data = $this->graphql->query(NameQueries::QUERY_NAME, 'Name', ['id' => "nm$this->imdbID"]);
        if (isset($data->name->nameText->text) && is_string($data->name->nameText->text) && $data->name->nameText->text !== '') {
            return $data->name->nameText->text;
        }
        return null;
    }

    /**
     * Get the age of the person.
     *
     * @return int|null Age
     * @see IMDB person page / (Main page)
     */
    public function age(): ?int
    {
        $data = $this->graphql->query(NameQueries::QUERY_AGE, 'Age', ['id' => "nm$this->imdbID"]);
        if (isset($data->name->age->value) && is_int($data->name->age->value) && $data->name->age->value !== 0) {
            return $data->name->age->value;
        }
        return null;
    }

    /**
     * Get primary professions of this person.
     *
     * @return array<array-key, string> All professions
     * @see IMDB person page
     */
    public function profession(): array
    {
        $professions = [];
        $data = $this->graphql->query(NameQueries::QUERY_PROFESSIONS, 'Professions', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $professions;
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
                    $professions[] = $primaryProfession->category->text;
                }
            }
        }
        return $professions;
    }

    /**
     * Get current popularity rank of a person.
     *
     * @phpstan-return RankDef
     * @see IMDB page / (NamePage)
     */
    public function rank(): array
    {
        $data = $this->graphql->query(NameQueries::QUERY_RANK, 'Rank', ['id' => "nm$this->imdbID"]);
        return NameHydrator::hydrateRank($data->name ?? null);
    }

    /**
     * Get the body height (imperial: feet/inches, metric: cm).
     *
     * @phpstan-return HeightDef
     * @see IMDB person page /bio
     */
    public function height(): array
    {
        $data = $this->graphql->query(NameQueries::QUERY_BODY_HEIGHT, 'BodyHeight', ['id' => "nm$this->imdbID"]);
        return NameHydrator::hydrateHeight($data->name ?? null);
    }

    /**
     * External websites with info of this name, excluding external reviews.
     *
     * @phpstan-return ExtSitesDef
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        $filter = ' filter: {excludeCategories: "review"}';
        $edges = $this->graphQlGetAll('ExternalSites', 'externalLinks', NameQueries::FRAGMENT_EXTERNAL_SITES, $filter);
        return NameHydrator::hydrateExtSitesEdges($edges);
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
