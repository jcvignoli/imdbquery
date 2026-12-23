<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Imdb\Image;
use Imdb\Title\Components\TitleBoxOffice;
use Imdb\Title\Components\TitleCommunity;
use Imdb\Title\Components\TitleCredits;
use Imdb\Title\Components\TitleEpisodes;
use Imdb\Title\Components\TitleMedia;
use Imdb\Title\Components\TitleTechnical;
use Imdb\Title\Components\TitleTrivia;
use Imdb\Title\TitleQueries;

/**
 * A title on IMDb
 *
 * @phpstan-type CreditsArrayDef array<array-key, array{imdb: string, name: string, jobs: list<string>, attributes: list<string>, episode: array{total: int|null, year: int|null, endYear: int|null}|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null}>
 * @phpstan-type TriviaArrayDef array<string, list<array{content: string|null, names: list<array{name: string|null, id: string|null}>, trademark: string|null, isSpoiler: bool}>>
 * @phpstan-type CompCredits array<array{name: string, id: string, country: string, attribute: list<string>|string, year: int}>
 * @phpstan-type PlotDef list<array{plot: string, author: string|null}>
 * @phpstan-type BudgetDef array{amount: int|float|null, currency: string|null}|array{}
 * @phpstan-type GrossDef list<array{areatype: string, amount: string|null, currency: string|null}>
 * @phpstan-type FaqDef list<array{question: string|null, answer: string|null, isSpoiler: bool|null}>
 * @phpstan-type RecommendationDef list<array{title: string|null, imdbid: string|null, rating: int|null, img: string|null, year: int|null}>
 * @phpstan-type ParentsGuideDef array<string, array{severity: string|null, severityVotedFor: int|null, totalSeverityVotes: int|null, guideItems: list<array{isSpoiler: bool, guideText: string|null}>}>
 * @phpstan-type FeaturedReviewDef list<array{authorNickName: string|null, authorRating: int|null, summaryText: string|null, reviewText: string|null, submissionDate: string|null}>
 * @phpstan-type WatchOptionDef array<string, list<array{providerId: string|null, providerName: string|null, logoUrl: string|null}>>
 * @phpstan-type TitleNewsDef list<array{id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null}>
 * @phpstan-type MainAwardDef array{award: string|null, nominations: int|null, wins: int|null}
 * @phpstan-type TitleAwardItemDef array{awardYear: int|null, awardWinner: bool, awardCategory: string|null, awardName: string|null, awardNotes: string|null, awardPersons: list<array{creditId: string|null, creditName: string|null, creditNote: string|null, nameFullImageUrl: string|null, nameThumbImageUrl: string|null}>, awardOutcome: string}
 * @phpstan-type TitleAwardDef array<string, list<TitleAwardItemDef>|array{win: int, nom: int}>
 * @phpstan-type PrincipalCreditsDef array<string, list<array{name: string|null, imdbid: string}>>
 * @phpstan-type CastMemberDef array{imdb: string|null, name: string|null, alias: string|null, credited: bool, character: list<string>, comment: list<string>, thumb: string|null}
 * @phpstan-type EpisodeDef array{imdbid: string|null, title: string|null, airdate: string|null, airdateParts: array{day: int|null, month: int|null, year: int|null}, plot: string|null, season: int|string, episode: int|string|null, imgUrl: string|null}
 * @phpstan-type TrailerDef list<array{name: string, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, videoUrl: string|null, videoImageUrl: string|null}>
 * @phpstan-type TitleVideoDef array<string, list<array{id: string|null, name: string, runtime: string, description: string, titleName: string, titleYear: int, playbackUrl: string|null, imageUrl: string|null}>>
 * @phpstan-type RuntimeDef list<array{time: int|float|null, country: string|null, annotations: list<string>}>
 * @phpstan-type MetacriticDef array{url: string|null, score: int, reviewCount: int, reviews: array<int, array{reviewer: string|null, score: int, quote: string|null, siteName: string|null, siteUrl: string|null}>}|array{}
 * @phpstan-type TitleRankDef array{currentRank: int, changeDirection: string|null, difference: int|null}|array{}
 * @phpstan-type GenreDef array<array-key, array{mainGenre: string|null, subGenre: list<string>}>
 * @phpstan-type ReleaseDateDef array<array-key, array{country: string|null, day: int|null, month: int|null, year: int|null, attributes: list<mixed>}|string>
 * @phpstan-type AkaDef array<array{title: string|null, country: string, countryId: string|null, language: string|null, languageId: string|null, comment: array<string>|null}>
 * @phpstan-type MpaaDef list<array{country: string|null, rating: string|null, comment: list<string>}>
 * @phpstan-type ConnectionDef array<array<array{titleId: string|null, titleName: string|null, titleType: string|null, year: string|null, endYear: string|null, seriesName: string|null, description: string|null}>>
 * @phpstan-type TitleExtSitesDef array<array<array{label: string, url: string, language: list<string>}>>
 * @phpstan-type KeywordDef array<string, list<array{id: string|null, text: string}>>
 * @phpstan-type TechSpecDef list<array<string, list<string>|string|null>>
 * @phpstan-type LocationDef list<array{real: string|null, movie: list<string>}>
 * @phpstan-type GoofDef array<array-key, array<array{content: string|null, isSpoiler: bool}>>
 * @phpstan-type SoundtrackDef list<array{soundtrack: string, credits: list<string>, creditSplit: array{creditors: list<array{creditType: string|null, name: string, nameId: string|null, attribute: string|null}>, comment: list<string>}}>
 */
class Title extends MdbBase
{
    protected Image $imageFunctions;
    protected ?string $mainPlotoutline = null;
    protected ?string $mainMovietype = null;
    protected ?string $mainTitle = null;
    protected ?string $mainOriginalTitle = null;
    protected ?int $mainYear = -1;
    protected ?int $mainEndYear = -1;
    protected float $mainRating = 0.0;
    protected int $mainRatingVotes = 0;
    /** @phpstan-var PlotDef */
    protected array $plot = array();
    /** @var string[] */
    protected array $taglines = array();
    private ?TitleCredits $creditsComponent = null;
    private ?TitleMedia $mediaComponent = null;
    private ?TitleEpisodes $episodesComponent = null;
    private ?TitleBoxOffice $boxOfficeComponent = null;
    private ?TitleTrivia $triviaComponent = null;
    private ?TitleCommunity $communityComponent = null;
    private ?TitleTechnical $technicalComponent = null;

    /**
     * Create an imdb object populated with id, title, year, and movie type
     * @param string $id imdb ID
     * @param string|null $title film title
     * @param string|null $year
     * @param string|null $type
     * @param Config|null $config
     * @param LoggerInterface|null $logger OPTIONAL override default logger
     * @param CacheInterface|null $cache OPTIONAL override default cache
     * @return Title
     */
    public static function fromSearchResult(
        string $id,
        ?string $title,
        ?string $year,
        ?string $type,
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null
    ): Title {
            $imdb = new Title($id, $config, $logger, $cache);
            $imdb->mainTitle = $title;
            $imdb->mainYear = (int) $year;
            $imdb->mainMovietype = $type;
            return $imdb;
    }

    /**
     * @param string $id IMDb ID. e.g. 285331 for https://www.imdb.com/title/tt0285331/
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(string $id, ?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
            parent::__construct($config, $logger, $cache);
            $this->setid($id);
            $this->imageFunctions = new Image();
    }

    /**
     * Get movie type
     * @return string movietype (TV Series, Movie, TV Episode, TV Special, TV Movie, TV Mini Series, Video Game, TV Short, Video)
     * @see IMDB page / (TitlePage)
     * If no movietype has been defined explicitly, it returns 'Movie' -- so this is always set.
     */
    public function movietype(): string
    {
        if ($this->mainMovietype === null || $this->mainMovietype === '') {
            $this->titleYear();
            if ($this->mainMovietype === null || $this->mainMovietype === '') {
                $this->mainMovietype = 'Movie';
            }
        }
            return $this->mainMovietype;
    }

    /**
     * Get movie title
     * @return null|string title movie title (name)
     * @see IMDB page / (TitlePage)
     */
    public function title(): ?string
    {
        if ($this->mainTitle === null || $this->mainTitle === '') {
            $this->titleYear();
        }
            return $this->mainTitle;
    }

    /**
     * Get movie original title
     * @phpstan-return string|null mainOriginalTitle  movie original title
     * @see IMDB page / (TitlePage)
     */
    public function originalTitle(): ?string
    {
        if ($this->mainOriginalTitle === null || $this->mainOriginalTitle === '') {
            $this->titleYear();
        }
            return $this->mainOriginalTitle ;
    }

    /**
     * Get year
     * @return int|null year
     * @see IMDB page / (TitlePage)
     */
    public function year(): ?int
    {
        if ($this->mainYear === -1) {
            $this->titleYear();
        }
            return $this->mainYear;
    }

    /**
     * Get end-year
     * if production spanned multiple years, usually for series
     * @return int|null endyear|null
     * @see IMDB page / (TitlePage)
     */
    public function endyear(): ?int
    {
        if ($this->mainEndYear === -1) {
            $this->titleYear();
        }
            return $this->mainEndYear;
    }

    /**
     * Get movie rating
     * @return int|float or 0
     * @see IMDB page / (TitlePage)
     */
    public function rating(): int|float
    {
        if ($this->mainRating === 0.0) {
            $query = TitleQueries::QUERY_RATING;
            $data = $this->graphql->query($query, "Rating", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->ratingsSummary->aggregateRating) && (float) $data->title->ratingsSummary->aggregateRating !== 0.0) {
                $this->mainRating = $data->title->ratingsSummary->aggregateRating;
            }
        }
            return $this->mainRating;
    }

    /**
     * Return number of votes for this movie
     * @return int
     * @see IMDB page / (TitlePage)
     */
    public function votes(): int
    {
        if ($this->mainRatingVotes === 0) {
            $query = TitleQueries::QUERY_RATING_VOTES;
            $data = $this->graphql->query($query, "RatingVotes", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->ratingsSummary->voteCount) && $data->title->ratingsSummary->voteCount !== 0) {
                $this->mainRatingVotes = $data->title->ratingsSummary->voteCount;
            }
        }
            return $this->mainRatingVotes;
    }

    /**
     * Get the main Plot outline for the movie as displayed on top of title page
     * @return string|null plotoutline
     * @see IMDB page / (TitlePage)
     */
    public function plotoutline(): ?string
    {
        if ($this->mainPlotoutline === null || $this->mainPlotoutline === '') {
            $query = TitleQueries::QUERY_PLOT_OUTLINE;
            $data = $this->graphql->query($query, "PlotOutline", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->plot->plotText->plainText) && $data->title->plot->plotText->plainText !== '') {
                $this->mainPlotoutline = $data->title->plot->plotText->plainText;
            }
        }
            return $this->mainPlotoutline;
    }

    /**
     * Get movie plots without Spoilers
     * @param bool $spoil boolean if true spoilers are also included, default: false.
     * @phpstan-return PlotDef
     * @see IMDB page /plotsummary
     */
    public function plot(bool $spoil = false): array
    {
        if ($this->plot === []) {
            $filter = $spoil === false ? ',filter:{spoilers:EXCLUDE_SPOILERS}' : '';
            $query = TitleQueries::getPlotsQuery($filter);
            $data = $this->graphql->query($query, "Plots", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->plot;
            }
            if (
                isset($data->title->plots->edges) &&
                is_array($data->title->plots->edges) &&
                count($data->title->plots->edges) > 0
            ) {
                foreach ($data->title->plots->edges as $edge) {
                    if (isset($edge->node->plotText->plainText) && $edge->node->plotText->plainText !== '') {
                        $this->plot[] = array(
                            'plot' => $edge->node->plotText->plainText,
                            'author' => isset($edge->node->author) ?
                                            $edge->node->author : null
                        );
                    }
                }
            }
        }
            return $this->plot;
    }

    /**
     * Get all available taglines for the movie
     * @return string[] taglines
     * @see IMDB page /taglines
     */
    public function tagline(): array
    {
        if ($this->taglines === []) {
            $query = TitleQueries::QUERY_TAGLINES;
            $data = $this->graphql->query($query, "Taglines", ["id" => "tt$this->imdbID"]);
            if (!isset($data->title)) {
                return $this->taglines;
            }
            if (
                isset($data->title->taglines->edges) &&
                is_array($data->title->taglines->edges) &&
                count($data->title->taglines->edges) > 0
            ) {
                foreach ($data->title->taglines->edges as $edge) {
                    if (isset($edge->node->text) && $edge->node->text !== '') {
                        $this->taglines[] = $edge->node->text;
                    }
                }
            }
        }
            return $this->taglines;
    }

    /**
     * Setup title and year properties
     */
    protected function titleYear(): void
    {
            $query = TitleQueries::QUERY_TITLE_YEAR;
            $data = $this->graphql->query($query, "TitleYear", ["id" => "tt$this->imdbID"]);

            $this->mainTitle = isset($data->title->titleText->text) ?
                                     trim(str_replace('"', ':', trim($data->title->titleText->text, '"'))) : null;
            $this->mainOriginalTitle  = isset($data->title->originalTitleText->text) ?
                                              trim(str_replace('"', ':', trim($data->title->originalTitleText->text, '"'))) : null;
            $this->mainMovietype = $data->title->titleType->text ?? null;
            $this->mainYear = $data->title->releaseYear->year ?? null;
            $this->mainEndYear = $data->title->releaseYear->endYear ?? null;
    }

    /**
     * Get all edges of a field in the title type
     * @param string $queryName The cached query name
     * @param string $propertyName The field on title you want to get
     * @param string $query Graphql query that fits inside node { }
     * @param string $filter Add's extra Graphql query filters like categories
     * @return \stdClass[]
     */
    protected function graphQlGetAll(string $queryName, string $propertyName, string $query, string $filter = ''): array
    {
            $results = array();
            $after = '';
            $hasNextPage = true;
        while ($hasNextPage) {
            $gqlQuery = TitleQueries::buildGraphQlAllQuery($queryName, $propertyName, $query, $filter, $after);
            $data = $this->graphql->query($gqlQuery, $queryName, ["id" => "tt$this->imdbID"]);
            $titleVars = is_object($data->title ?? null) ? get_object_vars($data->title) : [];
            $propData = $titleVars[$propertyName] ?? null;

            if (!isset($propData->edges) || !is_array($propData->edges)) {
                return $results;
            }
            foreach ($propData->edges as $edge) {
                $results[] = $edge;
            }
            $hasNextPage = $propData->pageInfo->hasNextPage ?? false;
            $endCursor = $propData->pageInfo->endCursor ?? '';
            if ($hasNextPage === true && is_string($endCursor) && $endCursor !== '') {
                $after = ', after: "' . $endCursor . '"';
            } else {
                $hasNextPage = false;
            }
        }
            return $results;
    }

    /**
     * Check if imdbid is redirected to another id or not.
     * It sometimes happens that imdb redirects an existing id to a new id.
     * If user uses search class this check isn't nessecary as the returned results already contain a possible new imdbid
     *
     * @return string|false $titleImdbId (the new redirected imdbId) or false (no redirect)
     * @see IMDB page / (TitlePage)
     */
    public function checkRedirect(): string|false
    {
            $query = TitleQueries::QUERY_REDIRECT;
            $data = $this->graphql->query($query, "Redirect", ["id" => "tt$this->imdbID"]);
        if (
                isset($data->title->meta->canonicalId) &&
                is_string($data->title->meta->canonicalId) &&
                $data->title->meta->canonicalId !== ''
        ) {
            $titleImdbId = str_replace('tt', '', $data->title->meta->canonicalId);
            if ($titleImdbId  !== $this->imdbID) {
                // todo write to log?
                return $titleImdbId;
            } else {
                return false;
            }
        }
            return false;
    }

    /**
     * Get the lazy-loaded cast and crew credits component.
     *
     * @return TitleCredits
     */
    public function credits(): TitleCredits
    {
        if ($this->creditsComponent === null) {
            $this->creditsComponent = new TitleCredits(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->creditsComponent;
    }

    /**
     * Get the lazy-loaded photos, trailers, and video media component.
     *
     * @return TitleMedia
     */
    public function media(): TitleMedia
    {
        if ($this->mediaComponent === null) {
            $this->mediaComponent = new TitleMedia(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->mediaComponent;
    }

    /**
     * Get the lazy-loaded TV episodes component.
     *
     * @return TitleEpisodes
     */
    public function episodes(): TitleEpisodes
    {
        if ($this->episodesComponent === null) {
            $this->episodesComponent = new TitleEpisodes(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->episodesComponent;
    }

    /**
     * Get the lazy-loaded box office and company credits component.
     *
     * @return TitleBoxOffice
     */
    public function boxOffice(): TitleBoxOffice
    {
        if ($this->boxOfficeComponent === null) {
            $this->boxOfficeComponent = new TitleBoxOffice(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->boxOfficeComponent;
    }

    /**
     * Get the lazy-loaded trivia, goofs, quotes, and soundtracks component.
     *
     * @return TitleTrivia
     */
    public function extras(): TitleTrivia
    {
        if ($this->triviaComponent === null) {
            $this->triviaComponent = new TitleTrivia(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->triviaComponent;
    }

    /**
     * Get the lazy-loaded community, awards, reviews, and news component.
     *
     * @return TitleCommunity
     */
    public function community(): TitleCommunity
    {
        if ($this->communityComponent === null) {
            $this->communityComponent = new TitleCommunity(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->communityComponent;
    }

    /**
     * Get the lazy-loaded technical specs, release info, and metadata component.
     *
     * @return TitleTechnical
     */
    public function technical(): TitleTechnical
    {
        if ($this->technicalComponent === null) {
            $this->technicalComponent = new TitleTechnical(
                $this,
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }

        return $this->technicalComponent;
    }

    /**
     * Info about Production Companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function prodCompany(): array
    {
        return $this->boxOffice()->prodCompany();
    }

    /**
     * Info about distributors
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function distCompany(): array
    {
        return $this->boxOffice()->distCompany();
    }

    /**
     * Info about Special Effects companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function specialCompany(): array
    {
        return $this->boxOffice()->specialCompany();
    }

    /**
     * Info about other companies
     * @phpstan-return CompCredits
     * @see IMDB page /companycredits
     */
    public function otherCompany(): array
    {
        return $this->boxOffice()->otherCompany();
    }

    /**
     * Info about productionBudget
     * @phpstan-return BudgetDef
     * @see IMDB page /title
     */
    public function budget(): array
    {
        return $this->boxOffice()->budget();
    }

    /**
     * Info about Grosses, ranked by amount
     * @phpstan-return GrossDef
     * @see IMDB page /title
     */
    public function gross(): array
    {
        return $this->boxOffice()->gross();
    }

    /**
     * Get movie frequently asked questions, it includes questions with and without answer
     * @param bool $spoil include spoilers or not, isSpoiler indicates if this question is spoiler or not
     * @phpstan-return FaqDef
     * @see IMDB page / (Faq)
     */
    public function faq(bool $spoil = false): array
    {
        return $this->community()->faq($spoil);
    }

    /**
     * Get recommended movies (People who liked this...also liked)
     * @phpstan-return RecommendationDef
     * @see IMDB page / (TitlePage)
     */
    public function recommendation(): array
    {
        return $this->community()->recommendation();
    }

    /**
     * Info for parents like Violence, Drugs. Alcohol etc
     * @param bool $spoil boolean if true spoilers are also included.
     * @phpstan-return ParentsGuideDef
     */
    public function parentsGuide(bool $spoil = false): array
    {
        return $this->community()->parentsGuide($spoil);
    }

    /**
     * Find the position of a movie or tv show in the top 250 ranked movies or tv shows
     * @return int position a number between 1..250 if ranked, 0 otherwise
     * @author Ed
     */
    public function top250(): int
    {
        return $this->community()->top250();
    }

    /**
     * Get movie featured reviews (max 5 available)
     * @phpstan-return FeaturedReviewDef
     * @see IMDB page / (TitlePage)
     */
    public function featuredReview(): array
    {
        return $this->community()->featuredReview();
    }

    /**
     * watch options by category for this title
     * @Note: (DEC 2024) Only Amazon providers are returned, no others!
     * @phpstan-return WatchOptionDef
     */
    public function watchOption(): array
    {
        return $this->community()->watchOption();
    }

    /**
     * Get news items about this title, max 100 items!
     * @phpstan-return TitleNewsDef
     */
    public function news(): array
    {
        return $this->community()->news();
    }

    /**
     * Get main awards (not including total wins and total nominations)
     * @phpstan-return MainAwardDef
     * @see IMDB page / (TitlePage)
     */
    public function mainaward(): array
    {
        return $this->community()->mainaward();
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
        return $this->community()->award($winsOnly, $event);
    }

    /**
     * Build award filter string
     * @param bool $winsOnly
     * @param string $event eventId
     * @return string $filter
     */
    public function awardFilter(bool $winsOnly, string $event): string
    {
        return $this->community()->awardFilter($winsOnly, $event);
    }

    /**
     * Get the PrincipalCredits for this title (limited to 3 items per category)
     * @phpstan-return PrincipalCreditsDef
     * Not all categories are always available
     */
    public function principalCredits(): array
    {
        return $this->credits()->principalCredits();
    }

    /**
     * Get the actors/cast members for this title
     * @phpstan-return list<CastMemberDef>
     * @see IMDB page /fullcredits
     */
    public function cast(): array
    {
        return $this->credits()->cast();
    }

    /**
     * Get the director(s) of the movie
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function director(): array
    {
        return $this->credits()->director();
    }

    /**
     * Get the cinematographer of the title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function cinematographer(): array
    {
        return $this->credits()->cinematographer();
    }

    /**
     * Get the writer(s)
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function writer(): array
    {
        return $this->credits()->writer();
    }

    /**
     * Obtain the producer credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function producer(): array
    {
        return $this->credits()->producer();
    }

    /**
     * Obtain the composer(s) ("Original Music by...")
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function composer(): array
    {
        return $this->credits()->composer();
    }

    /**
     * Obtain the stunts credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function stunts(): array
    {
        return $this->credits()->stunts();
    }

    /**
     * Obtain thanks credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function thanks(): array
    {
        return $this->credits()->thanks();
    }

    /**
     * Obtain Visual Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function visualEffects(): array
    {
        return $this->credits()->visualEffects();
    }

    /**
     * Obtain Special Effects credits of this title
     * @return array<mixed>
     * @phpstan-return CreditsArrayDef
     * @see IMDB page /fullcredits
     */
    public function specialEffects(): array
    {
        return $this->credits()->specialEffects();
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
        return $this->episodes()->episode($thumb, $yearbased);
    }

    /**
     * Boolean flag if this is a still running tv series or ended
     * @return bool false if ended, true if still running or null (not a tv series)
     */
    public function isOngoing(): bool
    {
        return $this->episodes()->isOngoing();
    }

    /**
     * Build filter constraint for episode()
     * @param string $seasonYear node->text from season or year
     * @return string $filter
     */
    public function buildFilter(string $seasonYear): string
    {
        return $this->episodes()->buildFilter($seasonYear);
    }

    /**
     * Get the main photo image url for thumbnail or full size
     * @param bool $thumb get the thumbnail (height: 281) or large (max 1000 pixels)
     * @return string|false|null photo (string URL if found, FALSE otherwise)
     * @see IMDB page / (TitlePage)
     */
    public function photo(bool $thumb = true): string|bool|null
    {
        return $this->media()->photo($thumb);
    }

    /**
     * Save the poster/cover image to disk
     * @param string $path where to store the file
     * @param bool $thumb get the thumbnail or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return boolean success
     * @see IMDB page / (TitlePage)
     */
    public function savephoto(string $path, bool $thumb = true): bool
    {
        return $this->media()->savephoto($path, $thumb);
    }

    /**
     * Get the URL for the movies cover image
     * @param bool $thumb get the thumbnail (default) or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return string|bool url (string URL or FALSE if none)
     * @see IMDB page / (TitlePage)
     */
    public function photoLocalurl(bool $thumb = true): string|bool
    {
        return $this->media()->photoLocalurl($thumb);
    }

    /**
     * Get image URLs for (default 6) pictures from photo page
     * @param int $amount, int for how many images, max = 9999
     * @param bool $thumb
     *      true: height is always the same (set in config), width is variable!
     *      false: untouched max width 1000 pixels
     * @return list<string>
     */
    public function mainphoto(int $amount = 6, bool $thumb = true): array
    {
        return $this->media()->mainphoto($amount, $thumb);
    }

    /**
     * Get video URL's and images from videogallery page (Trailers only)
     * @param bool $customThumb Default: true
     *                  true: old style imdb custom thumb (fixed 200x150)
     *                  false: new style (fixed 500x281)
     *
     * @phpstan-return TrailerDef
     */
    public function trailer(bool $customThumb = true): array
    {
        return $this->media()->trailer($customThumb);
    }

    /**
     * Get all video URL's and images from videogallery page
     * @phpstan-return TitleVideoDef
     */
    public function video(): array
    {
        return $this->media()->video();
    }

    /**
     * Retrieve all runtimes and their descriptions
     * @phpstan-return RuntimeDef
     * time is the length in minutes, country optionally exists for alternate cuts, annotations is an array of comments
     */
    public function runtime(): array
    {
        return $this->technical()->runtime();
    }

    /**
     * Metacritic data like score and reviews
     * @phpstan-return MetacriticDef
     */
    public function metacritic(): array
    {
        return $this->technical()->metacritic();
    }

    /**
     * Get movie popularity rank
     * @phpstan-return TitleRankDef
     * @see IMDB page / (TitlePage)
     */
    public function rank(): array
    {
        return $this->technical()->rank();
    }

    /**
     * Get all spoken languages spoken in this title
     * @return string[]
     * @see IMDB page / (TitlePage)
     */
    public function language(): array
    {
        return $this->technical()->language();
    }

    /**
     * Get all genres the movie is registered for
     * @phpstan-return GenreDef
     * @see IMDB page / (TitlePage)
     */
    public function genre(): array
    {
        return $this->technical()->genre();
    }

    /**
     * Get country of origin
     * @return string[]
     * @see IMDB page / (TitlePage)
     */
    public function country(): array
    {
        return $this->technical()->country();
    }

    /**
     * Get all release dates for this title
     * @phpstan-return ReleaseDateDef
     * @see IMDB page / (TitlePage)
     */
    public function releaseDate(): array
    {
        return $this->technical()->releaseDate();
    }

    /**
     * Get movie's alternative names
     * The first item in the list will be the original title
     * @phpstan-return AkaDef
     * Ordered Ascending by Country
     * @see IMDB page ReleaseInfo
     */
    public function alsoknow(): array
    {
        return $this->technical()->alsoknow();
    }

    /**
     * Get the MPAA rating / Parental Guidance / Age rating for this title by country
     * @phpstan-return MpaaDef comment whithout brackets
     * @see IMDB Parental Guidance page / (parentalguide)
     */
    public function mpaa(): array
    {
        return $this->technical()->mpaa();
    }

    /**
     * Info about connections or references with other titles
     * @phpstan-return ConnectionDef
     * @see IMDB page /companycredits
     */
    public function connection(): array
    {
        return $this->technical()->connection();
    }

    /**
     * external websites with info of this title, excluding external reviews.
     * @phpstan-return TitleExtSitesDef
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        return $this->technical()->extSites();
    }

    /**
     * Get all keywords from movie
     * @phpstan-return KeywordDef keywords
     * @see IMDB page /keywords
     */
    public function keyword(): array
    {
        return $this->technical()->keyword();
    }

    /**
     * Get movie sound mixes
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function sound(): array
    {
        return $this->technical()->sound();
    }

    /**
     * Get movie aspect ratio like 1.66:1 or 16:9
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function aspectRatio(): array
    {
        return $this->technical()->aspectRatio();
    }

    /**
     * Get cameras used in this title
     * @phpstan-return TechSpecDef
     * @see IMDB page / (specifications)
     */
    public function camera(): array
    {
        return $this->technical()->camera();
    }

    /**
     * Get adult status of a title
     * @return bool|null
     * @see IMDB page / (TitlePage)
     */
    public function isAdult(): ?bool
    {
        return $this->technical()->isAdult();
    }

    /**
     * Get current production status of a title e.g. Released, In Development, Pre-Production, Complete, Production etc
     * @return string|null status
     */
    public function productionStatus(): ?string
    {
        return $this->technical()->productionStatus();
    }

    /**
     * Filming locations
     * real: Real filming location, movie: location in the movie
     * @phpstan-return LocationDef
     * @see IMDB page /locations
     */
    public function location(): array
    {
        return $this->technical()->location();
    }

    /**
     * Get the Crazy Credits
     * @return string[]
     * @see IMDB page /crazycredits
     */
    public function crazyCredit(): array
    {
        return $this->extras()->crazyCredit();
    }

    /**
     * Get the goofs
     * @param bool $spoil boolean if true spoilers are also included.
     * @phpstan-return GoofDef
     * @see IMDB page /goofs
     */
    public function goof(bool $spoil = false): array
    {
        return $this->extras()->goof($spoil);
    }

    /**
     * Get the quotes for a given movie
     * @return array<array<string>|string>
     * @see IMDB page /quotes
     */
    public function quote(): array
    {
        return $this->extras()->quote();
    }

    /**
     * Get the trivia info
     * @param bool $spoil if true spoilers are also included.
     * @phpstan-return TriviaArrayDef
     * @see IMDB page /trivia
     */
    public function trivia(bool $spoil = false): array
    {
        return $this->extras()->trivia($spoil);
    }

    /**
     * Get the soundtrack listing
     * @phpstan-return SoundtrackDef
     * @see IMDB page /soundtrack
     */
    public function soundtrack(): array
    {
        return $this->extras()->soundtrack();
    }

    /**
     * Get the Alternate Versions for a given movie
     * @return string[]
     * @see IMDB page /alternateversions
     */
    public function alternateVersion(): array
    {
        return $this->extras()->alternateVersion();
    }
}
