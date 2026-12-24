<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * User reviews, FAQs, recommendations, parents guide, awards, top 250, and news component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type FaqDef from Title
 * @phpstan-import-type FeaturedReviewDef from Title
 * @phpstan-import-type MainAwardDef from Title
 * @phpstan-import-type ParentsGuideDef from Title
 * @phpstan-import-type RecommendationDef from Title
 * @phpstan-import-type TitleAwardDef from Title
 * @phpstan-import-type TitleAwardItemDef from Title
 * @phpstan-import-type TitleNewsDef from Title
 * @phpstan-import-type WatchOptionDef from Title
 */
final class TitleCommunity extends AbstractTitleComponent
{
    /**
     * Get movie frequently asked questions, it includes questions with and without answer
     * @param bool $spoil include spoilers or not, isSpoiler indicates if this question is spoiler or not
     * @phpstan-return FaqDef
     * @see IMDB page / (Faq)
     */
    public function faq(bool $spoil = false): array
    {
        $faqs = [];
        $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
        $query = TitleQueries::FRAGMENT_FAQ;
        $data = $this->graphQlGetAll("Faq", "faqs", $query, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $faqs[] = TitleHydrator::hydrateFaqEdge($edge);
            }
        }
        return $faqs;
    }

    /**
     * Get recommended movies (People who liked this...also liked)
     * @phpstan-return RecommendationDef
     * @see IMDB page / (TitlePage)
     */
    public function recommendation(): array
    {
        $recommendations = [];
        $query = TitleQueries::QUERY_RECOMMENDATIONS;
        $data = $this->graphql->query($query, "Recommendations", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $recommendations;
        }
        if (
            isset($data->title->moreLikeThisTitles->edges) &&
            is_array($data->title->moreLikeThisTitles->edges) &&
            count($data->title->moreLikeThisTitles->edges) > 0
        ) {
            foreach ($data->title->moreLikeThisTitles->edges as $edge) {
                $recommendations[] = TitleHydrator::hydrateRecommendationEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->config->recommendationThumbnailWidth,
                    $this->config->recommendationThumbnailHeight
                );
            }
        }
        return $recommendations;
    }

    /**
     * Info for parents like Violence, Drugs. Alcohol etc
     * @param bool $spoil boolean if true spoilers are also included.
     * @phpstan-return ParentsGuideDef
     */
    public function parentsGuide(bool $spoil = false): array
    {
        $parentsGuide = [];
        $filter = '';
        if ($spoil === false) {
            $filter = '(filter: {spoilers: EXCLUDE_SPOILERS})';
        }

        $query = TitleQueries::getParentsGuideQuery($filter);
        $data = $this->graphql->query($query, "ParentsGuide", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $parentsGuide;
        }
        if (
            isset($data->title->parentsGuide->categories) &&
            is_array($data->title->parentsGuide->categories) &&
            count($data->title->parentsGuide->categories) > 0
        ) {
            return TitleHydrator::hydrateParentsGuideCategories($data->title->parentsGuide->categories);
        }
        return $parentsGuide;
    }

    /**
     * Find the position of a movie or tv show in the top 250 ranked movies or tv shows
     * @return int position a number between 1..250 if ranked, 0 otherwise
     * @author Ed
     */
    public function top250(): int
    {
        $query = TitleQueries::QUERY_TOP_RATED;
        $data = $this->graphql->query($query, "TopRated", ["id" => "tt$this->imdbID"]);
        if (isset($data->title->ratingsSummary->topRanking->rank) && $data->title->ratingsSummary->topRanking->rank !== 0) {
            if ($data->title->ratingsSummary->topRanking->rank <= 250) {
                return $data->title->ratingsSummary->topRanking->rank;
            }
        }
        return 0;
    }

    /**
     * Get movie featured reviews (max 5 available)
     * @phpstan-return FeaturedReviewDef
     * @see IMDB page / (TitlePage)
     */
    public function featuredReview(): array
    {
        $featuredReviews = [];
        $query = TitleQueries::QUERY_REVIEWS;
        $data = $this->graphql->query($query, "Reviews", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $featuredReviews;
        }
        if (
            isset($data->title->featuredReviews->edges) &&
            is_array($data->title->featuredReviews->edges) &&
            count($data->title->featuredReviews->edges) > 0
        ) {
            foreach ($data->title->featuredReviews->edges as $edge) {
                $featuredReviews[] = TitleHydrator::hydrateFeaturedReviewEdge($edge);
            }
        }
        return $featuredReviews;
    }

    /**
     * watch options by category for this title
     * @Note: (DEC 2024) Only Amazon providers are returned, no others!
     * @phpstan-return WatchOptionDef
     */
    public function watchOption(): array
    {
        $watchOptionsByCategory = [];
        $query = TitleQueries::QUERY_WATCH_OPTION;
        $data = $this->graphql->query($query, "WatchOption", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $watchOptionsByCategory;
        }
        if (
            isset($data->title->watchOptionsByCategory->categorizedWatchOptionsList) &&
            is_array($data->title->watchOptionsByCategory->categorizedWatchOptionsList) &&
            count($data->title->watchOptionsByCategory->categorizedWatchOptionsList) > 0
        ) {
            return TitleHydrator::hydrateWatchOptionsList(
                $data->title->watchOptionsByCategory->categorizedWatchOptionsList
            );
        }
        return $watchOptionsByCategory;
    }

    /**
     * Get news items about this title, max 100 items!
     * @phpstan-return TitleNewsDef
     */
    public function news(): array
    {
        $news = [];
        $query = TitleQueries::QUERY_NEWS;
        $data = $this->graphql->query($query, "News", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $news;
        }
        if (
            isset($data->title->news->edges) &&
            is_array($data->title->news->edges) &&
            count($data->title->news->edges) > 0
        ) {
            foreach ($data->title->news->edges as $edge) {
                $news[] = TitleHydrator::hydrateNewsEdge($edge, $this->imageFunctions);
            }
        }
        return $news;
    }

    /**
     * Get main awards (not including total wins and total nominations)
     * @phpstan-return MainAwardDef
     * @see IMDB page / (TitlePage)
     */
    public function mainaward(): array
    {
        $query = TitleQueries::QUERY_MAIN_AWARD;
        $data = $this->graphql->query($query, "MainAward", ["id" => "tt$this->imdbID"]);
        return TitleHydrator::hydrateMainAward($data->title->prestigiousAwardSummary ?? null);
    }

    /**
     * Get all awards for a title
     * @param bool $winsOnly Default: false, set to true to only get won awards
     * @param string $event Default: "" fill eventId Example "ev0000003" to only get Oscars
     *  Possible values for $event:
     *  ev0000003 (Oscar)
     *  ev0000223 (Emmy)
     *  ev0000292 (Golden Globe)
     *  ev0000471 (National Society of Film Critics Awards, USA)
     *  ev0000004 (Academy of Science Fiction, Fantasy & Horror Films, USA)
     *  ev0000123 (BAFTA Awards)
     *  ev0000296 (Satellite Awards)
     *  ev0000453 (MTV Movie + TV Awards)
     *  ev0000511 (Online Film Critics Society Awards)
     *  ev0000786 (Empire Awards, UK)
     *  ev0001644 (DVD Exclusive Awards)
     *  ev0002704 (Online Film & Television Association)
     *  ev0002990 (Awards Circuit Community Awards)
     *  ev0003023 (Golden Schmoes Awards)
     *  ev0000133 (Critics Choice Awards)
     *  ev0000403 (London Critics Circle Film Awards)
     *  ev0000530 (People's Choice Awards, USA)
     *
     * @phpstan-return TitleAwardDef
     *
     * @see IMDB page / (TitlePage)
     */
    public function award(bool $winsOnly = false, string $event = ""): array
    {
        $filter = $this->awardFilter($winsOnly, $event);
        $query = TitleQueries::FRAGMENT_AWARD;
        $data = $this->graphQlGetAll("Award", "awardNominations", $query, $filter);
        return TitleHydrator::hydrateAwardEdges($data, $this->imageFunctions);
    }

    /**
     * Build award filter string
     * @param bool $winsOnly
     * @param string $event eventId
     * @return string $filter
     */
    public function awardFilter(bool $winsOnly, string $event): string
    {
        $filter = ', sort: {by: PRESTIGIOUS, order: DESC}';
        if ($event !== '' || $winsOnly === true) {
            $filter .= ', filter:{';
            if ($winsOnly === true) {
                $filter .= 'wins:WINS_ONLY';
                if ($event === '') {
                    $filter .= '}';
                } else {
                    $filter .= ', events:"' . trim($event) . '"}';
                }
            } else {
                $filter .= 'events:"' . trim($event) . '"}';
            }
        }
        return $filter;
    }
}
