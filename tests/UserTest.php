<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\Image;
use Imdb\User;
use Imdb\User\UserHydrator;
use Imdb\User\UserQueries;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use stdClass;

/**
 * Tests for User architecture: queries, hydrator, components, and delegation.
 *
 * @see \Imdb\User
 */
class UserTest extends TestCase
{
    /**
     * Verify UserQueries builds expected GraphQL queries for predefined and custom lists.
     *
     * @return void
     */
    public function testUserQueriesBuilders(): void
    {
        $predefined = UserQueries::buildPredefinedListQuery('WATCH_LIST', 'ur285331');
        $this->assertStringContainsString('predefinedList(classType: WATCH_LIST userId: "ur285331")', $predefined);
        $this->assertStringContainsString('query WatchListPage', $predefined);

        $custom = UserQueries::buildUserListQuery('TITLES', 'ur285331');
        $this->assertStringContainsString('listOwnerUserId: "ur285331"', $custom);
        $this->assertStringContainsString('listElementType: TITLES', $custom);
        $this->assertStringContainsString('query UserList', $custom);
    }

    /**
     * Verify User ID normalization and stateless lists() component factory.
     *
     * @return void
     */
    public function testUserIdAndComponentFactory(): void
    {
        $userPrefixed = new User('ur285331', new Config());
        $this->assertSame('285331', $userPrefixed->imdbid());

        $userNumeric = new User('285331', new Config());
        $this->assertSame('285331', $userNumeric->imdbid());

        $this->assertNotSame($userPrefixed->lists(), $userPrefixed->lists());
    }

    /**
     * Verify UserHydrator hydrates predefined and custom user lists.
     *
     * @return void
     */
    public function testUserHydrator(): void
    {
        $image = new Image();
        $predefinedNode = (object) [
            'id' => 'ls0000001',
            'name' => (object) ['originalText' => 'Watchlist'],
            'createdDate' => '2025-01-01',
            'lastModifiedDate' => '2025-02-01',
            'listType' => (object) ['id' => 'WATCH_LIST'],
            'author' => (object) ['userId' => 'ur285331', 'nickName' => 'testuser'],
            'items' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'createdDate' => '2025-01-02',
                            'lastModifiedDate' => '2025-01-03',
                            'item' => (object) [
                                'id' => 'tt0133093',
                                'titleText' => (object) ['text' => 'The Matrix'],
                                'titleType' => (object) ['text' => 'Movie'],
                                'primaryImage' => (object) [
                                    'url' => 'https://example.com/matrix.jpg',
                                    'width' => 1000,
                                    'height' => 1500,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $predefined = UserHydrator::hydratePredefinedList($predefinedNode, $image, 100, 140);
        $this->assertSame('ls0000001', $predefined['id']);
        $this->assertSame('Watchlist', $predefined['name']);
        $this->assertSame('ur285331', $predefined['authorId']);
        $this->assertCount(1, $predefined['items']);
        $this->assertSame('tt0133093', $predefined['items'][0]['id']);
        $this->assertSame('The Matrix', $predefined['items'][0]['title']);
        $this->assertStringContainsString('https://example.com/matrix', $predefined['items'][0]['thumb']);

        $peopleEdges = [
            (object) [
                'node' => (object) [
                    'id' => 'ls0000002',
                    'name' => (object) ['originalText' => 'Fav Actors'],
                    'createdDate' => '2025-03-01',
                    'lastModifiedDate' => '2025-03-02',
                    'listType' => (object) ['id' => 'PEOPLE'],
                    'author' => (object) ['userId' => 'ur285331', 'nickName' => 'testuser'],
                    'items' => (object) [
                        'edges' => [
                            (object) [
                                'node' => (object) [
                                    'createdDate' => '2025-03-01',
                                    'lastModifiedDate' => '2025-03-02',
                                    'item' => (object) [
                                        'id' => 'nm0000206',
                                        'nameText' => (object) ['text' => 'Keanu Reeves'],
                                        'primaryImage' => null,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $peopleLists = UserHydrator::hydrateUserLists($peopleEdges, 'PEOPLE', $image, 100, 140);
        $this->assertCount(1, $peopleLists);
        $this->assertSame('Fav Actors', $peopleLists[0]['name']);
        $this->assertArrayHasKey('names', $peopleLists[0]['items']);
        $this->assertSame('nm0000206', $peopleLists[0]['items']['names'][0]['id']);
        $this->assertSame('Keanu Reeves', $peopleLists[0]['items']['names'][0]['name']);
        $this->assertSame('', $peopleLists[0]['items']['names'][0]['thumb']);
    }

    /**
     * Verify User delegation to UserLists component for watch(), seen(), and userTitles().
     *
     * @return void
     */
    public function testUserDelegationWithMockedGraphQL(): void
    {
        $cache = new class ([
            (object) [
                'predefinedList' => (object) [
                    'id' => 'ls1',
                    'name' => (object) ['originalText' => 'Watchlist'],
                    'items' => (object) ['edges' => []],
                ],
            ],
            (object) ['predefinedList' => null],
            (object) [
                'lists' => (object) [
                    'edges' => [
                        (object) [
                            'node' => (object) [
                                'id' => 'ls2',
                                'name' => (object) ['originalText' => 'Sci-Fi'],
                                'items' => (object) [
                                    'edges' => [
                                        (object) [
                                            'node' => (object) [
                                                'item' => (object) [
                                                    'id' => 'tt0133093',
                                                    'titleText' => (object) ['text' => 'The Matrix'],
                                                    'titleType' => (object) ['text' => 'Movie'],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]) implements CacheInterface {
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

        $user = new User('ur285331', new Config(), null, $cache);

        $watch = $user->watch();
        $this->assertSame('ls1', $watch['id'] ?? null);
        $this->assertSame([], $user->seen());

        $titles = $user->userTitles();
        $this->assertCount(1, $titles);
        $this->assertSame('Sci-Fi', $titles[0]['name']);
        $this->assertSame('tt0133093', $titles[0]['items']['titles'][0]['id'] ?? null);
    }
}
