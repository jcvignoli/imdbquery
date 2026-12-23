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

        $graphql = $this->createMock(GraphQL::class);
        $graphql->expects($this->once())
            ->method('query')
            ->willReturn($searchResponse);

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
        $graphql = $this->createMock(GraphQL::class);
        $graphql->expects($this->once())
            ->method('query')
            ->willReturn((object) []);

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
}
