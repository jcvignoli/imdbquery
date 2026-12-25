<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Calendar;
use Imdb\Chart;
use Imdb\Company;
use Imdb\CompanySearch;
use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\ImdbClient;
use Imdb\KeywordSearch;
use Imdb\Name;
use Imdb\NameSearch;
use Imdb\NameSearchAdvanced;
use Imdb\News;
use Imdb\Title;
use Imdb\TitleCombined;
use Imdb\TitleSearch;
use Imdb\TitleSearchAdvanced;
use Imdb\Trailers;
use Imdb\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use ReflectionProperty;

/**
 * Tests for ImdbClient shared dependency wiring and search-result GraphQL sharing.
 *
 * @see \Imdb\ImdbClient
 */
class ImdbClientTest extends TestCase
{
    /**
     * Verify ImdbClient exposes and shares Config, LoggerInterface, CacheInterface, GraphQL, and Image across facades.
     *
     * @return void
     */
    public function testImdbClientSharesDependenciesAcrossAllFacades(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $logger = new NullLogger();
        $cache = $this->createStub(CacheInterface::class);
        $graphql = new GraphQL($cache, $logger, $config);
        $image = new Image();

        $client = new ImdbClient($config, $logger, $cache, $graphql, $image);

        $this->assertSame($config, $client->config());
        $this->assertSame($logger, $client->logger());
        $this->assertSame($cache, $client->cache());
        $this->assertSame($graphql, $client->graphql());
        $this->assertSame($image, $client->image());

        $facades = [
            $client->title('0133093'),
            $client->name('0000206'),
            $client->titleCombined('0133093'),
            $client->titleSearch(),
            $client->titleSearchAdvanced(),
            $client->nameSearch(),
            $client->nameSearchAdvanced(),
            $client->keywordSearch(),
            $client->company(),
            $client->companySearch(),
            $client->calendar(),
            $client->chart(),
            $client->trailers(),
            $client->news(),
            $client->user('ur0000001'),
        ];

        $this->assertInstanceOf(Title::class, $facades[0]);
        $this->assertInstanceOf(Name::class, $facades[1]);
        $this->assertInstanceOf(TitleCombined::class, $facades[2]);
        $this->assertInstanceOf(TitleSearch::class, $facades[3]);
        $this->assertInstanceOf(TitleSearchAdvanced::class, $facades[4]);
        $this->assertInstanceOf(NameSearch::class, $facades[5]);
        $this->assertInstanceOf(NameSearchAdvanced::class, $facades[6]);
        $this->assertInstanceOf(KeywordSearch::class, $facades[7]);
        $this->assertInstanceOf(Company::class, $facades[8]);
        $this->assertInstanceOf(CompanySearch::class, $facades[9]);
        $this->assertInstanceOf(Calendar::class, $facades[10]);
        $this->assertInstanceOf(Chart::class, $facades[11]);
        $this->assertInstanceOf(Trailers::class, $facades[12]);
        $this->assertInstanceOf(News::class, $facades[13]);
        $this->assertInstanceOf(User::class, $facades[14]);

        $graphqlProp = new ReflectionProperty(\Imdb\MdbBase::class, 'graphql');
        $cacheProp = new ReflectionProperty(\Imdb\MdbBase::class, 'cache');
        $loggerProp = new ReflectionProperty(\Imdb\MdbBase::class, 'logger');
        $configProp = new ReflectionProperty(\Imdb\MdbBase::class, 'config');

        foreach ($facades as $facade) {
            $this->assertSame($graphql, $graphqlProp->getValue($facade));
            $this->assertSame($cache, $cacheProp->getValue($facade));
            $this->assertSame($logger, $loggerProp->getValue($facade));
            $this->assertSame($config, $configProp->getValue($facade));
        }
    }

    /**
     * Verify two Title instances from the same ImdbClient share L1 in-memory cache without re-reading PSR-16 cache.
     *
     * @return void
     */
    public function testSharedL1MemoryCacheAcrossClientTitles(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $client = new ImdbClient($config);
        $firstTitle = $client->title('0133093');
        $secondTitle = $client->title('0133093');

        // Warm L1 cache via first Title
        $firstTitleName = $firstTitle->title();
        $this->assertSame('Matrix', $firstTitleName);

        // Verify memoryCache in shared GraphQL now has an entry used by secondTitle
        $memoryCacheProp = new ReflectionProperty(GraphQL::class, 'memoryCache');
        /** @var array<string, \stdClass> $memoryCache */
        $memoryCache = $memoryCacheProp->getValue($client->graphql());
        $this->assertNotEmpty($memoryCache);

        $this->assertSame('Matrix', $secondTitle->title());
    }

    /**
     * Verify TitleSearch and NameSearch share their GraphQL instance with hydrated fromSearchResult objects.
     *
     * @return void
     */
    public function testSearchResultsShareGraphQLInstance(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $client = new ImdbClient($config);
        $titleSearch = $client->titleSearch();
        $titleResults = $titleSearch->search('The Matrix');
        $this->assertNotEmpty($titleResults);

        $graphqlProp = new ReflectionProperty(\Imdb\MdbBase::class, 'graphql');
        $this->assertSame($client->graphql(), $graphqlProp->getValue($titleResults[0]['titleSearchObject']));

        $nameSearch = $client->nameSearch();
        $nameResults = $nameSearch->search('Keanu Reeves');
        $this->assertNotEmpty($nameResults);
        $this->assertSame($client->graphql(), $graphqlProp->getValue($nameResults[0]['nameSearchObject']));
    }
}
