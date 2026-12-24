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
use Imdb\Image;
use Imdb\Trailers;
use Imdb\Trailers\Components\RecentTrailers;
use Imdb\Trailers\Components\TrendingTrailers;
use Imdb\Trailers\TrailersHydrator;
use Imdb\Trailers\TrailersQueries;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use stdClass;

/**
 * Tests for Trailers architecture: TrailersQueries, TrailersHydrator, components, and delegation.
 *
 * @see \Imdb\Trailers
 */
class TrailersTest extends TestCase
{
    /**
     * Verify TrailersQueries constants are non-empty and preserve exact query hashes.
     *
     * @return void
     */
    public function testTrailersQueriesConstants(): void
    {
        $reflection = new ReflectionClass(TrailersQueries::class);
        $constants = $reflection->getConstants();

        $this->assertCount(2, $constants);
        foreach ($constants as $name => $value) {
            $this->assertIsString($value, "Constant {$name} must be a string");
            $this->assertNotSame('', trim($value), "Constant {$name} must not be empty");
        }

        $this->assertStringContainsString('query RecentVideo', TrailersQueries::QUERY_RECENT_VIDEO);
        $this->assertStringContainsString('query TrendingVideo', TrailersQueries::QUERY_TRENDING_VIDEO);
    }

    /**
     * Verify Trailers component accessors return fresh stateless instances.
     *
     * @return void
     */
    public function testComponentAccessorsReturnFreshInstances(): void
    {
        $trailers = new Trailers(new Config());
        $this->assertNotSame($trailers->recent(), $trailers->recent());
        $this->assertNotSame($trailers->trending(), $trailers->trending());
    }

    /**
     * Verify RecentTrailers hydrates mocked GraphQL response correctly.
     *
     * @return void
     */
    public function testRecentTrailersHydratesMockedResponse(): void
    {
        $mockResponse = (object) [
            'recentVideos' => (object) [
                'videos' => [
                    (object) [
                        'id' => 'vi1234567',
                        'createdDate' => '2025-01-15T10:00:00Z',
                        'runtime' => (object) ['value' => 135],
                        'name' => (object) ['value' => 'Official Trailer'],
                        'primaryTitle' => (object) [
                            'id' => 'tt0133093',
                            'titleText' => (object) ['text' => 'The Matrix'],
                            'releaseDate' => (object) [
                                'displayableProperty' => (object) [
                                    'value' => (object) ['plainText' => 'March 31, 1999'],
                                ],
                            ],
                            'primaryImage' => (object) [
                                'url' => 'https://example.com/poster.jpg',
                                'width' => 1000,
                                'height' => 1500,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$mockResponse]);

        $component = new RecentTrailers($graphql, new Image(), 140, 207);
        $results = $component->recentVideo();

        $this->assertCount(1, $results);
        $this->assertSame('1234567', $results[0]['videoId']);
        $this->assertSame('0133093', $results[0]['titleId']);
        $this->assertSame('The Matrix', $results[0]['title']);
        $this->assertSame('2025-01-15T10:00:00Z', $results[0]['trailerCreateDate']);
        $this->assertSame(135, $results[0]['trailerRuntime']);
        $this->assertSame('https://www.imdb.com/video/vi1234567/', $results[0]['playbackUrl']);
        $this->assertNotNull($results[0]['thumbnailUrl']);
        $this->assertSame('March 31, 1999', $results[0]['releaseDate']);
        $this->assertSame('Official Trailer', $results[0]['contentType']);
    }

    /**
     * Verify TrendingTrailers hydrates mocked GraphQL response and skips entries without a trailer ID.
     *
     * @return void
     */
    public function testTrendingTrailersHydratesMockedResponseAndSkipsMissingVideoId(): void
    {
        $mockResponse = (object) [
            'trendingTitles' => (object) [
                'titles' => [
                    (object) [
                        'id' => 'tt0000001',
                        'titleText' => (object) ['text' => 'Skipped Title'],
                        'latestTrailer' => null,
                    ],
                    (object) [
                        'id' => 'tt0133093',
                        'titleText' => (object) ['text' => 'The Matrix'],
                        'releaseDate' => (object) [
                            'displayableProperty' => (object) [
                                'value' => (object) ['plainText' => 'March 31, 1999'],
                            ],
                        ],
                        'primaryImage' => (object) [
                            'url' => 'https://example.com/poster.jpg',
                            'width' => 1000,
                            'height' => 1500,
                        ],
                        'latestTrailer' => (object) [
                            'id' => 'vi7654321',
                            'createdDate' => '2025-01-16T12:00:00Z',
                            'runtime' => (object) ['value' => 120],
                            'name' => (object) ['value' => 'Trailer 1'],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$mockResponse]);

        $component = new TrendingTrailers($graphql, new Image(), 140, 207);
        $results = $component->trendingVideo();

        $this->assertCount(1, $results);
        $this->assertSame('7654321', $results[0]['videoId']);
        $this->assertSame('0133093', $results[0]['titleId']);
        $this->assertSame('The Matrix', $results[0]['title']);
        $this->assertSame(120, $results[0]['trailerRuntime']);
        $this->assertSame('https://www.imdb.com/video/vi7654321/', $results[0]['playbackUrl']);
        $this->assertNotNull($results[0]['thumbnailUrl']);
        $this->assertSame('March 31, 1999', $results[0]['releaseDate']);
        $this->assertSame('Trailer 1', $results[0]['contentType']);
    }

    /**
     * Verify TrailersHydrator::buildThumbUrl returns null when image data is absent.
     *
     * @return void
     */
    public function testHydratorBuildThumbUrlReturnsNullWhenMissing(): void
    {
        $this->assertNull(TrailersHydrator::buildThumbUrl(null, new Image(), 140, 207));
        $this->assertNull(TrailersHydrator::buildThumbUrl((object) ['url' => ''], new Image(), 140, 207));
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
