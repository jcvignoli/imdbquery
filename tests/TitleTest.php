<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\Title;
use PHPUnit\Framework\TestCase;

/**
 * Deterministic regression tests for Title and its domain traits using cached IMDb fixtures.
 *
 * @see \Imdb\Title
 */
class TitleTest extends TestCase
{
    private Title $title;

    /**
     * Set up a Title instance backed strictly by the local gzipped test cache for tt0133093 (The Matrix).
     *
     * @return void
     */
    protected function setUp(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $this->title = new Title('0133093', $config);
    }

    /**
     * Verify core Title metadata methods.
     *
     * @return void
     */
    public function testCoreTitleMetadata(): void
    {
        $this->assertSame('Movie', $this->title->movietype());
        $this->assertSame('Matrix', $this->title->title());
        $this->assertSame('The Matrix', $this->title->originalTitle());
        $this->assertSame(1999, $this->title->year());
        $this->assertNull($this->title->endyear());
        $this->assertSame(8.7, $this->title->rating());
        $this->assertGreaterThanOrEqual(2301607, $this->title->votes());

        $plotOutline = $this->title->plotoutline();
        $this->assertIsString($plotOutline);
        $this->assertStringStartsWith('A computer hacker discovers that his life is', $plotOutline);

        $plots = $this->title->plot();
        $this->assertCount(6, $plots);
        $this->assertNull($plots[0]['author']);
        $this->assertStringStartsWith('A computer hacker discovers that his life is', $plots[0]['plot']);

        $taglines = $this->title->tagline();
        $this->assertCount(15, $taglines);
        $this->assertSame('Free your mind', $taglines[0]);
    }

    /**
     * Verify Title::fromSearchResult factory populates initial metadata.
     *
     * @return void
     */
    public function testFromSearchResult(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $fromSearch = Title::fromSearchResult('0133093', 'The Matrix', '1999', 'Movie', $config);
        $this->assertSame('The Matrix', $fromSearch->title());
        $this->assertSame(1999, $fromSearch->year());
        $this->assertSame('Movie', $fromSearch->movietype());
    }

    /**
     * Verify TitleCreditsTrait methods.
     *
     * @return void
     */
    public function testCreditsTraitMethods(): void
    {
        $principal = $this->title->principalCredits();
        $this->assertArrayHasKey('Director', $principal);
        $this->assertArrayHasKey('Writer', $principal);
        $this->assertArrayHasKey('Star', $principal);

        $cast = $this->title->cast();
        $this->assertCount(41, $cast);
        $this->assertSame('Keanu Reeves', $cast[0]['name']);
        $this->assertSame('0000206', $cast[0]['imdb']);
        $this->assertSame(['Neo'], $cast[0]['character']);

        $directors = $this->title->director();
        $this->assertCount(2, $directors);
        $this->assertSame('Lana Wachowski', $directors[0]['name']);
        $this->assertSame('Lilly Wachowski', $directors[1]['name']);

        $this->assertCount(2, $this->title->writer());
        $this->assertCount(10, $this->title->producer());
        $this->assertCount(1, $this->title->composer());
        $this->assertCount(1, $this->title->cinematographer());
        $this->assertCount(53, $this->title->stunts());
        $this->assertSame([], $this->title->thanks());
        $this->assertCount(141, $this->title->visualEffects());
        $this->assertCount(58, $this->title->specialEffects());
    }

    /**
     * Verify TitleMediaTrait methods.
     *
     * @return void
     */
    public function testMediaTraitMethods(): void
    {
        $photo = $this->title->photo(true);
        $this->assertIsString($photo);
        $this->assertStringStartsWith('https://m.media-amazon.com/images/', $photo);

        $mainPhotos = $this->title->mainphoto();
        $this->assertCount(6, $mainPhotos);
        $this->assertStringStartsWith('https://m.media-amazon.com/images/', $mainPhotos[0]);
    }

    /**
     * Verify TitleEpisodesTrait methods.
     *
     * @return void
     */
    public function testEpisodesTraitMethods(): void
    {
        $this->assertFalse($this->title->isOngoing());
        $this->assertSame('filter:{includeSeasons:["1",""]}', $this->title->buildFilter('1'));
        $this->assertSame(
            'filter:{releasedOnOrAfter:{day:1,month:1,year:1999},releasedOnOrBefore:{day:31,month:12,year:1999}}',
            $this->title->buildFilter('1999')
        );
    }

    /**
     * Verify TitleBoxOfficeTrait methods.
     *
     * @return void
     */
    public function testBoxOfficeTraitMethods(): void
    {
        $this->assertSame(['amount' => 63000000, 'currency' => 'USD'], $this->title->budget());
        $this->assertCount(17, $this->title->gross());
        $this->assertCount(5, $this->title->prodCompany());
        $this->assertCount(167, $this->title->distCompany());
        $this->assertCount(6, $this->title->specialCompany());
        $this->assertCount(40, $this->title->otherCompany());
    }

    /**
     * Verify TitleTriviaTrait methods.
     *
     * @return void
     */
    public function testTriviaTraitMethods(): void
    {
        $trivia = $this->title->trivia();
        $this->assertArrayHasKey('uncategorized', $trivia);
        $this->assertCount(196, $trivia['uncategorized']);

        $this->assertCount(120, $this->title->quote());
        $this->assertCount(9, $this->title->goof());
        $this->assertCount(12, $this->title->soundtrack());
        $this->assertCount(3, $this->title->crazyCredit());
        $this->assertCount(9, $this->title->alternateVersion());
    }

    /**
     * Verify TitleCommunityTrait methods.
     *
     * @return void
     */
    public function testCommunityTraitMethods(): void
    {
        $this->assertSame(16, $this->title->top250());
        $this->assertCount(18, $this->title->faq());
        $this->assertCount(12, $this->title->recommendation());
        $this->assertCount(5, $this->title->parentsGuide(false));
        $this->assertCount(5, $this->title->featuredReview());
        $this->assertCount(2, $this->title->watchOption());
        $this->assertCount(100, $this->title->news());
        $this->assertSame(['award' => 'Oscar', 'nominations' => 0, 'wins' => 4], $this->title->mainaward());
        $this->assertCount(40, $this->title->award());
        $this->assertSame(
            ', sort: {by: PRESTIGIOUS, order: DESC}, filter:{wins:WINS_ONLY}',
            $this->title->awardFilter(true, '')
        );
    }

    /**
     * Verify TitleTechnicalTrait methods.
     *
     * @return void
     */
    public function testTechnicalTraitMethods(): void
    {
        $this->assertSame([['time' => 136, 'annotations' => [], 'country' => null]], $this->title->runtime());

        $metacritic = $this->title->metacritic();
        $this->assertArrayHasKey('score', $metacritic);
        $this->assertSame(73, $metacritic['score']);
        $this->assertSame(36, $metacritic['reviewCount']);

        $rank = $this->title->rank();
        $this->assertArrayHasKey('currentRank', $rank);
        $this->assertArrayHasKey('changeDirection', $rank);
        $this->assertArrayHasKey('difference', $rank);
        $this->assertGreaterThan(0, $rank['currentRank']);
        $this->assertContains($rank['changeDirection'], ['UP', 'DOWN', 'NONE', null]);
        $this->assertSame(['English'], $this->title->language());
        $this->assertSame(['United States'], $this->title->country());

        $genres = $this->title->genre();
        $this->assertCount(2, $genres);
        $this->assertSame('Action', $genres[0]['mainGenre']);
        $this->assertSame('Sci-Fi', $genres[1]['mainGenre']);

        $this->assertFalse($this->title->isAdult());
        $this->assertSame('Released', $this->title->productionStatus());
        $this->assertCount(67, $this->title->alsoknow());
        $this->assertCount(62, $this->title->mpaa());
        $this->assertCount(105, $this->title->releaseDate());
        $this->assertCount(22, $this->title->location());
        $this->assertCount(8, $this->title->connection());
        $this->assertCount(5, $this->title->extSites());
        $this->assertCount(5, $this->title->keyword());
        $this->assertSame([], $this->title->sound());
        $this->assertSame([], $this->title->aspectRatio());
        $this->assertSame([], $this->title->camera());
    }
}
