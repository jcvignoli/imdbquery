<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\TitleCombined;
use Imdb\TitleSearch;
use Imdb\TitleSearchAdvanced;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for TitleCombined, TitleSearch, and TitleSearchAdvanced component delegation.
 *
 * @see \Imdb\TitleCombined
 * @see \Imdb\TitleSearch
 * @see \Imdb\TitleSearchAdvanced
 */
class TitleSearchAndCombinedTest extends TestCase
{
    private Config $config;

    /**
     * Setup config pointing to demo cache
     */
    protected function setUp(): void
    {
        $this->config = new Config();
        $this->config->cacheDir = dirname(__DIR__) . '/demo/cache';
        $this->config->cacheUse = true;
        $this->config->cacheStore = false;
        $this->config->cacheUseZip = true;
        $this->config->cacheExpire = 0;
        $this->config->useLocalization = true;
        $this->config->language = 'en-US';
    }

    /**
     * Verify TitleCombined::main and TitleCombined::overview() extract expected metadata
     */
    public function testTitleCombinedMain(): void
    {
        $combined = new TitleCombined('0133093', $this->config);
        $this->assertNotSame($combined->overview(), $combined->overview());

        $main = $combined->main();
        $this->assertSame($main, $combined->overview()->main());

        $this->assertArrayHasKey('title', $main);
        $this->assertSame('Matrix', $main['title']);
        $this->assertSame('The Matrix', $main['originalTitle']);
        $this->assertSame('0133093', $main['imdbid']);
        $this->assertFalse($main['reDirectId']);
        $this->assertSame('Movie', $main['movieType']);
        $this->assertSame(1999, $main['year']);
        $this->assertNull($main['endYear']);
        $this->assertSame(136.0, (float) $main['runtime']);
        $this->assertSame(8.7, (float) $main['rating']);

        $this->assertIsArray($main['genre']);
        $this->assertCount(2, $main['genre']);
        $this->assertSame('Action', $main['genre'][0]['mainGenre']);

        $this->assertIsArray($main['credits']);
        $this->assertArrayHasKey('Director', $main['credits']);
        $this->assertArrayHasKey('Star', $main['credits']);
        $this->assertCount(3, $main['credits']['Star']);
        $this->assertSame('Keanu Reeves', $main['credits']['Star'][0]['name']);
        $this->assertSame('0000206', $main['credits']['Star'][0]['imdbid']);
    }

    /**
     * Verify TitleSearch::search and TitleSearch::executor() find expected results
     */
    public function testTitleSearch(): void
    {
        $this->config->titleSearchAmount = 10;
        $search = new TitleSearch($this->config);
        $this->assertNotSame($search->executor(), $search->executor());

        $results = $search->search('2001');
        $this->assertSame($results[0]['imdbid'], $search->executor()->search('2001')[0]['imdbid']);

        $this->assertCount(10, $results);

        $first = $results[0];
        $this->assertSame('0062622', $first['imdbid']);
        $this->assertSame('2001 - Odyssee im Weltraum', $first['title']);
        $this->assertSame('2001: A Space Odyssey', $first['originalTitle']);
        $this->assertSame('1968', $first['year']);
        $this->assertSame('Movie', $first['movietype']);

        $this->assertSame('2001 - Odyssee im Weltraum', $first['titleSearchObject']->title());
        $this->assertSame(1968, $first['titleSearchObject']->year());
    }

    /**
     * Verify TitleSearchAdvanced components, constraint builder, and empty search guard
     */
    public function testTitleSearchAdvancedComponents(): void
    {
        $advanced = new TitleSearchAdvanced($this->config);
        $this->assertNotSame($advanced->constraints(), $advanced->constraints());
        $this->assertNotSame($advanced->executor(), $advanced->executor());

        $constraints = $advanced->constraints()->build(
            'Matrix',
            'Action, Sci-Fi',
            'movie',
            '0000206',
            '1999-01-01',
            '1999-12-31',
            'US',
            'en',
            'cyberpunk',
            '0002663'
        );

        $this->assertIsString($constraints);
        $this->assertStringContainsString('titleTextConstraint:{searchTerm:"Matrix"}', $constraints);
        $this->assertStringContainsString('genreConstraint:{allGenreIds:["Action","Sci-Fi"]}', $constraints);
        $this->assertStringContainsString('creditedNameConstraint:{anyNameIds:["nm0000206"]}', $constraints);
        $this->assertStringContainsString('creditedCompanyConstraint:{anyCompanyIds:["co0002663"]}', $constraints);

        $this->assertFalse($advanced->constraints()->build('', '', '', '', '', '', '', '', '', ''));

        $emptyResult = $advanced->advancedSearch();
        $this->assertSame(['totalFoundResults' => null, 'titles' => []], $emptyResult);
    }
}
