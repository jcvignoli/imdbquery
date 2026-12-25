<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Calendar\Components\ComingSoonCalendar;
use Imdb\Calendar\Components\StreamingCalendar;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Obtains information about upcoming movie releases as seen on IMDb
 * https://www.imdb.com/calendar
 *
 * @phpstan-type ComingSoonItemDef array{title: string, imdbid: string, genres: list<string>, cast: list<string>, imgUrl: string}
 * @phpstan-type ComingSoonDef array<string, list<ComingSoonItemDef>>
 * @phpstan-type ComingSoonStreamingCreditsDef array<string, list<array{nameId: string, name: string}>>
 * @phpstan-type ComingSoonStreamingItemDef array{id: string, title: string, type: string, year: int, description: string, runtime: int, rating: float, votes: int, metacritic: int, plot: string, thumbUrl: string, credits: ComingSoonStreamingCreditsDef}
 * @phpstan-type ComingSoonStreamingDef array{listId: string, listName: string, listCreateDate: string, listLastModifiedDate: string, items: list<ComingSoonStreamingItemDef>}|array{}
 */
final class Calendar extends MdbBase
{
    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        protected readonly Image $imageFunctions = new Image(),
        ?GraphQL $graphql = null
    ) {
        parent::__construct($config, $logger, $cache, $graphql);
    }

    /**
     * Get the coming soon theatrical/TV releases component.
     *
     * @return ComingSoonCalendar
     */
    public function releases(): ComingSoonCalendar
    {
        return new ComingSoonCalendar(
            $this->graphql,
            $this->imageFunctions,
            $this->config->calendarThumbnailWidth,
            $this->config->calendarThumbnailHeight
        );
    }

    /**
     * Get the streaming providers calendar component.
     *
     * @return StreamingCalendar
     */
    public function streaming(): StreamingCalendar
    {
        return new StreamingCalendar(
            $this->graphql,
            $this->config,
            $this->imageFunctions,
            $this->config->calendarThumbnailWidth,
            $this->config->calendarThumbnailHeight
        );
    }

    /**
     * Get upcoming movie releases as seen on IMDb
     * @param string $region This defines which country's releases are returned like DE, NL, US
     * @param string $type This defines which type is returned, MOVIE, TV or TV_EPISODE
     * @param int $startDateOverride This defines the startDate override like +3 or -5 of default todays day
     * @param int $endDateOverride This defines the endDate override like +3 or -5, default + 1 year
     * @param string $disablePopularityFilter This defines if disablePopularityFilter is set or not, set to false shows all releases,
     * true only returns populair releases so less results within the given date span
     * there seems to be a limit of 100 titles but i did get more titles so i really don't know
     *
     * @phpstan-return ComingSoonDef
     */
    public function comingSoon(
        string $region = "US",
        string $type = "MOVIE",
        int $startDateOverride = 0,
        int $endDateOverride = 0,
        string $disablePopularityFilter = "true"
    ): array {
        return $this->releases()->comingSoon($region, $type, $startDateOverride, $endDateOverride, $disablePopularityFilter);
    }

    /**
     * Get upcoming releases from big streaming providers for current month.
     * See https://www.imdb.com/list/ls549391228/ (Netflix)
     * @param string $listProviderId This is the streaming provider list id like "549391228" (without ls)
     * Possible providerIds:
     *      549391228 (Netflix)
     *      549615961 (HBO MAX)
     *      549641648 (Prime Video)
     *      549359815 (Disney+)
     *      549124072 (Hulu)
     *      549641648 (Amazon Prime)
     *      549617029 (Paramount+)
     *      544306775 (TV and Streaming Calendar)
     * @phpstan-return ComingSoonStreamingDef
     */
    public function comingSoonStreaming(string $listProviderId): array
    {
        return $this->streaming()->comingSoonStreaming($listProviderId);
    }
}
