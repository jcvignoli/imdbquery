<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Chart;
use Imdb\Chart\ChartHydrator;
use Imdb\Chart\ChartQueries;
use Imdb\Chart\Components\BoxOfficeChart;
use Imdb\Chart\Components\NameCharts;
use Imdb\Chart\Components\TitleCharts;
use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use stdClass;

/**
 * Tests for Chart architecture: ChartQueries, ChartHydrator, components, and delegation.
 *
 * @see \Imdb\Chart
 */
class ChartTest extends TestCase
{
    /**
     * Verify ChartQueries constants and dynamic builders.
     *
     * @return void
     */
    public function testChartQueriesConstantsAndBuilders(): void
    {
        $reflection = new ReflectionClass(ChartQueries::class);
        $constants = $reflection->getConstants();

        $this->assertCount(3, $constants);
        foreach ($constants as $name => $value) {
            $this->assertIsString($value, "Constant {$name} must be a string");
            $this->assertNotSame('', trim($value), "Constant {$name} must not be empty");
        }

        $top250 = ChartQueries::buildTop250TitleQuery('TOP_250');
        $this->assertStringContainsString('rankingsChartType: TOP_250', $top250);

        $popular = ChartQueries::buildMostPopularTitleQuery('MOST_POPULAR_MOVIES', 'Horror');
        $this->assertStringContainsString('chartType: MOST_POPULAR_MOVIES', $popular);
        $this->assertStringContainsString('genreConstraint:{allGenreIds:["Horror"]}', $popular);
    }

    /**
     * Verify Chart component accessors return fresh stateless instances.
     *
     * @return void
     */
    public function testComponentAccessorsReturnFreshInstances(): void
    {
        $chart = new Chart(new Config());
        $this->assertNotSame($chart->titles(), $chart->titles());
        $this->assertNotSame($chart->names(), $chart->names());
        $this->assertNotSame($chart->boxOffice(), $chart->boxOffice());
    }

    /**
     * Verify TitleCharts hydrates mocked Top250Title and MostPopularTitle responses.
     *
     * @return void
     */
    public function testTitleChartsHydratesMockedResponses(): void
    {
        $top250Response = (object) [
            'titleChartRankings' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'item' => (object) [
                                'id' => 'tt0111161',
                                'titleText' => (object) ['text' => 'The Shawshank Redemption'],
                                'releaseYear' => (object) ['year' => 1994],
                                'ratingsSummary' => (object) [
                                    'topRanking' => (object) ['rank' => 1],
                                    'aggregateRating' => 9.3,
                                    'voteCount' => 2900000,
                                ],
                                'primaryImage' => (object) [
                                    'url' => 'https://example.com/shawshank.jpg',
                                    'width' => 1000,
                                    'height' => 1500,
                                ],
                                'runtime' => (object) [
                                    'seconds' => 8520,
                                    'displayableProperty' => (object) [
                                        'value' => (object) ['plainText' => '2h 22m'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$top250Response]);

        $component = new TitleCharts($graphql, new Image(), 140, 207);
        $results = $component->top250Title();

        $this->assertCount(1, $results);
        $this->assertSame('The Shawshank Redemption', $results[0]['title']);
        $this->assertSame('0111161', $results[0]['imdbid']);
        $this->assertSame(1994, $results[0]['year']);
        $this->assertSame(1, $results[0]['rank']);
        $this->assertSame(9.3, $results[0]['rating']);
        $this->assertSame(2900000, $results[0]['votes']);
        $this->assertSame(8520, $results[0]['runtimeSeconds']);
        $this->assertSame('2h 22m', $results[0]['runtimeText']);
        $this->assertNotNull($results[0]['imgUrl']);
    }

    /**
     * Verify NameCharts hydrates mocked MostPopularName responses.
     *
     * @return void
     */
    public function testNameChartsHydratesMockedResponses(): void
    {
        $popularNameResponse = (object) [
            'chartNames' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'id' => 'nm0000206',
                            'rank' => 5,
                            'nameText' => (object) ['text' => 'Keanu Reeves'],
                            'creditCategories' => [
                                (object) ['category' => (object) ['text' => 'Actor']],
                            ],
                            'knownFor' => (object) [
                                'edges' => [
                                    (object) [
                                        'node' => (object) [
                                            'title' => (object) [
                                                'id' => 'tt0133093',
                                                'titleText' => (object) ['text' => 'The Matrix'],
                                                'releaseYear' => (object) ['year' => 1999],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            'primaryImage' => null,
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$popularNameResponse]);

        $component = new NameCharts($graphql, new Image(), 140, 207);
        $results = $component->mostPopularName();

        $this->assertCount(1, $results);
        $this->assertSame('Keanu Reeves', $results[0]['name']);
        $this->assertSame('0000206', $results[0]['imdbid']);
        $this->assertSame(5, $results[0]['rank']);
        $this->assertSame(['Actor'], $results[0]['credits']);
        $this->assertSame(['id' => '0133093', 'title' => 'The Matrix', 'year' => 1999], $results[0]['knownFor']);
        $this->assertNull($results[0]['imgUrl']);
    }

    /**
     * Verify BoxOfficeChart hydrates mocked responses and datediffInWeeks calculates week spans accurately.
     *
     * @return void
     */
    public function testBoxOfficeChartAndDateDiffInWeeks(): void
    {
        $boxOfficeResponse = (object) [
            'boxOfficeWeekendChart' => (object) [
                'weekendStartDate' => '2025-01-10',
                'weekendEndDate' => '2025-01-12',
                'entries' => [
                    (object) [
                        'title' => (object) [
                            'id' => 'tt0133093',
                            'titleText' => (object) ['text' => 'The Matrix'],
                            'releaseDate' => (object) ['day' => 31, 'month' => 3, 'year' => 1999],
                            'ratingsSummary' => (object) ['aggregateRating' => 8.7, 'voteCount' => 2000000],
                            'primaryImage' => null,
                            'lifetimeGross' => (object) [
                                'total' => (object) ['amount' => 171479930, 'currency' => 'USD'],
                            ],
                        ],
                        'weekendGross' => (object) [
                            'total' => (object) ['amount' => 27788331, 'currency' => 'USD'],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$boxOfficeResponse]);

        $component = new BoxOfficeChart($graphql, new Image(), 140, 207);
        $results = $component->topBoxOffice();

        $this->assertSame('2025-01-10', $results['weekendStartDate']);
        $this->assertSame('2025-01-12', $results['weekendEndDate']);
        $this->assertCount(1, $results['titles']);
        $this->assertSame('0133093', $results['titles'][0]['id']);
        $this->assertSame(171479930, $results['titles'][0]['LifetimeGrossAmount']);

        $chart = new Chart(new Config());
        $this->assertSame(2, $chart->datediffInWeeks('01/01/2025', '01/15/2025'));
        $this->assertSame(0, ChartHydrator::datediffInWeeks('invalid', '01/15/2025'));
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
