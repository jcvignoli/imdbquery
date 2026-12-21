<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Title\TitleQueries;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Regression tests for TitleQueries constants and dynamic builders.
 *
 * Ensures GraphQL query strings preserve exact MD5 hashes used by cache keys
 * and GraphQL variable placeholders ($id, $after) are never interpolated in PHP.
 *
 * @see \Imdb\Title\TitleQueries
 */
class TitleQueriesTest extends TestCase
{
    /**
     * Verify every constant in TitleQueries is a non-empty string.
     *
     * @return void
     */
    public function testAllQueryConstantsAreNonEmptyStrings(): void
    {
        $reflection = new ReflectionClass(TitleQueries::class);
        $constants = $reflection->getConstants();

        $this->assertCount(47, $constants);

        foreach ($constants as $name => $value) {
            $this->assertIsString($value, "Constant {$name} must be a string");
            $this->assertNotSame('', trim($value), "Constant {$name} must not be empty");
        }
    }

    /**
     * Verify dynamic query builders preserve GraphQL $id/$after variables and match known cache hashes.
     *
     * @return void
     */
    public function testDynamicQueryBuildersPreserveGraphQlVariablesAndHashes(): void
    {
        $plotsQuery = TitleQueries::getPlotsQuery(',filter:{spoilers:EXCLUDE_SPOILERS}');
        $this->assertStringContainsString('query Plots($id: ID!)', $plotsQuery);
        $this->assertStringContainsString('title(id: $id)', $plotsQuery);
        $this->assertSame('c4da1ec4fdc84aeae4e3e49ead4f8b4a', md5($plotsQuery));

        $mainPhotoQuery = TitleQueries::getMainPhotoQuery(6);
        $this->assertSame('44756f08d8fb18558ae086aee3123535', md5($mainPhotoQuery));

        $parentsGuideQuery = TitleQueries::getParentsGuideQuery('(filter: {spoilers: EXCLUDE_SPOILERS})');
        $this->assertSame('f3bf74ec75890f766be61c37e99ccd9f', md5($parentsGuideQuery));

        $episodesQuery = TitleQueries::getEpisodesQuery('filter:{}');
        $this->assertStringContainsString('query Episodes($id: ID!, $after: ID)', $episodesQuery);
        $this->assertStringContainsString('episodes(first: 9999, after: $after filter:{})', $episodesQuery);

        $camerasQuery = TitleQueries::getTechSpecQuery('cameras', 'camera');
        $this->assertSame('114de1e29f4fe765e23c97632c8f6d46', md5($camerasQuery));

        $soundMixQuery = TitleQueries::getTechSpecQuery('soundMixes', 'text');
        $this->assertSame('177802e7c9f29d00d7e624258f5e2a74', md5($soundMixQuery));

        $aspectRatiosQuery = TitleQueries::getTechSpecQuery('aspectRatios', 'aspectRatio');
        $this->assertSame('5601e9f814d64f064391f273523d47e4', md5($aspectRatiosQuery));

        $releaseDatesQuery = TitleQueries::buildGraphQlAllQuery(
            'ReleaseDates',
            'releaseDates',
            TitleQueries::FRAGMENT_RELEASE_DATES
        );
        $this->assertSame('b0c2cc9c116b6b7757ac58adadea5136', md5($releaseDatesQuery));

        $this->assertSame('f9b550dfae459fcc8e23bdb892f4654e', md5(TitleQueries::QUERY_TITLE_COMBINED_MAIN));

        $searchQuery = TitleQueries::buildMainSearchQuery(10, '2001', '', 'null', 'null');
        $this->assertSame('ace303cd793d29ba0ed5ae2ad9567367', md5($searchQuery));

        $advancedQuery = TitleQueries::buildAdvancedSearchQuery(
            10,
            'POPULARITY',
            'ASC',
            '{titleTextConstraint:{searchTerm:"Matrix"}}'
        );
        $this->assertStringContainsString('query advancedSearch{', $advancedQuery);
        $this->assertStringContainsString('advancedTitleSearch(', $advancedQuery);
    }
}
