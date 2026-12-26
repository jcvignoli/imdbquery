<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Company\Components\CompanySearchExecutor;
use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Keyword\Components\KeywordSearchExecutor;
use Imdb\Name;
use Imdb\Name\Components\NameMedia;
use Imdb\Support\ValueHelper;
use Imdb\Title;
use Imdb\Title\Components\TitleMedia;
use Imdb\Title\TitleHydrator;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Unit tests for consolidated Image thumbnail builders, PosterMediaTrait, ValueHelper, and genre hydration.
 */
final class ConsolidationHelpersTest extends TestCase
{
    public function testImageBuildThumbnailUrlAndFullAndThumbUrls(): void
    {
        $image = new Image();

        $this->assertNull($image->buildThumbnailUrl(null, 140, 207));
        $this->assertSame('', $image->buildThumbnailUrl(null, 140, 207, ''));
        $this->assertNull($image->buildThumbnailUrl((object) ['url' => ''], 140, 207));
        $this->assertNull($image->buildThumbnailUrl((object) [
            'url' => 'https://m.media-amazon.com/images/M/MV5BTest.jpg',
            'width' => 0,
            'height' => 100,
        ], 140, 207));

        $node = (object) [
            'url' => 'https://m.media-amazon.com/images/M/MV5BTest.jpg',
            'width' => 1000,
            'height' => 1500,
        ];

        $thumb = $image->buildThumbnailUrl($node, 140, 207);
        $this->assertIsString($thumb);
        $this->assertStringStartsWith('https://m.media-amazon.com/images/M/MV5BTest', $thumb);
        $this->assertStringEndsWith('_.jpg', $thumb);

        $pair = $image->buildFullAndThumbUrls($node, 140, 207);
        $this->assertSame('https://m.media-amazon.com/images/M/MV5BTestQL100_UX1000_.jpg', $pair['full']);
        $this->assertSame($thumb, $pair['thumb']);

        $urlOnlyPair = $image->buildFullAndThumbUrls((object) [
            'url' => 'https://m.media-amazon.com/images/M/MV5BTest.jpg',
        ], 140, 207);
        $this->assertSame('https://m.media-amazon.com/images/M/MV5BTestQL100_UX1000_.jpg', $urlOnlyPair['full']);
        $this->assertNull($urlOnlyPair['thumb']);
    }

    public function testValueHelperIsoDateAndPrefixStripping(): void
    {
        $this->assertTrue(ValueHelper::isValidIsoDate('2024-02-29'));
        $this->assertFalse(ValueHelper::isValidIsoDate('2023-02-29'));
        $this->assertFalse(ValueHelper::isValidIsoDate('2024-13-01'));
        $this->assertFalse(ValueHelper::isValidIsoDate(''));
        $this->assertFalse(ValueHelper::isValidIsoDate(null));

        $this->assertSame('0133093', ValueHelper::stripPrefix('tt0133093', 'tt'));
        $this->assertSame('', ValueHelper::stripPrefix(null, 'tt'));
        $this->assertSame('', ValueHelper::stripPrefix(123, 'tt'));
        $this->assertSame('0000206', ValueHelper::stripPrefixOrNull('nm0000206', 'nm'));
        $this->assertNull(ValueHelper::stripPrefixOrNull(null, 'nm'));
    }

    public function testTitleHydratorGenresAndTitleCase(): void
    {
        $edges = [
            (object) [
                'genre' => (object) ['text' => 'Action'],
                'subGenres' => [
                    (object) ['keyword' => (object) ['text' => (object) ['text' => 'martial arts']]],
                    (object) ['keyword' => (object) ['text' => (object) ['text' => '']]],
                ],
            ],
        ];

        $normal = TitleHydrator::hydrateGenres($edges);
        $this->assertSame([
            ['mainGenre' => 'Action', 'subGenre' => ['martial arts']],
        ], $normal);

        $titleCase = TitleHydrator::hydrateGenresTitleCase($edges);
        $this->assertSame([
            ['mainGenre' => 'Action', 'subGenre' => ['Martial Arts']],
        ], $titleCase);
    }

    public function testPosterMediaTraitPhotoAndLocalUrl(): void
    {
        $tempDir = sys_get_temp_dir() . '/imdbquery_poster_test_' . uniqid('', true) . '/';
        mkdir($tempDir, 0777, true);

        try {
            $config = new Config();
            $config->photoroot = $tempDir;
            $config->photodir = '/posters/';

            $cache = $this->createStub(CacheInterface::class);
            $cache->method('get')->willReturn(json_encode([
                'title' => [
                    'primaryImage' => [
                        'url' => 'https://m.media-amazon.com/images/M/MV5BTitle.jpg',
                        'width' => 1000,
                        'height' => 1500,
                    ],
                ],
                'name' => [
                    'primaryImage' => [
                        'url' => 'https://m.media-amazon.com/images/M/MV5BName.jpg',
                        'width' => 800,
                        'height' => 1200,
                    ],
                ],
            ]));

            $graphql = new GraphQL($cache, new NullLogger(), $config);
            $image = new Image();

            $titleMedia = new TitleMedia('0133093', $graphql, $config, new NullLogger(), $image);
            $this->assertSame(
                'https://m.media-amazon.com/images/M/MV5BTitleQL100_SX1000_.jpg',
                $titleMedia->photo(false)
            );
            $this->assertIsString($titleMedia->photo(true));

            file_put_contents($tempDir . 'tt0133093.jpg', 'cached');
            $this->assertSame('/posters/tt0133093.jpg', $titleMedia->photoLocalurl(true));

            $nameMedia = new NameMedia('0000206', $graphql, $config, new NullLogger(), $image);
            $this->assertSame(
                'https://m.media-amazon.com/images/M/MV5BNameQL100_UX1000_.jpg',
                $nameMedia->photo(false)
            );
            file_put_contents($tempDir . 'nm0000206_big.jpg', 'cached');
            $this->assertSame('/posters/nm0000206_big.jpg', $nameMedia->photoLocalurl(false));
        } finally {
            @unlink($tempDir . 'tt0133093.jpg');
            @unlink($tempDir . 'nm0000206_big.jpg');
            @rmdir($tempDir);
        }
    }

    /**
     * Verify AbstractMainSearchExecutor handles blank inputs and hydrates mainSearch edges
     * for both CompanySearchExecutor and KeywordSearchExecutor.
     *
     * @return void
     */
    public function testAbstractMainSearchExecutorHandlesBlankAndPopulatedResponses(): void
    {
        $config = new Config();
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnOnConsecutiveCalls(
            (string) json_encode([
                'mainSearch' => [
                    'edges' => [
                        [
                            'node' => [
                                'entity' => [
                                    'id' => 'co0002663',
                                    'companyText' => ['text' => 'Warner Bros.'],
                                    'country' => ['text' => 'United States'],
                                    'companyTypes' => [['text' => 'Production']],
                                ],
                            ],
                        ],
                    ],
                ],
            ]),
            (string) json_encode([
                'mainSearch' => [
                    'edges' => [
                        [
                            'node' => [
                                'entity' => [
                                    'id' => 'kw0001234',
                                    'text' => ['text' => 'nihilism'],
                                    'titles' => ['total' => 42],
                                ],
                            ],
                        ],
                    ],
                ],
            ])
        );

        $graphql = new GraphQL($cache, new NullLogger(), $config);

        $companyExecutor = new CompanySearchExecutor($graphql, $config);
        $this->assertSame([], $companyExecutor->searchCompany('   '));
        $companies = $companyExecutor->searchCompany('warner');
        $this->assertCount(1, $companies);
        $this->assertSame('0002663', $companies[0]['id']);
        $this->assertSame('Warner Bros.', $companies[0]['name']);

        $keywordExecutor = new KeywordSearchExecutor($graphql, $config);
        $this->assertSame([], $keywordExecutor->searchKeyword(''));
        $keywords = $keywordExecutor->searchKeyword('nihilism');
        $this->assertSame([
            'nihilism' => [
                'keywordId' => '0001234',
                'totalTitles' => 42,
            ],
        ], $keywords);
    }

    /**
     * Verify Title and Name lazy component accessors return memoized component instances.
     *
     * @return void
     */
    public function testTitleAndNameLazyComponentAccessorsAreMemoized(): void
    {
        $config = new Config();
        $cache = $this->createMock(CacheInterface::class);
        $logger = new NullLogger();
        $graphql = new GraphQL($cache, $logger, $config);

        $title = new Title('0133093', $config, $logger, $cache, $graphql);
        $this->assertSame($title->credits(), $title->credits());
        $this->assertSame($title->media(), $title->media());
        $this->assertSame($title->episodes(), $title->episodes());
        $this->assertSame($title->boxOffice(), $title->boxOffice());
        $this->assertSame($title->extras(), $title->extras());
        $this->assertSame($title->community(), $title->community());
        $this->assertSame($title->technical(), $title->technical());

        $name = new Name('0000206', $config, $logger, $cache, $graphql);
        $this->assertSame($name->profile(), $name->profile());
        $this->assertSame($name->media(), $name->media());
        $this->assertSame($name->biography(), $name->biography());
        $this->assertSame($name->publicity(), $name->publicity());
        $this->assertSame($name->credits(), $name->credits());
    }
}
