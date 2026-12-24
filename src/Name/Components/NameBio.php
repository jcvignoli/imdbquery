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
 * Handles biographical details for an IMDb Name: birth/death, aliases, family, mini-bio, trivia, quotes, trademarks, salary, and other works.
 *
 * @see \Imdb\Name
 * @phpstan-import-type BirthDateDef from \Imdb\Name
 * @phpstan-import-type DeathDateDef from \Imdb\Name
 * @phpstan-import-type MiniBioDef from \Imdb\Name
 * @phpstan-import-type NameQuoteDef from \Imdb\Name
 * @phpstan-import-type NameTriviaDef from \Imdb\Name
 * @phpstan-import-type NicknameDef from \Imdb\Name
 * @phpstan-import-type OtherWorkDef from \Imdb\Name
 * @phpstan-import-type RelativeDef from \Imdb\Name
 * @phpstan-import-type SalaryDef from \Imdb\Name
 * @phpstan-import-type SpouseDef from \Imdb\Name
 * @phpstan-import-type TrademarkDef from \Imdb\Name
 */
final class NameBio extends AbstractNameComponent
{
    /**
     * Get the birth name.
     *
     * @return string|null Birth name
     * @see IMDB person page /bio
     */
    public function birthname(): ?string
    {
        $data = $this->graphql->query(NameQueries::QUERY_BIRTH_NAME, 'BirthName', ['id' => "nm$this->imdbID"]);
        if (isset($data->name->birthName->text) && is_string($data->name->birthName->text) && $data->name->birthName->text !== '') {
            return $data->name->birthName->text;
        }
        return null;
    }

    /**
     * Get the nicknames.
     *
     * @phpstan-return NicknameDef Nicknames
     * @see IMDB person page /bio
     */
    public function nickname(): array
    {
        $nicknames = [];
        $data = $this->graphql->query(NameQueries::QUERY_NICK_NAME, 'NickName', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $nicknames;
        }
        if (
            isset($data->name->nickNames) &&
            is_array($data->name->nickNames) &&
            count($data->name->nickNames) > 0
        ) {
            foreach ($data->name->nickNames as $nickName) {
                if (isset($nickName->text) && is_string($nickName->text) && $nickName->text !== '') {
                    $nicknames[] = $nickName->text;
                }
            }
        }
        return $nicknames;
    }

    /**
     * Get alternative names for a person.
     *
     * @return string[] Alternative names
     * @see IMDB person page /bio
     */
    public function akaName(): array
    {
        $akaNames = [];
        $data = $this->graphql->query(NameQueries::QUERY_AKA_NAME, 'AkaName', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $akaNames;
        }
        if (
            isset($data->name->akas->edges) &&
            is_array($data->name->akas->edges) &&
            count($data->name->akas->edges) > 0
        ) {
            foreach ($data->name->akas->edges as $edge) {
                if (isset($edge->node->text) && is_string($edge->node->text) && $edge->node->text !== '') {
                    $akaNames[] = $edge->node->text;
                }
            }
        }
        return $akaNames;
    }

    /**
     * Get birthday information.
     *
     * @phpstan-return BirthDateDef
     * @see IMDB person page /bio
     */
    public function born(): array
    {
        $data = $this->graphql->query(NameQueries::QUERY_BIRTH_DATE, 'BirthDate', ['id' => "nm$this->imdbID"]);
        return NameHydrator::hydrateBorn($data->name ?? null);
    }

    /**
     * Get date of death with place and cause.
     *
     * @phpstan-return DeathDateDef
     * @see IMDB person page /bio
     */
    public function died(): array
    {
        $data = $this->graphql->query(NameQueries::QUERY_DEATH_DATE, 'DeathDate', ['id' => "nm$this->imdbID"]);
        return NameHydrator::hydrateDied($data->name ?? null);
    }

    /**
     * Get spouse(s).
     *
     * @return array<int, array<string, mixed>>
     * @phpstan-return list<SpouseDef>
     * @see IMDB person page /bio
     */
    public function spouse(): array
    {
        $spouses = [];
        $data = $this->graphql->query(NameQueries::QUERY_SPOUSES, 'Spouses', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $spouses;
        }
        if (
            isset($data->name->spouses) &&
            is_array($data->name->spouses) &&
            count($data->name->spouses) > 0
        ) {
            foreach ($data->name->spouses as $spouse) {
                $spouses[] = NameHydrator::hydrateSpouse($spouse);
            }
        }
        return $spouses;
    }

    /**
     * Get the children.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function children(): array
    {
        return $this->nameDetailsParse('CHILDREN');
    }

    /**
     * Get the parents.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function parents(): array
    {
        return $this->nameDetailsParse('PARENTS');
    }

    /**
     * Get the relatives.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function relatives(): array
    {
        return $this->nameDetailsParse('OTHERS');
    }

    /**
     * Get the person's mini bio.
     *
     * @phpstan-return MiniBioDef
     * @see IMDB person page /bio
     */
    public function bio(): array
    {
        $bios = [];
        $data = $this->graphql->query(NameQueries::QUERY_MINI_BIO, 'MiniBio', ['id' => "nm$this->imdbID"]);
        if (!isset($data->name)) {
            return $bios;
        }
        if (
            isset($data->name->bios->edges) &&
            is_array($data->name->bios->edges) &&
            count($data->name->bios->edges) > 0
        ) {
            foreach ($data->name->bios->edges as $edge) {
                $bios[] = NameHydrator::hydrateBioEdge($edge);
            }
        }
        return $bios;
    }

    /**
     * Get the trivia.
     *
     * @phpstan-return NameTriviaDef Trivias
     * @see IMDB person page /bio
     */
    public function trivia(): array
    {
        return $this->dataParse('trivia');
    }

    /**
     * Get the personal quotes.
     *
     * @phpstan-return NameQuoteDef Quotes
     * @see IMDB person page /bio
     */
    public function quotes(): array
    {
        return $this->dataParse('quotes');
    }

    /**
     * Get the trademarks of the person.
     *
     * @phpstan-return TrademarkDef Trademarks
     * @see IMDB person page /bio
     */
    public function trademark(): array
    {
        return $this->dataParse('trademarks');
    }

    /**
     * Get the salary list.
     *
     * @phpstan-return list<SalaryDef>
     * @see IMDB person page /bio
     */
    public function salary(): array
    {
        $salaries = [];
        $data = $this->graphQlGetAll('Salaries', 'titleSalaries', NameQueries::FRAGMENT_SALARY);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $salaries[] = NameHydrator::hydrateSalaryEdge($edge);
            }
        }
        return $salaries;
    }

    /**
     * Other works of this person.
     *
     * @phpstan-return OtherWorkDef
     * @see IMDB person page /otherworks
     */
    public function otherWorks(): array
    {
        $works = [];
        $data = $this->graphQlGetAll('OtherWorks', 'otherWorks', NameQueries::FRAGMENT_OTHER_WORKS);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $works[] = NameHydrator::hydrateOtherWorkEdge($edge);
            }
        }
        return $works;
    }

    /**
     * Parse trivia, quotes, and trademarks.
     *
     * @param string $name GraphQL field name ('trivia', 'quotes', or 'trademarks')
     * @return list<string>
     */
    protected function dataParse(string $name): array
    {
        $results = [];
        $data = $this->graphQlGetAll('Data', $name, NameQueries::FRAGMENT_DATA);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                if (isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) && $edge->node->text->plainText !== '') {
                    $results[] = $edge->node->text->plainText;
                }
            }
        }
        return $results;
    }

    /**
     * Parse children, parents, or other relatives.
     *
     * @param string $name Relationship filter ('CHILDREN', 'PARENTS', or 'OTHERS')
     * @phpstan-return list<RelativeDef>
     */
    protected function nameDetailsParse(string $name): array
    {
        $results = [];
        $filter = ', filter: {relationshipTypes: ' . $name . '}';
        $data = $this->graphQlGetAll('Data', 'relations', NameQueries::FRAGMENT_RELATIONS, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $hydrated = NameHydrator::hydrateRelationEdge($edge);
                if ($hydrated !== null) {
                    $results[] = $hydrated;
                }
            }
        }
        return $results;
    }
}
