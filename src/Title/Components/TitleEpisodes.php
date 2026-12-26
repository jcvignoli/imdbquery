<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Closure;
use Imdb\Config;
use Imdb\Dto\Episode;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;
use Psr\Log\LoggerInterface;

/**
 * TV episodes, seasons, and airdate component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type EpisodeDef from Title
 */
final class TitleEpisodes extends AbstractTitleComponent
{
    /**
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param LoggerInterface $logger PSR-3 logger
     * @param Image $imageFunctions Image URL helper
     * @param null|(Closure(): string) $movietypeProvider Optional callback resolving the title's movietype
     */
    public function __construct(
        string $imdbID,
        GraphQL $graphql,
        Config $config,
        LoggerInterface $logger,
        Image $imageFunctions,
        private readonly ?Closure $movietypeProvider = null
    ) {
        parent::__construct($imdbID, $graphql, $config, $logger, $imageFunctions);
    }

    /**
     * Get the series episode(s)
     * @see IMDB page /episodes
     * @param bool $thumb boolean true: thumbnail (cropped from center 224x126), false: large (max width 1000 pixels)
     * @param int $yearbased This gives user control if returned episodes are yearbased or season based
     * @version The outer array keys reflects the real season seasonnumber! Episodes can start at 0 (pilot episode)
     * @phpstan-return array<array-key, list<EpisodeDef>>
     */
    public function episode(bool $thumb = true, int $yearbased = 0): array
    {
        $seasonEpisodes = [];
        $movietype = $this->movietypeProvider !== null ? ($this->movietypeProvider)() : '';
        if ($movietype === "TV Series" || $movietype === "TV Mini Series") {
            // Check if season or year based
            $seasonsData = $this->seasonYearCheck($yearbased);
            if ($seasonsData === false) {
                return $seasonEpisodes;
            }
            if (is_array($seasonsData) && count($seasonsData) > 0) {
                foreach ($seasonsData as $seasonsDataEdge) {
                    if (!isset($seasonsDataEdge->node->text) || $seasonsDataEdge->node->text === '') {
                        return $seasonEpisodes;
                    }
                    $seasonYear = $seasonsDataEdge->node->text;
                    $filter = $this->buildFilter($seasonYear);
                    if ($seasonYear === "Unknown") { //this is intended capitol
                        $seasonYear = -1;
                    }
                    // Get all episodes
                    $episodesData = $this->graphQlGetAllEpisodes($filter);
                    $episodes = [];
                    foreach ($episodesData as $edge) {
                        $episodes[] = TitleHydrator::hydrateEpisodeEdge(
                            $edge,
                            $seasonYear,
                            $this->imageFunctions,
                            $thumb,
                            $this->config->episodeThumbnailWidth,
                            $this->config->episodeThumbnailHeight
                        );
                    }
                    $seasonEpisodes[$seasonYear] = $episodes;
                }
            }
        }
        return $seasonEpisodes;
    }

    /**
     * Get all episodes as immutable Episode DTOs grouped by season/year.
     *
     * @param bool $thumb true for thumbnail image, false for full image
     * @param int $yearbased 0 for season-based, 1 for year-based
     * @return array<int|string, list<Episode>>
     */
    public function episodeDto(bool $thumb = true, int $yearbased = 0): array
    {
        $seasonEpisodes = [];
        $movietype = $this->movietypeProvider !== null ? ($this->movietypeProvider)() : '';
        if ($movietype === "TV Series" || $movietype === "TV Mini Series") {
            $seasonsData = $this->seasonYearCheck($yearbased);
            if ($seasonsData === false) {
                return $seasonEpisodes;
            }
            if (is_array($seasonsData) && count($seasonsData) > 0) {
                foreach ($seasonsData as $seasonsDataEdge) {
                    if (!isset($seasonsDataEdge->node->text) || $seasonsDataEdge->node->text === '') {
                        return $seasonEpisodes;
                    }
                    $seasonYear = $seasonsDataEdge->node->text;
                    $filter = $this->buildFilter($seasonYear);
                    if ($seasonYear === "Unknown") {
                        $seasonYear = -1;
                    }
                    $episodesData = $this->graphQlGetAllEpisodes($filter);
                    $episodes = [];
                    foreach ($episodesData as $edge) {
                        $episodes[] = TitleHydrator::hydrateEpisodeDto(
                            $edge,
                            $seasonYear,
                            $this->imageFunctions,
                            $thumb,
                            $this->config->episodeThumbnailWidth,
                            $this->config->episodeThumbnailHeight
                        );
                    }
                    $seasonEpisodes[$seasonYear] = $episodes;
                }
            }
        }

        return $seasonEpisodes;
    }

    /**
     * Boolean flag if this is a still running tv series or ended
     * @return bool false if ended, true if still running or null (not a tv series)
     */
    public function isOngoing(): bool
    {
        $query = TitleQueries::QUERY_IS_ONGOING;
        $data = $this->graphql->query($query, "IsOngoing", ["id" => "tt$this->imdbID"]);
        return (bool) ($data->title->episodes->isOngoing ?? null);
    }

    /**
     * Build filter constraint for episode()
     * @param string $seasonYear node->text from season or year
     * @return string $filter
     */
    public function buildFilter(string $seasonYear): string
    {
        if (strlen($seasonYear) === 4) {
            // year based Tv Series
            $filter = 'filter:{releasedOnOrAfter:{day:1,month:1,year:' . $seasonYear . '},'
                              . 'releasedOnOrBefore:{day:31,month:12,year:' . $seasonYear . '}}';
        } else {
            // To fetch data from unknown seasons/years
            if ($seasonYear === "Unknown") { //this is intended capitol
                $SeasonUnknown = "unknown"; //this is intended not capitol
                $seasonFilter = '';
            } else {
                $seasonFilter = $seasonYear;
                $SeasonUnknown = '';
            }
            $filter = 'filter:{includeSeasons:["' . $seasonFilter . '","' . $SeasonUnknown . '"]}';
        }
        return $filter;
    }

    /**
     * Check if TV Series season or year based
     * @param int $yearbased 0: year based, 1: season based
     * @return array<array-key, \stdClass>|bool false
     */
    private function seasonYearCheck(int $yearbased): array|bool
    {
        $querySeasons = TitleQueries::QUERY_SEASONS;
        $seasonsData = $this->graphql->query($querySeasons, "Seasons", ["id" => "tt$this->imdbID"]);
        if (isset($seasonsData->title->episodes) && $seasonsData->title->episodes instanceof \stdClass) {
            if ($yearbased === 0) {
                $data = $seasonsData->title->episodes->displayableSeasons->edges;
            } else {
                $data = $seasonsData->title->episodes->displayableYears->edges;
            }
        } else {
            return false;
        }
        return $data;
    }

    /**
     * Get all episodes of a title
     * @param string $filter add filter options to query
     * @return list<\stdClass>
     */
    protected function graphQlGetAllEpisodes(string $filter): array
    {
        $query = TitleQueries::getEpisodesQuery($filter);
        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));

        return $this->graphql->paginate(
            fn (?string $cursor): array => [
                'query' => $fullQuery,
                'variables' => ['id' => "tt{$this->imdbID}", 'after' => $cursor],
            ],
            static function (\stdClass $data): ?\stdClass {
                $episodes = $data->title->episodes->episodes ?? null;
                return $episodes instanceof \stdClass ? $episodes : null;
            },
            'Episodes'
        );
    }
}
