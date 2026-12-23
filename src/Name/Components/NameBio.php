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
 * @phpstan-import-type RelativeDef from \Imdb\Name
 * @phpstan-import-type SpouseDef from \Imdb\Name
 * @phpstan-import-type SalaryDef from \Imdb\Name
 */
class NameBio extends AbstractNameComponent
{
    protected ?string $birthName = null;
    /** @var string[] */
    protected array $nickName = [];
    /** @var string[] */
    protected array $akaName = [];
    /** @phpstan-var array{ day: int|null, month: string|null, mon: int|null, year: int|null, place: string|null }|array{}|null */
    protected ?array $birthday = [];
    /** @phpstan-var array{ day: int|null, month: string|null, mon: int|null, year: int|null, place: string|null, cause: string|null, status: 'ALIVE'|'DEAD'|'PRESUMED_DEAD'|null }|array{} */
    protected array $deathday = [];
    /** @phpstan-var list<SpouseDef> */
    protected array $spouses = [];
    /** @phpstan-var list<RelativeDef> */
    protected array $children = [];
    /** @phpstan-var list<RelativeDef> */
    protected array $parents = [];
    /** @phpstan-var list<RelativeDef> */
    protected array $relatives = [];
    /** @phpstan-var list<array{ desc: string|null, author: string|null }> */
    protected array $bioBio = [];
    /** @var string[] */
    protected array $bioTrivia = [];
    /** @var string[] */
    protected array $bioQuotes = [];
    /** @var string[] */
    protected array $bioTrademark = [];
    /** @phpstan-var list<SalaryDef> */
    protected array $bioSalary = [];
    /** @phpstan-var list<array{ category: string|null, fromDate: array{ day: int|null, month: int|null, year: int|null }|null, toDate: array{ day: int|null, month: int|null, year: int|null }|null, text: string|null }> */
    protected array $otherWorks = [];

    /**
     * Get the birth name.
     *
     * @return string|null Birth name
     * @see IMDB person page /bio
     */
    public function birthname(): ?string
    {
        if ($this->birthName === null || $this->birthName === '') {
            $data = $this->graphql->query(NameQueries::QUERY_BIRTH_NAME, 'BirthName', ['id' => "nm$this->imdbID"]);
            if (isset($data->name->birthName->text) && is_string($data->name->birthName->text) && $data->name->birthName->text !== '') {
                $this->birthName = $data->name->birthName->text;
            }
        }
        return $this->birthName;
    }

    /**
     * Get the nicknames.
     *
     * @return string[] Nicknames
     * @see IMDB person page /bio
     */
    public function nickname(): array
    {
        if ($this->nickName === []) {
            $data = $this->graphql->query(NameQueries::QUERY_NICK_NAME, 'NickName', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->nickName;
            }
            if (
                isset($data->name->nickNames) &&
                is_array($data->name->nickNames) &&
                count($data->name->nickNames) > 0
            ) {
                foreach ($data->name->nickNames as $nickName) {
                    if (isset($nickName->text) && is_string($nickName->text) && $nickName->text !== '') {
                        $this->nickName[] = $nickName->text;
                    }
                }
            }
        }
        return $this->nickName;
    }

    /**
     * Get alternative names for a person.
     *
     * @return string[] Alternative names
     * @see IMDB person page /bio
     */
    public function akaName(): array
    {
        if ($this->akaName === []) {
            $data = $this->graphql->query(NameQueries::QUERY_AKA_NAME, 'AkaName', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->akaName;
            }
            if (
                isset($data->name->akas->edges) &&
                is_array($data->name->akas->edges) &&
                count($data->name->akas->edges) > 0
            ) {
                foreach ($data->name->akas->edges as $edge) {
                    if (isset($edge->node->text) && is_string($edge->node->text) && $edge->node->text !== '') {
                        $this->akaName[] = $edge->node->text;
                    }
                }
            }
        }
        return $this->akaName;
    }

    /**
     * Get birthday information.
     *
     * @return array{
     *     day: int|null,
     *     month: string|null,
     *     mon: int|null,
     *     year: int|null,
     *     place: string|null
     * }|array{}|null
     * @see IMDB person page /bio
     */
    public function born(): ?array
    {
        if ($this->birthday === null || $this->birthday === []) {
            $data = $this->graphql->query(NameQueries::QUERY_BIRTH_DATE, 'BirthDate', ['id' => "nm$this->imdbID"]);
            $date = NameHydrator::extractDateComponents($data->name->birthDate->dateComponents ?? null);
            $this->birthday = [
                'day' => $date['day'],
                'month' => $date['month'],
                'mon' => $date['mon'],
                'year' => $date['year'],
                'place' => isset($data->name->birthLocation->text) && is_string($data->name->birthLocation->text) ?
                    $data->name->birthLocation->text : null
            ];
        }
        return $this->birthday;
    }

    /**
     * Get date of death with place and cause.
     *
     * @return array{
     *     day: int|null,
     *     month: string|null,
     *     mon: int|null,
     *     year: int|null,
     *     place: string|null,
     *     cause: string|null,
     *     status: 'ALIVE'|'DEAD'|'PRESUMED_DEAD'|null
     * }|array{}
     * @see IMDB person page /bio
     */
    public function died(): array
    {
        if ($this->deathday === []) {
            $data = $this->graphql->query(NameQueries::QUERY_DEATH_DATE, 'DeathDate', ['id' => "nm$this->imdbID"]);
            $date = NameHydrator::extractDateComponents($data->name->deathDate->dateComponents ?? null);
            $rawStatus = $data->name->deathStatus ?? null;
            $status = ($rawStatus === 'ALIVE' || $rawStatus === 'DEAD' || $rawStatus === 'PRESUMED_DEAD') ? $rawStatus : null;
            $this->deathday = [
                'day' => $date['day'],
                'month' => $date['month'],
                'mon' => $date['mon'],
                'year' => $date['year'],
                'place' => isset($data->name->deathLocation->text) && is_string($data->name->deathLocation->text) ?
                    $data->name->deathLocation->text : null,
                'cause' => isset($data->name->deathCause->text) && is_string($data->name->deathCause->text) ?
                    $data->name->deathCause->text : null,
                'status' => $status
            ];
        }
        return $this->deathday;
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
        if ($this->spouses === []) {
            $data = $this->graphql->query(NameQueries::QUERY_SPOUSES, 'Spouses', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->spouses;
            }
            if (
                isset($data->name->spouses) &&
                is_array($data->name->spouses) &&
                count($data->name->spouses) > 0
            ) {
                foreach ($data->name->spouses as $spouse) {
                    $imdbId = null;
                    if (isset($spouse->spouse->name) && is_object($spouse->spouse->name)) {
                        if (isset($spouse->spouse->name->id) && is_string($spouse->spouse->name->id) && $spouse->spouse->name->id !== '') {
                            $imdbId = NameHydrator::stripPrefix($spouse->spouse->name->id, 'nm');
                        }
                    }
                    $fromDate = NameHydrator::extractDateComponents($spouse->timeRange->fromDate->dateComponents ?? null);
                    $toDate = NameHydrator::extractDateComponents($spouse->timeRange->toDate->dateComponents ?? null);
                    $comment = [];
                    $children = 0;
                    if (
                        isset($spouse->attributes) &&
                        is_array($spouse->attributes) &&
                        count($spouse->attributes) > 0
                    ) {
                        foreach ($spouse->attributes as $attribute) {
                            if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                                if (stripos($attribute->text, 'child') !== false) {
                                    $children = (int) preg_replace('/[^0-9]/', '', $attribute->text);
                                } else {
                                    $comment[] = $attribute->text;
                                }
                            }
                        }
                    }
                    $this->spouses[] = [
                        'imdb' => $imdbId,
                        'name' => isset($spouse->spouse->asMarkdown->plainText) && is_string($spouse->spouse->asMarkdown->plainText) ?
                            $spouse->spouse->asMarkdown->plainText : null,
                        'from' => $fromDate,
                        'to' => $toDate,
                        'dateText' => isset($spouse->timeRange->displayableProperty->value->plainText) && is_string($spouse->timeRange->displayableProperty->value->plainText) ?
                            $spouse->timeRange->displayableProperty->value->plainText : null,
                        'comment' => $comment,
                        'children' => $children,
                        'current' => isset($spouse->current) && is_string($spouse->current) ? $spouse->current : ''
                    ];
                }
            }
        }
        return $this->spouses;
    }

    /**
     * Get the children.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function children(): array
    {
        if ($this->children === []) {
            $this->children = $this->nameDetailsParse('CHILDREN', $this->children);
        }
        return $this->children;
    }

    /**
     * Get the parents.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function parents(): array
    {
        if ($this->parents === []) {
            $this->parents = $this->nameDetailsParse('PARENTS', $this->parents);
        }
        return $this->parents;
    }

    /**
     * Get the relatives.
     *
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function relatives(): array
    {
        if ($this->relatives === []) {
            $this->relatives = $this->nameDetailsParse('OTHERS', $this->relatives);
        }
        return $this->relatives;
    }

    /**
     * Get the person's mini bio.
     *
     * @phpstan-return list<array{
     *     desc: string|null,
     *     author: string|null
     * }>
     * @see IMDB person page /bio
     */
    public function bio(): array
    {
        if ($this->bioBio === []) {
            $data = $this->graphql->query(NameQueries::QUERY_MINI_BIO, 'MiniBio', ['id' => "nm$this->imdbID"]);
            if (!isset($data->name)) {
                return $this->bioBio;
            }
            if (
                isset($data->name->bios->edges) &&
                is_array($data->name->bios->edges) &&
                count($data->name->bios->edges) > 0
            ) {
                foreach ($data->name->bios->edges as $edge) {
                    $this->bioBio[] = [
                        'desc' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) ?
                            $edge->node->text->plainText : null,
                        'author' => isset($edge->node->author->plainText) && is_string($edge->node->author->plainText) ?
                            $edge->node->author->plainText : null
                    ];
                }
            }
        }
        return $this->bioBio;
    }

    /**
     * Get the trivia.
     *
     * @return string[] Trivias
     * @see IMDB person page /bio
     */
    public function trivia(): array
    {
        if ($this->bioTrivia === []) {
            $this->bioTrivia = $this->dataParse('trivia', $this->bioTrivia);
        }
        return $this->bioTrivia;
    }

    /**
     * Get the personal quotes.
     *
     * @return string[] Quotes
     * @see IMDB person page /bio
     */
    public function quotes(): array
    {
        if ($this->bioQuotes === []) {
            $this->bioQuotes = $this->dataParse('quotes', $this->bioQuotes);
        }
        return $this->bioQuotes;
    }

    /**
     * Get the trademarks of the person.
     *
     * @return string[] Trademarks
     * @see IMDB person page /bio
     */
    public function trademark(): array
    {
        if ($this->bioTrademark === []) {
            $this->bioTrademark = $this->dataParse('trademarks', $this->bioTrademark);
        }
        return $this->bioTrademark;
    }

    /**
     * Get the salary list.
     *
     * @phpstan-return list<SalaryDef>
     * @see IMDB person page /bio
     */
    public function salary(): array
    {
        if ($this->bioSalary === []) {
            $data = $this->graphQlGetAll('Salaries', 'titleSalaries', NameQueries::FRAGMENT_SALARY);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $comments = [];
                    if (isset($edge->node->attributes) && is_array($edge->node->attributes)) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                                $comments[] = $attribute->text;
                            }
                        }
                    }
                    $this->bioSalary[] = [
                        'imdb' => NameHydrator::stripPrefixOrNull($edge->node->title->id ?? null, 'tt'),
                        'name' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text) ?
                            $edge->node->title->titleText->text : null,
                        'year' => isset($edge->node->title->releaseYear->year) && is_string($edge->node->title->releaseYear->year) ?
                            $edge->node->title->releaseYear->year : (isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year) ?
                                (string) $edge->node->title->releaseYear->year : null),
                        'amount' => isset($edge->node->amount->amount) && (is_string($edge->node->amount->amount) || is_int($edge->node->amount->amount)) ?
                            (string) $edge->node->amount->amount : null,
                        'currency' => isset($edge->node->amount->currency) && is_string($edge->node->amount->currency) ?
                            $edge->node->amount->currency : null,
                        'comment' => $comments
                    ];
                }
            }
        }
        return $this->bioSalary;
    }

    /**
     * Other works of this person.
     *
     * @phpstan-return list<array{
     *     category: string|null,
     *     fromDate: array{
     *         day: int|null,
     *         month: int|null,
     *         year: int|null
     *     }|null,
     *     toDate: array{
     *         day: int|null,
     *         month: int|null,
     *         year: int|null
     *     }|null,
     *     text: string|null
     * }>
     * @see IMDB person page /otherworks
     */
    public function otherWorks(): array
    {
        if ($this->otherWorks === []) {
            $data = $this->graphQlGetAll('OtherWorks', 'otherWorks', NameQueries::FRAGMENT_OTHER_WORKS);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $this->otherWorks[] = [
                        'category' => isset($edge->node->category->text) && is_string($edge->node->category->text) ?
                            $edge->node->category->text : null,
                        'fromDate' => NameHydrator::extractSimpleDate($edge->node->fromDate ?? null),
                        'toDate' => NameHydrator::extractSimpleDate($edge->node->toDate ?? null),
                        'text' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) ?
                            $edge->node->text->plainText : null
                    ];
                }
            }
        }
        return $this->otherWorks;
    }

    /**
     * Parse trivia, quotes, and trademarks.
     *
     * @param string $name GraphQL field name ('trivia', 'quotes', or 'trademarks')
     * @param string[] $arrayName Accumulator array
     * @return string[]
     */
    protected function dataParse(string $name, array $arrayName): array
    {
        $data = $this->graphQlGetAll('Data', $name, NameQueries::FRAGMENT_DATA);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                if (isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) && $edge->node->text->plainText !== '') {
                    $arrayName[] = $edge->node->text->plainText;
                }
            }
        }
        return $arrayName;
    }

    /**
     * Parse children, parents, or other relatives.
     *
     * @param string $name Relationship filter ('CHILDREN', 'PARENTS', or 'OTHERS')
     * @param list<RelativeDef> $arrayName Accumulator array
     * @phpstan-return list<RelativeDef>
     */
    protected function nameDetailsParse(string $name, array $arrayName): array
    {
        $filter = ', filter: {relationshipTypes: ' . $name . '}';
        $data = $this->graphQlGetAll('Data', 'relations', NameQueries::FRAGMENT_RELATIONS, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                if (!isset($edge->node->relationName->name) && !isset($edge->node->relationName->nameText)) {
                    continue;
                }
                if (isset($edge->node->relationName->name) && is_object($edge->node->relationName->name)) {
                    $id = NameHydrator::stripPrefixOrNull($edge->node->relationName->name->id ?? null, 'nm');
                    $relName = isset($edge->node->relationName->name->nameText->text) && is_string($edge->node->relationName->name->nameText->text) ?
                        $edge->node->relationName->name->nameText->text : null;
                } else {
                    $id = null;
                    $relName = isset($edge->node->relationName->nameText) && is_string($edge->node->relationName->nameText) ?
                        $edge->node->relationName->nameText : null;
                }
                $arrayName[] = [
                    'imdb' => $id,
                    'name' => $relName,
                    'relType' => isset($edge->node->relationshipType->text) && is_string($edge->node->relationshipType->text) ?
                        $edge->node->relationshipType->text : null
                ];
            }
        }
        return $arrayName;
    }
}
