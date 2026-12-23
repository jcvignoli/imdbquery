<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Calendar;
use Imdb\Calendar\CalendarQueries;
use Imdb\Calendar\CalendarHydrator;
use Imdb\Config;
use Imdb\Image;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use stdClass;

/**
 * Deterministic tests for Calendar, CalendarQueries, CalendarHydrator, and Calendar components.
 *
 * @see \Imdb\Calendar
 */
class CalendarTest extends TestCase
{
    /**
     * Verify CalendarQueries builders produce valid GraphQL queries.
     */
    public function testCalendarQueriesBuilders(): void
    {
        $comingSoon = CalendarQueries::buildComingSoonQuery(
            'MOVIE',
            'true',
            'US',
            '2026-01-01',
            '2027-01-01'
        );
        $this->assertStringContainsString('query ComingSoon {', $comingSoon);
        $this->assertStringContainsString('comingSoonType: MOVIE', $comingSoon);
        $this->assertStringContainsString('regionOverride: "US"', $comingSoon);
        $this->assertStringContainsString('releasingOnOrAfter: "2026-01-01"', $comingSoon);

        $streaming = CalendarQueries::buildComingSoonStreamingQuery('549391228', 'POPULARITY', 'ASC');
        $this->assertStringContainsString('query ComingSoonStreaming {', $streaming);
        $this->assertStringContainsString('list(id: "ls549391228")', $streaming);
        $this->assertStringContainsString('sort: {by: POPULARITY, order: ASC}', $streaming);
    }

    /**
     * Verify CalendarHydrator date formatting and edge hydration.
     */
    public function testCalendarHydrator(): void
    {
        $this->assertSame('3/31/1999', CalendarHydrator::buildDateString(['month' => '3', 'day' => '31', 'year' => '1999']));
        $this->assertFalse(CalendarHydrator::buildDateString(['month' => '3', 'day' => '', 'year' => '1999']));

        $image = new Image();

        $edge = json_decode((string) json_encode([
            'node' => [
                'id' => 'tt0133093',
                'titleText' => ['text' => 'The Matrix'],
                'releaseDate' => ['month' => 3, 'day' => 31, 'year' => 1999],
                'titleGenres' => [
                    'genres' => [
                        ['genre' => ['text' => 'Action']],
                        ['genre' => ['text' => 'Sci-Fi']],
                    ],
                ],
                'principalCredits' => [
                    [
                        'credits' => [
                            ['name' => ['nameText' => ['text' => 'Keanu Reeves']]],
                        ],
                    ],
                ],
                'primaryImage' => null,
            ],
        ]));
        $this->assertInstanceOf(stdClass::class, $edge);

        $hydrated = CalendarHydrator::hydrateComingSoonEdge($edge, $image, 190, 281);
        $this->assertNotNull($hydrated);
        $this->assertSame('3/31/1999', $hydrated['releaseDate']);
        $this->assertSame('The Matrix', $hydrated['item']['title']);
        $this->assertSame('0133093', $hydrated['item']['imdbid']);
        $this->assertSame(['Action', 'Sci-Fi'], $hydrated['item']['genres']);
        $this->assertSame(['Keanu Reeves'], $hydrated['item']['cast']);
        $this->assertSame('', $hydrated['item']['imgUrl']);
    }

    /**
     * Verify Calendar component delegation and comingSoon/comingSoonStreaming using an in-memory PSR-16 cache.
     */
    public function testCalendarComponentDelegationWithInMemoryCache(): void
    {
        $comingSoonPayload = json_encode([
            'comingSoon' => [
                'edges' => [
                    [
                        'node' => [
                            'id' => 'tt0133093',
                            'titleText' => ['text' => 'The Matrix'],
                            'releaseDate' => ['month' => 3, 'day' => 31, 'year' => 1999],
                            'titleGenres' => ['genres' => [['genre' => ['text' => 'Sci-Fi']]]],
                            'principalCredits' => [
                                ['credits' => [['name' => ['nameText' => ['text' => 'Keanu Reeves']]]]],
                            ],
                            'primaryImage' => null,
                        ],
                    ],
                ],
            ],
        ]);

        $streamingPayload = json_encode([
            'list' => [
                'id' => 'ls549391228',
                'createdDate' => '2026-01-01',
                'lastModifiedDate' => '2026-01-02',
                'name' => ['originalText' => 'Netflix Releases'],
                'items' => [
                    'edges' => [
                        [
                            'node' => [
                                'description' => ['originalText' => ['plainText' => 'Streaming soon']],
                                'item' => [
                                    'id' => 'tt0133093',
                                    'titleText' => ['text' => 'The Matrix'],
                                    'releaseYear' => ['year' => 1999],
                                    'titleType' => ['text' => 'Movie'],
                                    'runtime' => ['seconds' => 8160],
                                    'ratingsSummary' => ['aggregateRating' => 8.7, 'voteCount' => 2300000],
                                    'metacritic' => ['metascore' => ['score' => 73]],
                                    'plot' => ['plotText' => ['plainText' => 'Hacker discovers the Matrix.']],
                                    'principalCredits' => [
                                        [
                                            'category' => ['text' => 'Cast'],
                                            'credits' => [
                                                ['name' => ['id' => 'nm0000206', 'nameText' => ['text' => 'Keanu Reeves']]],
                                            ],
                                        ],
                                    ],
                                    'primaryImage' => null,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $cache = new class ((string) $comingSoonPayload, (string) $streamingPayload) implements CacheInterface {
            public function __construct(
                private readonly string $comingSoonJson,
                private readonly string $streamingJson
            ) {
            }

            public function get(string $key, mixed $default = null): mixed
            {
                if (str_starts_with($key, 'gql.ComingSoonStreaming.')) {
                    return $this->streamingJson;
                }
                if (str_starts_with($key, 'gql.ComingSoon.')) {
                    return $this->comingSoonJson;
                }
                return $default;
            }

            public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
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
             */
            public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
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

        $config = new Config();
        $calendar = new Calendar($config, null, $cache);

        $this->assertNotSame($calendar->releases(), $calendar->releases());
        $this->assertNotSame($calendar->streaming(), $calendar->streaming());

        $comingSoon = $calendar->comingSoon('US', 'MOVIE');
        $this->assertSame($comingSoon, $calendar->releases()->comingSoon('US', 'MOVIE'));
        $this->assertArrayHasKey('3/31/1999', $comingSoon);
        $this->assertSame('The Matrix', $comingSoon['3/31/1999'][0]['title']);
        $this->assertSame('0133093', $comingSoon['3/31/1999'][0]['imdbid']);

        $streaming = $calendar->comingSoonStreaming('549391228');
        $this->assertSame($streaming, $calendar->streaming()->comingSoonStreaming('549391228'));
        $this->assertArrayHasKey('listId', $streaming);
        $this->assertSame('549391228', $streaming['listId']);
        $this->assertSame('Netflix Releases', $streaming['listName']);
        $this->assertCount(1, $streaming['items']);
        $this->assertSame('The Matrix', $streaming['items'][0]['title']);
        $this->assertSame('0000206', $streaming['items'][0]['credits']['Cast'][0]['nameId']);
    }
}
