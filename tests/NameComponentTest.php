<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Name;
use Imdb\Name\Components\NameSearchExecutor;
use Imdb\Name\NameHydrator;
use Imdb\NameSearch;
use Imdb\NameSearchAdvanced;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Tests for Name, NameSearch, NameSearchAdvanced component delegation and NameHydrator helpers.
 *
 * @see \Imdb\Name
 * @see \Imdb\NameSearch
 * @see \Imdb\NameSearchAdvanced
 */
class NameComponentTest extends TestCase
{
    private Config $config;
    private Name $person;

    /**
     * Set up a Name instance configured with local cache settings.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->config = new Config();
        $this->config->cacheDir = dirname(__DIR__) . '/demo/cache';
        $this->config->cacheUse = true;
        $this->config->cacheStore = false;
        $this->config->cacheUseZip = true;
        $this->config->cacheExpire = 0;

        $this->person = new Name('0000206', $this->config);
    }

    /**
     * Verify Name component accessors return lazy singletons of the expected types.
     *
     * @return void
     */
    public function testNameComponentAccessorsAreLazySingletons(): void
    {
        $this->assertSame($this->person->profile(), $this->person->profile());
        $this->assertSame($this->person->media(), $this->person->media());
        $this->assertSame($this->person->biography(), $this->person->biography());
        $this->assertSame($this->person->publicity(), $this->person->publicity());
        $this->assertSame($this->person->credits(), $this->person->credits());
    }

    /**
     * Verify Name::fromSearchResult populates name() without GraphQL calls and awardFilter delegates cleanly.
     *
     * @return void
     */
    public function testFromSearchResultAndAwardFilterDelegation(): void
    {
        $person = Name::fromSearchResult('0000206', 'Keanu Reeves', $this->config);
        $this->assertSame('Keanu Reeves', $person->name());

        $this->assertSame(
            $this->person->awardFilter(true, 'ev0000003'),
            $this->person->credits()->awardFilter(true, 'ev0000003')
        );
        $this->assertSame(
            ', sort: {by: PRESTIGIOUS, order: DESC}, filter:{wins:WINS_ONLY, events:"ev0000003"}',
            $this->person->awardFilter(true, 'ev0000003')
        );
    }

    /**
     * Verify NameSearch and NameSearchAdvanced component accessors are lazy singletons and validate constraints.
     *
     * @return void
     */
    public function testNameSearchAndAdvancedComponents(): void
    {
        $nameSearch = new NameSearch($this->config);
        $this->assertSame($nameSearch->executor(), $nameSearch->executor());

        $advanced = new NameSearchAdvanced($this->config);
        $this->assertSame($advanced->constraints(), $advanced->constraints());
        $this->assertSame($advanced->executor(), $advanced->executor());

        // Empty parameters return empty constraints and empty search results without querying
        $this->assertSame('', $advanced->constraints()->build('', '', '', '', '', '', ''));
        $this->assertSame([], $advanced->advancedNameSearch());

        $built = $advanced->constraints()->build(
            'Keanu',
            '--09-02',
            '1960-01-01',
            '1970-12-31',
            '',
            '',
            'Beirut'
        );
        $this->assertStringContainsString('nameTextConstraint: {searchTerm: "Keanu"}', $built);
        $this->assertStringContainsString('birthDateRange: {start:"1960-01-01"end:"1970-12-31"}', $built);
        $this->assertStringContainsString('birthday:"--09-02"', $built);
        $this->assertStringContainsString('birthPlaceConstraint: {birthPlace: "Beirut"}', $built);
        $this->assertStringContainsString('explicitContentConstraint: {explicitContentFilter: INCLUDE_ADULT}', $built);
    }

    /**
     * Verify NameSearchExecutor hydrates mocked GraphQL search results into Name instances.
     *
     * @return void
     */
    public function testNameSearchExecutorHydratesMockedResponse(): void
    {
        $mockResponse = (object) [
            'mainSearch' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'entity' => (object) [
                                'id' => 'nm0000206',
                                'nameText' => (object) ['text' => 'Keanu Reeves'],
                                'knownFor' => (object) [
                                    'edges' => [
                                        (object) [
                                            'node' => (object) [
                                                'credit' => (object) [
                                                    'title' => (object) [
                                                        'titleText' => (object) ['text' => 'The Matrix'],
                                                        'releaseYear' => (object) ['year' => 1999],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                                'primaryProfessions' => [
                                    (object) [
                                        'category' => (object) ['text' => 'Actor'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createMock(GraphQL::class);
        $graphql->expects($this->once())
            ->method('query')
            ->willReturn($mockResponse);

        $cache = self::createStub(CacheInterface::class);
        $executor = new NameSearchExecutor($graphql, $this->config, new NullLogger(), $cache);
        $results = $executor->search('Keanu Reeves');

        $this->assertCount(1, $results);
        $this->assertSame('0000206', $results[0]['id']);
        $this->assertSame('Keanu Reeves', $results[0]['name']);
        $this->assertSame(['title' => 'The Matrix', 'titleYear' => 1999], $results[0]['knownFor']);
        $this->assertSame('Actor', $results[0]['primaryProfession']);
        $this->assertSame('Keanu Reeves', $results[0]['nameSearchObject']->name());
    }

    /**
     * Verify NameHydrator pure helper methods normalize prefixes, dates, and category names.
     *
     * @return void
     */
    public function testNameHydratorHelpers(): void
    {
        $this->assertSame('0000206', NameHydrator::stripPrefix('nm0000206', 'nm'));
        $this->assertSame('', NameHydrator::stripPrefix(null, 'nm'));
        $this->assertSame('0133093', NameHydrator::stripPrefixOrNull('tt0133093', 'tt'));
        $this->assertNull(NameHydrator::stripPrefixOrNull(null, 'tt'));

        $this->assertSame('September', NameHydrator::formatMonthName(9));
        $this->assertNull(NameHydrator::formatMonthName(0));
        $this->assertNull(NameHydrator::formatMonthName(null));

        $dateComponents = NameHydrator::extractDateComponents((object) ['day' => 2, 'month' => 9, 'year' => 1964]);
        $this->assertSame(['day' => 2, 'month' => 'September', 'mon' => 9, 'year' => 1964], $dateComponents);

        $simpleDate = NameHydrator::extractSimpleDate((object) ['day' => 15, 'month' => 3, 'year' => 2020]);
        $this->assertSame(['day' => 15, 'month' => 3, 'year' => 2020], $simpleDate);

        $this->assertSame('archiveFootage', NameHydrator::camelCaseCategory('archive_footage'));
        $this->assertSame('unknown', NameHydrator::camelCaseCategory(null));
    }
}
