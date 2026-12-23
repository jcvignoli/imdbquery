<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Chart\Components\BoxOfficeChart;
use Imdb\Chart\Components\NameCharts;
use Imdb\Chart\Components\TitleCharts;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Obtains information about chart lists as seen on IMDb
 * https://www.imdb.com/chart
 * @Note thumbnail width and height are set in config, one setting for all methods!
 */
class Chart extends MdbBase
{
    protected Image $imageFunctions;
    protected int $newImageWidth;
    protected int $newImageHeight;
    private ?TitleCharts $titleChartsComponent = null;
    private ?NameCharts $nameChartsComponent = null;
    private ?BoxOfficeChart $boxOfficeComponent = null;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->thumbnailWidth;
        $this->newImageHeight = $this->config->thumbnailHeight;
    }

    /**
     * Get the lazy-loaded title charts component.
     *
     * @return TitleCharts
     */
    public function titles(): TitleCharts
    {
        if ($this->titleChartsComponent === null) {
            $this->titleChartsComponent = new TitleCharts(
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->titleChartsComponent;
    }

    /**
     * Get the lazy-loaded name charts component.
     *
     * @return NameCharts
     */
    public function names(): NameCharts
    {
        if ($this->nameChartsComponent === null) {
            $this->nameChartsComponent = new NameCharts(
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->nameChartsComponent;
    }

    /**
     * Get the lazy-loaded box office chart component.
     *
     * @return BoxOfficeChart
     */
    public function boxOffice(): BoxOfficeChart
    {
        if ($this->boxOfficeComponent === null) {
            $this->boxOfficeComponent = new BoxOfficeChart(
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->boxOfficeComponent;
    }

    /**
     * Get top250 titles lists as seen on IMDb https://www.imdb.com/chart
     *
     * @param string $listType This defines different kind of lists like top250 Movie or TV
     * possible values for $listType:
     *   BOTTOM_100
     *       Overall IMDb Bottom 100 Feature List
     *   TOP_250
     *       Overall IMDb Top 250 Feature List
     *   TOP_250_ENGLISH
     *       Top 250 English Feature List
     *   TOP_250_TV
     *       Overall IMDb Top 250 TV List
     *
     * @phpstan-return list<array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     rank: int,
     *     rating: float,
     *     votes: int,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     imgUrl: string|null
     * }>
     */
    public function top250Title(string $listType = 'TOP_250'): array
    {
        return $this->titles()->top250Title($listType);
    }

    /**
     * Get top250 Names lists (Not seen on IMDb afaik)
     * @phpstan-return list<array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }>
     */
    public function top250Name(): array
    {
        return $this->names()->top250Name();
    }

    /**
     * Get most popular Names lists as seen on https://imdb.com/chart/starmeter
     * @phpstan-return list<array{
     *     name: string,
     *     imdbid: string,
     *     rank: int|null,
     *     credits: list<string>,
     *     knownFor: array{
     *         id: string|null,
     *         title: string|null,
     *         year: int|null
     *     }|null,
     *     imgUrl: string|null
     * }>
     */
    public function mostPopularName(): array
    {
        return $this->names()->mostPopularName();
    }

    /**
     * Get most popular Titles lists as seen on https://imdb.com/chart/moviemeter
     * @param string $listType This defines different kind of lists like Movie or TV
     * possible values for $listType:
     *   LOWEST_RATED_MOVIES
     *       Lowest Rated IMDb Bottom List
     *   MOST_POPULAR_MOVIES
     *       Most Popular IMDb Movies List
     *   MOST_POPULAR_TV_SHOWS
     *       Most Popular IMDb TV List
     *   TOP_RATED_MOVIES
     *       Top Rated IMDb Movies List
     *   TOP_RATED_ENGLISH_MOVIES
     *       Top Rated English IMDb Movies List
     *   TOP_RATED_TV_SHOWS
     *       Top Rated IMDb TV List
     * @param string|null $genreId This filters the results on a genreId like "Horror"
     * GenreIDs: Action, Adult, Adventure, Animation, Biography, Comedy, Crime,
     *           Documentary, Drama, Family, Fantasy, Film-Noir, Game-Show,
     *           History, Horror, Music, Musical, Mystery, News, Reality-TV,
     *           Romance, Sci-Fi, Short, Sport, Talk-Show, Thriller, War, Western
     *
     * @phpstan-return list<array{
     *     title: string,
     *     imdbid: string,
     *     year: int|null,
     *     runtimeSeconds: int|null,
     *     runtimeText: string|null,
     *     rank: int,
     *     genre: list<string>,
     *     rating: float|null,
     *     votes: int,
     *     imgUrl: string|null
     * }>
     */
    public function mostPopularTitle(string $listType = 'MOST_POPULAR_MOVIES', ?string $genreId = null): array
    {
        return $this->titles()->mostPopularTitle($listType, $genreId);
    }

    /**
     * Get topBoxWeekend list as seen on https://www.imdb.com/chart/boxoffice/
     * max 10 results! more is not possible
     * Thumbnail is set in config for the whole class, default 140x207
     * @return array{
     *     weekendStartDate: string|null,
     *     weekendEndDate: string|null,
     *     titles: list<array{
     *         title: string,
     *         id: string|null,
     *         rating: float|null,
     *         votes: int|null,
     *         LifetimeGrossAmount: int|null,
     *         LifetimeGrossCurrency: string|null,
     *         weekendGrossAmount: int|null,
     *         weekendGrossCurrency: string|null,
     *         weeksReleased: int|null,
     *         imgUrl: string|null
     *     }>
     * }
     */
    public function topBoxOffice(): array
    {
        return $this->boxOffice()->topBoxOffice();
    }

    /**
     * Get amount of weeks between input date and current date
     * @param string $startDate like '1/2/2013' (month/day/year)
     * @param string $endDate current date! like '1/2/2013' (month/day/year)
     * @return int number of weeks
     */
    public function datediffInWeeks(string $startDate, string $endDate): int
    {
        return $this->boxOffice()->datediffInWeeks($startDate, $endDate);
    }
}
