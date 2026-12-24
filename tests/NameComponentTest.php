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
use stdClass;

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
     * Verify media() returns a lazy singleton while stateless Name component accessors return fresh instances.
     *
     * @return void
     */
    public function testNameComponentAccessorLifecycle(): void
    {
        $this->assertNotSame($this->person->profile(), $this->person->profile());
        $this->assertSame($this->person->media(), $this->person->media());
        $this->assertNotSame($this->person->biography(), $this->person->biography());
        $this->assertNotSame($this->person->publicity(), $this->person->publicity());
        $this->assertNotSame($this->person->credits(), $this->person->credits());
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
     * Verify NameSearch and NameSearchAdvanced component accessors return fresh instances and validate constraints.
     *
     * @return void
     */
    public function testNameSearchAndAdvancedComponents(): void
    {
        $nameSearch = new NameSearch($this->config);
        $this->assertNotSame($nameSearch->executor(), $nameSearch->executor());

        $advanced = new NameSearchAdvanced($this->config);
        $this->assertNotSame($advanced->constraints(), $advanced->constraints());
        $this->assertNotSame($advanced->executor(), $advanced->executor());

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

        $graphql = new GraphQL($this->createFakeCache([$mockResponse]), new NullLogger(), $this->config);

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

    /**
     * Verify NameProfile::height() rounds imperial inches to 1 decimal and metric cm to nearest int.
     *
     * @return void
     */
    public function testNameProfileHeightRoundsImperialAndMetric(): void
    {
        $cache = $this->createFakeCache([
            (object) [
                'name' => (object) [
                    'height' => (object) [
                        'measurement' => (object) [
                            'value' => 189.4,
                        ],
                    ],
                ],
            ],
        ]);

        $name = new Name('0000206', new Config(), null, $cache);

        $height = $name->height();
        $this->assertSame(['imperial' => ['feet' => 6, 'inches' => 2.6], 'metric' => 189], $height);
    }

    /**
     * Verify NameBio::spouse() omits from/to date arrays and keeps dateText.
     *
     * @return void
     */
    public function testNameBioSpouseOmitsFromAndToDates(): void
    {
        $cache = $this->createFakeCache([
            (object) [
                'name' => (object) [
                    'spouses' => [
                        (object) [
                            'spouse' => (object) [
                                'name' => (object) ['id' => 'nm0000002'],
                                'asMarkdown' => (object) ['plainText' => 'Jane Doe'],
                            ],
                            'timeRange' => (object) [
                                'displayableProperty' => (object) [
                                    'value' => (object) ['plainText' => '1999 - present'],
                                ],
                            ],
                            'attributes' => [
                                (object) ['text' => '2 children'],
                                (object) ['text' => 'separated'],
                            ],
                            'current' => 'true',
                        ],
                    ],
                ],
            ],
        ]);

        $name = new Name('0000206', new Config(), null, $cache);

        $spouses = $name->spouse();
        $this->assertCount(1, $spouses);
        $this->assertArrayNotHasKey('from', $spouses[0]);
        $this->assertArrayNotHasKey('to', $spouses[0]);
        $this->assertSame('0000002', $spouses[0]['imdb']);
        $this->assertSame('Jane Doe', $spouses[0]['name']);
        $this->assertSame('1999 - present', $spouses[0]['dateText']);
        $this->assertSame(['separated'], $spouses[0]['comment']);
        $this->assertSame(2, $spouses[0]['children']);
        $this->assertSame('true', $spouses[0]['current']);
    }

    /**
     * Create an in-memory PSR-16 cache returning queued JSON-encoded responses.
     *
     * @param list<stdClass> $responses
     * @return CacheInterface
     */
    private function createFakeCache(array $responses): CacheInterface
    {
        return new class ($responses) implements CacheInterface {
            /** @var list<stdClass> */
            private array $queue;

            /** @param list<stdClass> $responses */
            public function __construct(array $responses)
            {
                $this->queue = $responses;
            }

            public function get(string $key, mixed $default = null): mixed
            {
                $next = array_shift($this->queue);
                return $next !== null ? json_encode($next) : $default;
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }

            public function delete(string $key): bool
            {
                return true;
            }

            public function clear(): bool
            {
                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }

            /**
             * @param iterable<mixed, mixed> $values
             * @param int|\DateInterval|null $ttl
             */
            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                return true;
            }

            public function has(string $key): bool
            {
                return false;
            }
        };
    }
}
