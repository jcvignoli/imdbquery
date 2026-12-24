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
use Imdb\Keyword\Components\KeywordSearchExecutor;
use Imdb\Keyword\KeywordHydrator;
use Imdb\Keyword\KeywordQueries;
use Imdb\KeywordSearch;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use stdClass;

/**
 * Tests for KeywordSearch architecture: queries, hydrator, executor component, and delegation.
 *
 * @see \Imdb\KeywordSearch
 */
class KeywordSearchTest extends TestCase
{
    /**
     * Verify KeywordQueries builds the expected GraphQL query.
     *
     * @return void
     */
    public function testKeywordQueriesBuilder(): void
    {
        $query = KeywordQueries::buildKeywordSearchQuery(15, '  sex drugs  ');
        $this->assertStringContainsString('first: 15', $query);
        $this->assertStringContainsString('searchTerm: "sex drugs"', $query);
        $this->assertStringContainsString('type: KEYWORD', $query);
    }

    /**
     * Verify KeywordSearch::executor() returns fresh stateless instances and handles empty input.
     *
     * @return void
     */
    public function testKeywordSearchComponentAccessorsAndEmptyInput(): void
    {
        $keywordSearch = new KeywordSearch(new Config());

        $this->assertNotSame($keywordSearch->executor(), $keywordSearch->executor());
        $this->assertSame([], $keywordSearch->searchKeyword('   '));
    }

    /**
     * Verify KeywordSearchExecutor hydrates mocked GraphQL responses and skips empty queries.
     *
     * @return void
     */
    public function testKeywordSearchExecutorHydratesAndHandlesEmptyInput(): void
    {
        $searchResponse = (object) [
            'mainSearch' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'entity' => (object) [
                                'id' => 'kw0001234',
                                'text' => (object) ['text' => 'nihilism'],
                                'titles' => (object) ['total' => 420],
                            ],
                        ],
                    ],
                    (object) [
                        'node' => (object) [
                            'entity' => (object) [
                                'id' => 'kw0005678',
                                'text' => (object) ['text' => 'sex and drugs'],
                                'titles' => (object) ['total' => 89],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $graphql = $this->createGraphQL([$searchResponse]);

        $executor = new KeywordSearchExecutor($graphql, new Config());

        $this->assertSame([], $executor->searchKeyword(''));

        $results = $executor->searchKeyword('nihilism');
        $this->assertSame([
            'nihilism' => [
                'keywordId' => '0001234',
                'totalTitles' => 420,
            ],
            'sexAndDrugs' => [
                'keywordId' => '0005678',
                'totalTitles' => 89,
            ],
        ], $results);
    }

    /**
     * Verify KeywordSearchExecutor returns empty array when mainSearch is missing and KeywordHydrator skips invalid edges.
     *
     * @return void
     */
    public function testKeywordHydratorEdgeCasesAndMissingResponse(): void
    {
        $graphql = $this->createGraphQL([(object) []]);

        $executor = new KeywordSearchExecutor($graphql, new Config());
        $this->assertSame([], $executor->searchKeyword('nihilism'));

        $hydrated = KeywordHydrator::hydrateKeywordSearchEdges([
            'invalid-edge',
            (object) [
                'node' => (object) [
                    'entity' => (object) [
                        'id' => 'kw0000001',
                        'text' => (object) ['text' => ''],
                    ],
                ],
            ],
            (object) [
                'node' => (object) [
                    'entity' => (object) [
                        'id' => null,
                        'text' => (object) ['text' => 'film noir'],
                        'titles' => (object) ['total' => null],
                    ],
                ],
            ],
        ]);

        $this->assertSame([
            'filmNoir' => [
                'keywordId' => null,
                'totalTitles' => null,
            ],
        ], $hydrated);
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
