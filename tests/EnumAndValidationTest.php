<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Tests;

use Imdb\Calendar\CalendarQueries;
use Imdb\Config;
use Imdb\Enum\NewsCategory;
use Imdb\Enum\SortBy;
use Imdb\Enum\SortOrder;
use Imdb\Enum\TitleType;
use Imdb\GraphQL;
use Imdb\Name;
use Imdb\Name\NameQueries;
use Imdb\News;
use Imdb\Title;
use Imdb\Title\TitleQueries;
use Imdb\TitleSearch;
use Imdb\User;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Tests for PHP 8.1 backed enums and strict input validation.
 *
 * @see \Imdb\Enum\NewsCategory
 * @see \Imdb\Enum\TitleType
 * @see \Imdb\Enum\SortBy
 * @see \Imdb\Enum\SortOrder
 * @see \Imdb\MdbBase
 */
class EnumAndValidationTest extends TestCase
{
    /**
     * Verify NewsCategory::fromInput() accepts enum cases and valid strings, and rejects invalid inputs.
     *
     * @return void
     */
    public function testNewsCategoryValidation(): void
    {
        $this->assertSame(NewsCategory::MOVIE, NewsCategory::fromInput(NewsCategory::MOVIE));
        $this->assertSame(NewsCategory::CELEBRITY, NewsCategory::fromInput('CELEBRITY'));

        $this->expectException(InvalidArgumentException::class);
        NewsCategory::fromInput('INVALID_CATEGORY');
    }

    /**
     * Verify News::newsList() accepts NewsCategory enums, validates string inputs, and queries GraphQL cleanly.
     *
     * @return void
     */
    public function testNewsListAcceptsEnumAndRejectsInvalidString(): void
    {
        $config = new Config();
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturn((string) json_encode(['news' => ['edges' => []]]));
        $graphql = new GraphQL($cache, new NullLogger(), $config);

        $news = new News($config, null, $cache, new \Imdb\Image(), $graphql);
        $this->assertSame([], $news->newsList(NewsCategory::INDIE));

        $this->expectException(InvalidArgumentException::class);
        $news->newsList('MOVIE) { id }');
    }

    /**
     * Verify TitleType::normalizeList() supports enums, arrays, comma-separated strings, and null.
     *
     * @return void
     */
    public function testTitleTypeNormalizeList(): void
    {
        $this->assertSame('', TitleType::normalizeList(null));
        $this->assertSame('', TitleType::normalizeList(''));
        $this->assertSame('', TitleType::normalizeList([]));
        $this->assertSame('MOVIE', TitleType::normalizeList(TitleType::MOVIE));
        $this->assertSame('MOVIE,TV', TitleType::normalizeList('MOVIE, TV'));
        $this->assertSame('MOVIE,VIDEO_GAME', TitleType::normalizeList([TitleType::MOVIE, 'VIDEO_GAME']));

        $this->expectException(InvalidArgumentException::class);
        TitleType::normalizeList('MOVIE,INVALID_TYPE');
    }

    /**
     * Verify TitleSearch::search() accepts TitleType enum/array/string and rejects invalid types before querying.
     *
     * @return void
     */
    public function testTitleSearchAcceptsEnumAndRejectsInvalidType(): void
    {
        $config = new Config();
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturn((string) json_encode(['mainSearch' => ['edges' => []]]));
        $graphql = new GraphQL($cache, new NullLogger(), $config);

        $search = new TitleSearch($config, null, $cache, $graphql);
        $this->assertSame([], $search->search('Matrix', [TitleType::MOVIE, TitleType::TV]));

        $this->expectException(InvalidArgumentException::class);
        $search->search('Matrix', 'NOT_A_TYPE');
    }

    /**
     * Verify SortBy and SortOrder enums validate query builders.
     *
     * @return void
     */
    public function testSortEnumsInQueryBuilders(): void
    {
        $titleQuery = TitleQueries::buildAdvancedSearchQuery(10, SortBy::USER_RATING, SortOrder::DESC, '{}');
        $this->assertStringContainsString('sortBy: USER_RATING sortOrder: DESC', $titleQuery);

        $nameQuery = NameQueries::buildAdvancedNameSearchQuery(10, SortBy::BIRTH_DATE, SortOrder::ASC, '{}');
        $this->assertStringContainsString('sortBy: BIRTH_DATE sortOrder: ASC', $nameQuery);

        $calendarQuery = CalendarQueries::buildComingSoonStreamingQuery('123456', SortBy::LIST_ORDER, SortOrder::DESC);
        $this->assertStringContainsString('by: LIST_ORDER, order: DESC', $calendarQuery);

        $this->expectException(InvalidArgumentException::class);
        TitleQueries::buildAdvancedSearchQuery(10, 'BAD_SORT', SortOrder::ASC, '{}');
    }

    /**
     * Verify SortOrder rejects invalid direction strings.
     *
     * @return void
     */
    public function testSortOrderRejectsInvalidValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalendarQueries::buildComingSoonStreamingQuery('123456', SortBy::POPULARITY, 'SIDEWAYS');
    }

    /**
     * Verify MdbBase::setid() normalizes valid IDs and throws InvalidArgumentException on malformed IDs.
     *
     * @return void
     */
    public function testStrictImdbIdValidation(): void
    {
        $title = new Title('tt0133093', new Config());
        $this->assertSame('0133093', $title->imdbid());

        $padded = new Title('285331', new Config());
        $this->assertSame('0285331', $padded->imdbid());

        $name = new Name('nm0000206', new Config());
        $this->assertSame('0000206', $name->imdbid());

        $this->expectException(InvalidArgumentException::class);
        new Title('tt123', new Config());
    }

    /**
     * Verify MdbBase::setid() rejects non-digit numeric strings like floats or negative numbers.
     *
     * @return void
     */
    public function testStrictImdbIdRejectsNonDigitNumericStrings(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Name('123.45', new Config());
    }

    /**
     * Verify User::setid() throws InvalidArgumentException on malformed user IDs.
     *
     * @return void
     */
    public function testStrictUserIdValidation(): void
    {
        $user = new User('ur285331', new Config());
        $this->assertSame('285331', $user->imdbid());

        $this->expectException(InvalidArgumentException::class);
        new User('not-a-user', new Config());
    }
}
