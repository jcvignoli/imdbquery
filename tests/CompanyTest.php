<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Company;
use Imdb\Company\CompanyHydrator;
use Imdb\Company\CompanyQueries;
use Imdb\Company\Components\CompanyProfile;
use Imdb\Company\Components\CompanySearchExecutor;
use Imdb\CompanySearch;
use Imdb\Config;
use Imdb\GraphQL;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use stdClass;

/**
 * Tests for Company and CompanySearch architecture: queries, hydrator, components, and delegation.
 *
 * @see \Imdb\Company
 * @see \Imdb\CompanySearch
 */
class CompanyTest extends TestCase
{
    /**
     * Verify CompanyQueries builds expected GraphQL queries.
     *
     * @return void
     */
    public function testCompanyQueriesBuilders(): void
    {
        $infoQuery = CompanyQueries::buildCompanyInfoQuery('co0002663');
        $this->assertStringContainsString('company(id: "co0002663")', $infoQuery);
        $this->assertStringContainsString('knownForTitles(first: 9999)', $infoQuery);

        $searchQuery = CompanyQueries::buildCompanySearchQuery(15, '  warner brothers  ');
        $this->assertStringContainsString('first: 15', $searchQuery);
        $this->assertStringContainsString('searchTerm: "warner brothers"', $searchQuery);
        $this->assertStringContainsString('type: COMPANY', $searchQuery);
    }

    /**
     * Verify Company and CompanySearch component accessors return fresh stateless instances.
     *
     * @return void
     */
    public function testComponentAccessorsReturnFreshInstances(): void
    {
        $config = new Config();
        $company = new Company($config);
        $companySearch = new CompanySearch($config);

        $this->assertNotSame($company->profile(), $company->profile());
        $this->assertNotSame($companySearch->executor(), $companySearch->executor());
    }

    /**
     * Verify CompanyProfile hydrates a mocked GraphQL response and handles missing company data.
     *
     * @return void
     */
    public function testCompanyProfileHydratesMockedResponse(): void
    {
        $companyResponse = (object) [
            'company' => (object) [
                'id' => 'co0002663',
                'companyText' => (object) ['text' => 'Warner Bros.'],
                'country' => (object) ['text' => 'United States'],
                'companyTypes' => [
                    (object) ['text' => 'Production'],
                    (object) ['text' => ''],
                ],
                'keyStaff' => (object) [
                    'edges' => [
                        (object) [
                            'node' => (object) [
                                'name' => (object) [
                                    'id' => 'nm0000001',
                                    'nameText' => (object) ['text' => 'Jane Doe'],
                                ],
                                'summary' => (object) [
                                    'employment' => [
                                        (object) [
                                            'title' => (object) ['text' => 'Executive'],
                                            'occupation' => (object) ['text' => 'President'],
                                            'branch' => (object) ['text' => 'Film'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'knownForTitles' => (object) [
                    'edges' => [
                        (object) [
                            'node' => (object) [
                                'title' => (object) [
                                    'id' => 'tt0133093',
                                    'titleText' => (object) ['text' => 'The Matrix'],
                                ],
                                'summary' => (object) [
                                    'countries' => [
                                        (object) ['text' => 'United States'],
                                        (object) ['text' => ''],
                                    ],
                                    'jobs' => [
                                        (object) [
                                            'category' => (object) ['text' => 'Production'],
                                            'job' => (object) ['text' => 'Distributor'],
                                        ],
                                    ],
                                    'yearRange' => (object) [
                                        'year' => 1999,
                                        'endYear' => null,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'affiliations' => (object) [
                    'edges' => [
                        (object) [
                            'node' => (object) [
                                'company' => (object) [
                                    'companyText' => (object) ['text' => 'WarnerMedia'],
                                ],
                                'text' => 'Parent company',
                            ],
                        ],
                    ],
                ],
                'meterRanking' => (object) [
                    'currentRank' => 4,
                    'rankChange' => (object) [
                        'changeDirection' => 'UP',
                        'difference' => 2,
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$companyResponse, (object) []]);

        $profile = new CompanyProfile($graphql);
        $info = $profile->companyInfo('co0002663');
        $this->assertArrayHasKey('id', $info);

        $this->assertSame('0002663', $info['id']);
        $this->assertSame('Warner Bros.', $info['name']);
        $this->assertSame('United States', $info['country']);
        $this->assertSame(['Production'], $info['type']);
        $this->assertSame(['currentRank' => 4, 'changeDirection' => 'UP', 'difference' => 2], $info['meterRanking']);
        $this->assertCount(1, $info['keyStaff']);
        $this->assertSame('0000001', $info['keyStaff'][0]['id']);
        $this->assertSame('Jane Doe', $info['keyStaff'][0]['name']);
        $this->assertSame('Executive', $info['keyStaff'][0]['employments'][0]['employmentTitle']);
        $this->assertCount(1, $info['knownFor']);
        $this->assertSame('0133093', $info['knownFor'][0]['id']);
        $this->assertSame('The Matrix', $info['knownFor'][0]['name']);
        $this->assertSame(['United States'], $info['knownFor'][0]['countries']);
        $this->assertSame(1999, $info['knownFor'][0]['year']);
        $this->assertNull($info['knownFor'][0]['endYear']);
        $this->assertCount(1, $info['affiliations']);
        $this->assertSame('WarnerMedia', $info['affiliations'][0]['companyName']);
        $this->assertSame('Parent company', $info['affiliations'][0]['description']);

        $this->assertSame([], $profile->companyInfo('co9999999'));
    }

    /**
     * Verify CompanySearchExecutor hydrates mocked responses and skips empty queries.
     *
     * @return void
     */
    public function testCompanySearchExecutorHydratesAndHandlesEmptyInput(): void
    {
        $searchResponse = (object) [
            'mainSearch' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'entity' => (object) [
                                'id' => 'co0002663',
                                'country' => (object) ['text' => 'United States'],
                                'companyText' => (object) ['text' => 'Warner Bros.'],
                                'companyTypes' => [
                                    (object) ['text' => 'Production'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$searchResponse]);

        $executor = new CompanySearchExecutor($graphql, new Config());

        $this->assertSame([], $executor->searchCompany('   '));

        $results = $executor->searchCompany('Warner Bros');
        $this->assertCount(1, $results);
        $this->assertSame('0002663', $results[0]['id']);
        $this->assertSame('Warner Bros.', $results[0]['name']);
        $this->assertSame('United States', $results[0]['country']);
        $this->assertSame('Production', $results[0]['type']);
    }

    /**
     * Verify CompanyHydrator helper edge cases.
     *
     * @return void
     */
    public function testCompanyHydratorEdgeCases(): void
    {
        $this->assertSame('0002663', CompanyHydrator::stripPrefix('co0002663', 'co'));
        $this->assertNull(CompanyHydrator::stripPrefix(null, 'co'));

        $hydrated = CompanyHydrator::hydrateCompanyInfo((object) [
            'id' => 'co0000001',
            'meterRanking' => (object) [
                'currentRank' => 10,
                'rankChange' => (object) [
                    'changeDirection' => 'INVALID',
                    'difference' => 0,
                ],
            ],
        ]);
        $this->assertSame('0000001', $hydrated['id']);
        $this->assertSame(
            ['currentRank' => 10, 'changeDirection' => null, 'difference' => 0],
            $hydrated['meterRanking']
        );
    }

    /**
     * Create a real GraphQL instance backed by an in-memory PSR-16 cache returning queued responses.
     *
     * @param list<stdClass> $responses
     * @return GraphQL
     */
    private function createGraphQL(array $responses): GraphQL
    {
        $cache = new class ($responses) implements CacheInterface {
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

        return new GraphQL($cache, new NullLogger(), new Config());
    }
}
