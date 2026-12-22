<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * TV episodes, seasons, and airdate component for Title.
 *
 * @see \Imdb\Title
 */
class TitleEpisodes extends AbstractTitleComponent
{
    /** @var array<array-key, list<array{imdbid: string|null, title: string|null, airdate: string|null, airdateParts: array{day: int|null, month: int|null, year: int|null}, plot: string|null, season: int|string, episode: int|string|null, imgUrl: string|null}>> */
    protected array $seasonEpisodes = array();
    protected ?bool $isOngoing = null;

    /**
     * Get the series episode(s)
     * @see IMDB page /episodes
     * @param bool $thumb boolean true: thumbnail (cropped from center 224x126), false: large (max width 1000 pixels)
     * @param int $yearbased This gives user control if returned episodes are yearbased or season based
     * @version The outer array keys reflects the real season seasonnumber! Episodes can start at 0 (pilot episode)
     * @return array<array-key, list<array{imdbid: string|null, title: string|null, airdate: string|null, airdateParts: array{day: int|null, month: int|null, year: int|null}, plot: string|null, season: int|string, episode: int|string|null, imgUrl: string|null}>>
     */
    public function episode(bool $thumb = true, int $yearbased = 0): array
    {
        if ($this->title->movietype() === "TV Series" || $this->title->movietype() === "TV Mini Series") {
            if ($this->seasonEpisodes === []) {
                // Check if season or year based
                $seasonsData = $this->seasonYearCheck($yearbased);
                if ($seasonsData === false) {
                    return $this->seasonEpisodes;
                }
                if (is_array($seasonsData) && count($seasonsData) > 0) {
                    foreach ($seasonsData as $seasonsDataEdge) {
                        if (!isset($seasonsDataEdge->node->text) || $seasonsDataEdge->node->text === '') {
                            return $this->seasonEpisodes;
                        }
                        $seasonYear = $seasonsDataEdge->node->text;
                        $filter = $this->buildFilter($seasonYear);
                        if ($seasonYear === "Unknown") { //this is intended capitol
                            $seasonYear = -1;
                        }
                        // Get all episodes
                        $episodesData = $this->graphQlGetAllEpisodes($filter);
                        $episodes = array();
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
                        $this->seasonEpisodes[$seasonYear] = $episodes;
                    }
                }
            }
        }
            return $this->seasonEpisodes;
    }

    /**
     * Boolean flag if this is a still running tv series or ended
     * @return bool false if ended, true if still running or null (not a tv series)
     */
    public function isOngoing(): bool
    {
        $query = TitleQueries::QUERY_IS_ONGOING;
        $data = $this->graphql->query($query, "IsOngoing", ["id" => "tt$this->imdbID"]);
        $this->isOngoing = $data->title->episodes->isOngoing ?? null;
        return (bool) $this->isOngoing;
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
     * @return array<string, mixed>
     */
    protected function graphQlGetAllEpisodes(string $filter): array
    {
            $query = TitleQueries::getEpisodesQuery($filter);
            // strip spaces from query due to hosters request limit
            $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));

            // Results are paginated, so loop until we've got all the data
            $endCursor = null;
            $hasNextPage = true;
            $edges = array();
        while ($hasNextPage) {
            $data = $this->graphql->query($fullQuery, "Episodes", ["id" => "tt$this->imdbID", "after" => $endCursor]);
            $edges = array_merge($edges, $data->title->episodes->episodes->edges);
            $hasNextPage = $data->title->episodes->episodes->pageInfo->hasNextPage;
            $endCursor = $data->title->episodes->episodes->pageInfo->endCursor;
        }
            return $edges;
    }
}
