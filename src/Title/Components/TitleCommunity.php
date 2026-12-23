<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title\TitleQueries;

/**
 * User reviews, FAQs, recommendations, parents guide, awards, top 250, and news component for Title.
 *
 * @see \Imdb\Title
 */
class TitleCommunity extends AbstractTitleComponent
{
    protected int $mainTop250 = 0;
    /** @var array{award: string|null, nominations: int|null, wins: int|null}|array{} */
    protected array $mainAwards = array();
    /** @var array<string, list<array{awardYear: int|null, awardWinner: bool, awardCategory: string|null, awardName: string|null, awardNotes: string|null, awardPersons: list<array{creditId: string|null, creditName: string|null, creditNote: string|null, nameFullImageUrl: string|null, nameThumbImageUrl: string|null}>, awardOutcome: string}>|array{win: int, nom: int}> */
    protected array $awards = array();
    /** @var list<array{title: string|null, imdbid: string|null, rating: int|null, img: string|null, year: int|null}> */
    protected array $recommendations = array();
    /** @var array<string, array{severity: string|null, severityVotedFor: int|null, totalSeverityVotes: int|null, guideItems: list<array{isSpoiler: bool, guideText: string|null}>}> */
    protected array $parentsGuide = array();
    /** @var list<array{authorNickName: string|null, authorRating: int|null, summaryText: string|null, reviewText: string|null, submissionDate: string|null}> */
    protected array $featuredReviews = array();
    /** @var list<array{question: string|null, answer: string|null, isSpoiler: bool|null}> */
    protected array $faqs = array();
    /** @var array<string, list<array{providerId: string|null, providerName: string|null, logoUrl: string|null}>> */
    protected array $watchOption = array();
    /** @var list<array{id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null}> */
    protected array $news = array();

    /**
     * Get movie frequently asked questions, it includes questions with and without answer
     * @param bool $spoil include spoilers or not, isSpoiler indicates if this question is spoiler or not
     * @phpstan-return list<array{question: string|null, answer: string|null, isSpoiler: bool|null}>
     * @see IMDB page / (Faq)
     */
    public function faq(bool $spoil = false): array
    {
        if ($this->faqs === []) {
            $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = TitleQueries::FRAGMENT_FAQ;
            $data = $this->graphQlGetAll("Faq", "faqs", $query, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $this->faqs[] = array(
                        'question' => $edge->node->question->plainText,
                        'answer' => $edge->node->answer->plainText,
                        'isSpoiler' => $edge->node->isSpoiler
                    );
                }
            }
        }
            return $this->faqs;
    }

    /**
     * Get recommended movies (People who liked this...also liked)
     * @return list<array{title: string|null, imdbid: string|null, rating: int|null, img: string|null, year: int|null}>
     * @see IMDB page / (TitlePage)
     */
    public function recommendation(): array
    {
        if ($this->recommendations === []) {
            $query = TitleQueries::QUERY_RECOMMENDATIONS;
            $data = $this->graphql->query($query, "Recommendations", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->recommendations;
            }
            if (
                isset($data->title->moreLikeThisTitles->edges) &&
                is_array($data->title->moreLikeThisTitles->edges) &&
                count($data->title->moreLikeThisTitles->edges) > 0
            ) {
                foreach ($data->title->moreLikeThisTitles->edges as $edge) {
                    $thumb = null;
                    if (isset($edge->node->primaryImage->url, $edge->node->primaryImage->width, $edge->node->primaryImage->height) && is_string($edge->node->primaryImage->url) && $edge->node->primaryImage->url !== '') {
                        $fullImageWidth = $edge->node->primaryImage->width;
                        $fullImageHeight = $edge->node->primaryImage->height;
                        $newImageWidth = $this->config->recommendationThumbnailWidth;
                        $newImageHeight = $this->config->recommendationThumbnailHeight;
                        $img = str_replace('.jpg', '', $edge->node->primaryImage->url);
                        $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, $newImageWidth, $newImageHeight);
                        $thumb = $img . $parameter;
                    }
                    $rawRecId = $edge->node->id ?? null;
                    $this->recommendations[] = array(
                        'title' => isset($edge->node->titleText->text) ?
                                        $edge->node->titleText->text : null,
                        'imdbid' => is_string($rawRecId) ?
                                        str_replace('tt', '', $rawRecId) : null,
                        'rating' => isset($edge->node->ratingsSummary->aggregateRating) ?
                                        $edge->node->ratingsSummary->aggregateRating : null,
                        'img' => $thumb,
                        'year' => isset($edge->node->releaseYear->year) ?
                                        $edge->node->releaseYear->year : null
                    );
                }
            }
        }
        return $this->recommendations;
    }

    /**
     * Info for parents like Violence, Drugs. Alcohol etc
     * @param bool $spoil boolean if true spoilers are also included.
     * @return array<string, array{severity: string|null, severityVotedFor: int|null, totalSeverityVotes: int|null, guideItems: list<array{isSpoiler: bool, guideText: string|null}>}>
     */
    public function parentsGuide(bool $spoil = false): array
    {
            $filter = '';
        if ($spoil === false) {
            $filter = '(filter: {spoilers: EXCLUDE_SPOILERS})';
        }

            $query = TitleQueries::getParentsGuideQuery($filter);
            $data = $this->graphql->query($query, "ParentsGuide", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title)) {
            return $this->parentsGuide;
        }
        if (
                isset($data->title->parentsGuide->categories) &&
                is_array($data->title->parentsGuide->categories) &&
                count($data->title->parentsGuide->categories) > 0
        ) {
            foreach ($data->title->parentsGuide->categories as $category) {
                $guideItems = array();
                if (
                    isset($category->guideItems->edges) &&
                    is_array($category->guideItems->edges) &&
                    count($category->guideItems->edges) > 0
                ) {
                    foreach ($category->guideItems->edges as $edge) {
                        $guideItems[] = array(
                            'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler) ?
                                                $edge->node->isSpoiler : false,
                            'guideText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) ?
                                                $edge->node->text->plainText : null
                        );
                    }
                }
                $categoryId = isset($category->category->id) && is_string($category->category->id) ?
                                    strtolower($category->category->id) : '';
                $this->parentsGuide[$categoryId] = array(
                    'severity' => isset($category->severity->text) && is_string($category->severity->text) ?
                                        $category->severity->text : null,
                    'severityVotedFor' => isset($category->severity->votedFor) && is_int($category->severity->votedFor) ?
                                                $category->severity->votedFor : null,
                    'totalSeverityVotes' => isset($category->totalSeverityVotes) && is_int($category->totalSeverityVotes) ?
                                                $category->totalSeverityVotes : null,
                    'guideItems' => $guideItems
                );
            }
        }
        return $this->parentsGuide;
    }

    /**
     * Find the position of a movie or tv show in the top 250 ranked movies or tv shows
     * @return int position a number between 1..250 if ranked, 0 otherwise
     * @author Ed
     */
    public function top250(): int
    {
        if ($this->mainTop250 === 0) {
            $query = TitleQueries::QUERY_TOP_RATED;
            $data = $this->graphql->query($query, "TopRated", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->ratingsSummary->topRanking->rank) && $data->title->ratingsSummary->topRanking->rank !== 0) {
                if ($data->title->ratingsSummary->topRanking->rank <= 250) {
                    $this->mainTop250 = $data->title->ratingsSummary->topRanking->rank;
                }
            }
        }
        return $this->mainTop250;
    }

    /**
     * Get movie featured reviews (max 5 available)
     * @return list<array{authorNickName: string|null, authorRating: int|null, summaryText: string|null, reviewText: string|null, submissionDate: string|null}>
     * @see IMDB page / (TitlePage)
     */
    public function featuredReview(): array
    {
        if ($this->featuredReviews === []) {
            $query = TitleQueries::QUERY_REVIEWS;
            $data = $this->graphql->query($query, "Reviews", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->featuredReviews;
            }
            if (
                isset($data->title->featuredReviews->edges) &&
                is_array($data->title->featuredReviews->edges) &&
                count($data->title->featuredReviews->edges) > 0
            ) {
                foreach ($data->title->featuredReviews->edges as $edge) {
                    $this->featuredReviews[] = array(
                    'authorNickName' => isset($edge->node->author->nickName) ?
                                              $edge->node->author->nickName : null,
                    'authorRating' => isset($edge->node->authorRating) ?
                                            $edge->node->authorRating : null,
                    'summaryText' => isset($edge->node->summary->originalText) ?
                                           $edge->node->summary->originalText : null,
                    'reviewText' => isset($edge->node->text->originalText->plainText) ?
                                          $edge->node->text->originalText->plainText : null,
                    'submissionDate' => isset($edge->node->submissionDate) ?
                                              $edge->node->submissionDate : null
                    );
                }
            }
        }
        return $this->featuredReviews;
    }

    /**
     * watch options by category for this title
     * @Note: (DEC 2024) Only Amazon providers are returned, no others!
     * @return array<string, list<array{providerId: string|null, providerName: string|null, logoUrl: string|null}>>
     */
    public function watchOption(): array
    {
        if ($this->watchOption === []) {
            $query = TitleQueries::QUERY_WATCH_OPTION;
            $data = $this->graphql->query($query, "WatchOption", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->watchOption;
            }
            if (
                isset($data->title->watchOptionsByCategory->categorizedWatchOptionsList) &&
                is_array($data->title->watchOptionsByCategory->categorizedWatchOptionsList) &&
                count($data->title->watchOptionsByCategory->categorizedWatchOptionsList) > 0
            ) {
                foreach ($data->title->watchOptionsByCategory->categorizedWatchOptionsList as $item) {
                    $watchOptions = array();
                    $rawCategoryName = isset($item->categoryName->value) && is_string($item->categoryName->value) ?
                                        $item->categoryName->value : '';
                    $categoryName = strtolower(str_replace('/', '-', $rawCategoryName));
                    if (
                        isset($item->watchOptions) &&
                        is_array($item->watchOptions) &&
                        count($item->watchOptions) > 0
                    ) {
                        foreach ($item->watchOptions as $option) {
                            $logoUrl = null;
                            if (
                                isset($option->provider->logos->icon->url) &&
                                is_string($option->provider->logos->icon->url) &&
                                $option->provider->logos->icon->url !== ''
                            ) {
                                $img = str_replace('.png', '', $option->provider->logos->icon->url);
                                $logoUrl = $img . 'QL100_UX250_.png';
                            }
                            $watchOptions[] = array(
                                'providerId' => isset($option->provider->id) && is_string($option->provider->id) ?
                                                    $option->provider->id : null,
                                'providerName' => isset($option->provider->name->value) && is_string($option->provider->name->value) ?
                                                        $option->provider->name->value : null,
                                'logoUrl' => $logoUrl
                            );
                        }
                    }
                    $this->watchOption[$categoryName] = $watchOptions;
                }
            }
        }
        return $this->watchOption;
    }

    /**
     * Get news items about this title, max 100 items!
     * @return list<array{id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null}>
     */
    public function news(): array
    {
        if ($this->news === []) {
            $query = TitleQueries::QUERY_NEWS;
            $data = $this->graphql->query($query, "News", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->news;
            }
            if (
                isset($data->title->news->edges) &&
                is_array($data->title->news->edges) &&
                count($data->title->news->edges) > 0
            ) {
                foreach ($data->title->news->edges as $edge) {
                    $thumbUrl = null;
                    if (isset($edge->node->image->url, $edge->node->image->width, $edge->node->image->height) && is_string($edge->node->image->url) && $edge->node->image->url !== '') {
                        $fullImageWidth = $edge->node->image->width;
                        $fullImageHeight = $edge->node->image->height;
                        $img = str_replace('.jpg', '', $edge->node->image->url);
                        $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, 500, 281);
                        $thumbUrl = $img . $parameter;
                    }
                    $rawNewsId = $edge->node->id ?? null;
                    $this->news[] = array(
                        'id' => is_string($rawNewsId) ?
                                    str_replace('ni', '', $rawNewsId) : '',
                        'title' => isset($edge->node->articleTitle->plainText) && is_string($edge->node->articleTitle->plainText) ?
                                        $edge->node->articleTitle->plainText : null,
                        'author' => isset($edge->node->byline) && is_string($edge->node->byline) ?
                                        $edge->node->byline : null,
                        'date' => isset($edge->node->date) && is_string($edge->node->date) ?
                                        $edge->node->date : null,
                        'extUrl' => isset($edge->node->externalUrl) && is_string($edge->node->externalUrl) ?
                                        $edge->node->externalUrl : null,
                        'extHomepageUrl' => isset($edge->node->source->homepage->url) && is_string($edge->node->source->homepage->url) ?
                                                $edge->node->source->homepage->url : null,
                        'extHomepageLabel' => isset($edge->node->source->homepage->label) && is_string($edge->node->source->homepage->label) ?
                                                    $edge->node->source->homepage->label : null,
                        'textHtml' => isset($edge->node->text->plaidHtml) && is_string($edge->node->text->plaidHtml) ?
                                            $edge->node->text->plaidHtml : null,
                        'textText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText) ?
                                            $edge->node->text->plainText : null,
                        'thumbnailUrl' => $thumbUrl
                    );
                }
            }
        }
        return $this->news;
    }

    /**
     * Get main awards (not including total wins and total nominations)
     * @return array{
     *     award: string|null,
     *     nominations: int|null,
     *     wins: int|null
     * }
     * @see IMDB page / (TitlePage)
     */
    public function mainaward(): array
    {
        if ($this->mainAwards === []) {
            $this->mainAwards = [
                'award' => null,
                'nominations' => null,
                'wins' => null,
            ];
            $query = TitleQueries::QUERY_MAIN_AWARD;
            $data = $this->graphql->query($query, "MainAward", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->prestigiousAwardSummary) && $data->title->prestigiousAwardSummary instanceof \stdClass) {
                $this->mainAwards = array(
                    'award' => $data->title->prestigiousAwardSummary->award->text,
                    'nominations' => $data->title->prestigiousAwardSummary->nominations,
                    'wins' => $data->title->prestigiousAwardSummary->wins
                );
            }
        }
        return $this->mainAwards;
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
     * @return array<string, list<array{awardYear: int|null, awardWinner: bool, awardCategory: string|null, awardName: string|null, awardNotes: string|null, awardPersons: list<array{creditId: string|null, creditName: string|null, creditNote: string|null, nameFullImageUrl: string|null, nameThumbImageUrl: string|null}>, awardOutcome: string}>|array{win: int, nom: int}>
     *
     * @see IMDB page / (TitlePage)
     */
    public function award(bool $winsOnly = false, string $event = ""): array
    {
            $filter = $this->awardFilter($winsOnly, $event);
        if ($this->awards === []) {
            $query = TitleQueries::FRAGMENT_AWARD;
            $data = $this->graphQlGetAll("Award", "awardNominations", $query, $filter);
            $winnerCount = 0;
            $nomineeCount = 0;
            /** @var array<string, list<array{awardYear: int|null, awardWinner: bool, awardCategory: string|null, awardName: string|null, awardNotes: string|null, awardPersons: list<array{creditId: string|null, creditName: string|null, creditNote: string|null, nameFullImageUrl: string|null, nameThumbImageUrl: string|null}>, awardOutcome: string}>> $awardsByEvent */
            $awardsByEvent = array();
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $eventName = isset($edge->node->award->event->text) && is_string($edge->node->award->event->text) ?
                                    $edge->node->award->event->text : '';
                    $awardIsWinner = $edge->node->isWinner;
                    $conclusion = $awardIsWinner === true ? "Winner" : "Nominee";
                    $awardIsWinner === true ? $winnerCount++ : $nomineeCount++;
                    //credited persons
                    $names = array();
                    if (
                        isset($edge->node->awardedEntities->secondaryAwardNames) &&
                        is_array($edge->node->awardedEntities->secondaryAwardNames) &&
                        count($edge->node->awardedEntities->secondaryAwardNames) > 0
                    ) {
                        foreach ($edge->node->awardedEntities->secondaryAwardNames as $creditor) {
                            $nameThumbImageUrl = null;
                            $nameFullImageUrl = null;
                            if (isset($creditor->name->primaryImage->url) && is_string($creditor->name->primaryImage->url) && $creditor->name->primaryImage->url !== '') {
                                $img = str_replace('.jpg', '', $creditor->name->primaryImage->url);
                                $nameFullImageUrl = $img . 'QL100_UX1000_.jpg';
                                if (isset($creditor->name->primaryImage->width, $creditor->name->primaryImage->height)) {
                                    $fullImageWidth = $creditor->name->primaryImage->width;
                                    $fullImageHeight = $creditor->name->primaryImage->height;
                                    $newImageWidth = 140;
                                    $newImageHeight = 207;
                                    $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, $newImageWidth, $newImageHeight);
                                    $nameThumbImageUrl = $img . $parameter;
                                }
                            }
                            $rawCreditId = $creditor->name->id ?? null;
                            $names[] = array(
                                'creditId' => is_string($rawCreditId) ?
                                                    str_replace('nm', '', $rawCreditId) : null,
                                'creditName' => isset($creditor->name->nameText->text) ?
                                                    $creditor->name->nameText->text : null,
                                'creditNote' => isset($creditor->note->plainText) ?
                                                    trim($creditor->note->plainText, " ()") : null,
                                'nameFullImageUrl' => $nameFullImageUrl,
                                'nameThumbImageUrl' => $nameThumbImageUrl
                            );
                        }
                    }

                    $awardsByEvent[$eventName][] = array(
                        'awardYear' => isset($edge->node->award->eventEdition->year) ?
                                            $edge->node->award->eventEdition->year : null,
                        'awardWinner' => $awardIsWinner,
                        'awardCategory' => isset($edge->node->award->category->text) ?
                                                $edge->node->award->category->text : null,
                        'awardName' => isset($edge->node->award->text) ?
                                            $edge->node->award->text : null,
                        'awardNotes' => isset($edge->node->award->notes->plainText) ?
                                            $edge->node->award->notes->plainText : null,
                        'awardPersons' => $names,
                        'awardOutcome' => $conclusion
                    );
                }
            }
            $this->awards = $awardsByEvent;
            if ($winnerCount > 0 || $nomineeCount > 0) {
                $this->awards['total'] = array(
                    'win' => $winnerCount,
                    'nom' => $nomineeCount
                );
            }
        }
        return $this->awards;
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
