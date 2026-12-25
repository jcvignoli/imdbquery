<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Name\Components\NameBio;
use Imdb\Name\Components\NameCredits;
use Imdb\Name\Components\NameMedia;
use Imdb\Name\Components\NameProfile;
use Imdb\Name\Components\NamePublicity;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * A person on IMDb
 *
 * @phpstan-type RelativeDef array{ imdb: string|null, name: string|null, relType: string|null }
 * @phpstan-type SimpleDateDef array{ day: int|null, month: int|null, year: int|null }
 * @phpstan-type PublicityDef array{ publication: string|null, regionId: string|null, title: string|null, date: SimpleDateDef, reference: string|null, authors: list<string> }|array{}
 * @phpstan-type DateDef array{ day: int|null, month: string|null, mon: int|null, year: int|null }
 * @phpstan-type BirthDateDef array{ day: int|null, month: string|null, mon: int|null, year: int|null, place: string|null }
 * @phpstan-type DeathDateDef array{ day: int|null, month: string|null, mon: int|null, year: int|null, place: string|null, cause: string|null, status: 'ALIVE'|'DEAD'|'PRESUMED_DEAD'|null }
 * @phpstan-type RankDef array{ currentRank: int|null, changeDirection: string|null, difference: int|null }|array{}
 * @phpstan-type HeightDef array{ imperial: array{feet: int, inches: float}, metric: int }|array{}
 * @phpstan-type SpouseDef array{ imdb: string|null, name: string|null, dateText: string|null, comment: list<string>, children: int, current: string }
 * @phpstan-type MiniBioDef list<array{ desc: string|null, author: string|null }>
 * @phpstan-type SalaryDef array{ imdb: string|null, name: string|null, year: string|null, amount: string|null, currency: string|null, comment: list<string> }
 * @phpstan-type PubPrintDef list<array{ title: string|null, author: list<string>|null, publisher: string|null, isbn: string|null }>
 * @phpstan-type PubMovieDef list<array{ title: string|null, id: string, year: int|null, seriesTitle: string|null, seriesSeason: int|null, seriesEpisode: int|null }>
 * @phpstan-type PubPortrayalDef list<array{ title: string|null, id: string, year: int|null }>
 * @phpstan-type OtherWorkDef list<array{ category: string|null, fromDate: SimpleDateDef|null, toDate: SimpleDateDef|null, text: string|null }>
 * @phpstan-type ExtSitesDef array<'official'|'video'|'photo'|'sound'|'misc', list<array{ label: string|null, url: string|null, language: list<string> }>>
 * @phpstan-type KnownForDef list<array{ title: string|null, titleId: string, titleYear: int|null, titleEndYear: int|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null, titleCharacters: list<string> }>
 * @phpstan-type NameCreditsDef array<string, list<array{ titleId: string, titleName: string|null, titleType: string|null, year: int|null, endYear: int|null, characters: list<string>|null, jobs: list<string>, titleFullImageUrl: string|null, titleThumbImageUrl: string|null }>>
 * @phpstan-type NameVideoDef array<string, list<array{ id: string, name: string|null, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, playbackUrl: string, imageUrl: string|null }>>
 * @phpstan-type NameNewsDef list<array{ id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null }>
 * @phpstan-type AwardsShort = array{ awardYear: int|null, awardWinner: bool, awardCategory: string|null, awardName: string|null, awardTitles: list<array{ titleId: string, titleName: string|null, titleNote: string|null, titleFullImageUrl: string|null, titleThumbImageUrl: string|null }>, awardNotes: string|null, awardOutcome: string|null }
 * @phpstan-type AwardsWins = array{win?: int, nom?: int}
 * @phpstan-type NicknameDef list<string>
 * @phpstan-type NameTriviaDef list<string>
 * @phpstan-type TrademarkDef list<string>
 * @phpstan-type NameQuoteDef list<string>
 */
final class Name extends MdbBase
{
    protected Image $imageFunctions;
    protected ?string $fullName = null;

    private ?NameProfile $profileComponent = null;
    private ?NameMedia $mediaComponent = null;
    private ?NameBio $biographyComponent = null;
    private ?NamePublicity $publicityComponent = null;
    private ?NameCredits $creditsComponent = null;

    #----------------------------------------------------------[ Helper for NameSearch class ]---
    /**
     * Create a person object populated with id and name
     * @param string $id name ID
     * @param string|null $name person name
     * @param Config|null $config
     * @param LoggerInterface|null $logger OPTIONAL override default logger
     * @param CacheInterface|null $cache OPTIONAL override default cache
     * @param GraphQL|null $graphql OPTIONAL override shared GraphQL client
     * @return Name
     */
    public static function fromSearchResult(
        string $id,
        ?string $name,
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        ?GraphQL $graphql = null
    ): self {
        $person = new self($id, $config, $logger, $cache, $graphql);
        $person->fullName = $name;
        return $person;
    }

    /**
     * @param string $id IMDBID to use for data retrieval
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     * @param GraphQL|null $graphql OPTIONAL override shared GraphQL client
     * @param Image|null $imageFunctions OPTIONAL override shared Image helper
     */
    public function __construct(
        string $id,
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        ?GraphQL $graphql = null,
        ?Image $imageFunctions = null
    ) {
        parent::__construct($config, $logger, $cache, $graphql);
        $this->setid($id);
        $this->imageFunctions = $imageFunctions ?? new Image();
    }

    /**
     * Get the lazy-loaded profile component.
     *
     * @return NameProfile
     */
    public function profile(): NameProfile
    {
        if ($this->profileComponent === null) {
            $this->profileComponent = new NameProfile(
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }
        return $this->profileComponent;
    }

    /**
     * Get the lazy-loaded media component.
     *
     * @return NameMedia
     */
    public function media(): NameMedia
    {
        if ($this->mediaComponent === null) {
            $this->mediaComponent = new NameMedia(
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
     * Get the lazy-loaded biography component.
     *
     * @return NameBio
     */
    public function biography(): NameBio
    {
        if ($this->biographyComponent === null) {
            $this->biographyComponent = new NameBio(
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }
        return $this->biographyComponent;
    }

    /**
     * Get the lazy-loaded publicity component.
     *
     * @return NamePublicity
     */
    public function publicity(): NamePublicity
    {
        if ($this->publicityComponent === null) {
            $this->publicityComponent = new NamePublicity(
                $this->imdbID,
                $this->graphql,
                $this->config,
                $this->logger,
                $this->imageFunctions
            );
        }
        return $this->publicityComponent;
    }

    /**
     * Get the lazy-loaded credits and awards component.
     *
     * @return NameCredits
     */
    public function credits(): NameCredits
    {
        if ($this->creditsComponent === null) {
            $this->creditsComponent = new NameCredits(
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
     * Get the name of the person
     * @return string|null name full name of the person
     * @see IMDB person page / (Main page)
     */
    public function name(): ?string
    {
        if ($this->fullName === null || $this->fullName === '') {
            $this->fullName = $this->profile()->name();
        }
        return $this->fullName;
    }

    /**
     * Get the main photo image url for thumbnail or full size
     * @param bool $thumb get the thumbnail (140x207 pixels) or large (max 1000 pixels)
     * @return string|false photo (string URL if found, false otherwise)
     * @see IMDB page / (NamePage)
     */
    public function photo(bool $thumb = true): string|bool
    {
        return $this->media()->photo($thumb);
    }

    /**
     * Save the poster/cover image to disk
     * @param string $path where to store the file
     * @param boolean $thumb get the thumbnail or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return bool success
     * @see IMDB page / (NamePage)
     */
    public function savephoto(string $path, bool $thumb = true): bool
    {
        return $this->media()->savephoto($path, $thumb);
    }

    /**
     * Get the URL for the Name cover image
     * @param boolean $thumb get the thumbnail (default) or the
     *        bigger variant (max width 1000 pixels - FALSE)
     * @return string|bool url (string URL or FALSE if none)
     * @see IMDB page / (NamePage)
     */
    public function photoLocalurl(bool $thumb = true): string|bool
    {
        return $this->media()->photoLocalurl($thumb);
    }

    /**
     * Get the birth name
     * @return string|null birthname
     * @see IMDB person page /bio
     */
    public function birthname(): ?string
    {
        return $this->biography()->birthname();
    }

    /**
     * Get the nick name
     * @phpstan-return NicknameDef nicknames
     * @see IMDB person page /bio
     */
    public function nickname(): array
    {
        return $this->biography()->nickname();
    }

    /**
     * Get alternative names for a person
     * @return string[] alternative names
     * @see IMDB person page /bio
     */
    public function akaName(): array
    {
        return $this->biography()->akaName();
    }

    /**
     * Get Birthday
     * @phpstan-return BirthDateDef
     * birthday [day,month,mon,year,place]
     *         where $monthName is the month name, and $monthInt the month number
     * @see IMDB person page /bio
     */
    public function born(): array
    {
        return $this->biography()->born();
    }

    /**
     * Get date of death with place and cause
     * @phpstan-return DeathDateDef
     * @see IMDB person page /bio
     */
    public function died(): array
    {
        return $this->biography()->died();
    }

    /**
     * Get the age of the person
     * @return int|null age
     * @see IMDB person page / (Main page)
     */
    public function age(): ?int
    {
        return $this->profile()->age();
    }

    /**
     * Get primary professions of this person
     * @return array<array-key, string> all professions
     * @see IMDB person page
     */
    public function profession(): array
    {
        return $this->profile()->profession();
    }

    /**
     * Get current popularity rank of a person
     * @phpstan-return RankDef
     * @see IMDB page / (NamePage)
     */
    public function rank(): array
    {
        return $this->profile()->rank();
    }

    /**
     * Get the body height
     * imperial: array[feet (int), inches (float)], metric: int (in centimeters)
     * @phpstan-return HeightDef
     * @see IMDB person page /bio
     */
    public function height(): array
    {
        return $this->profile()->height();
    }

    /**
     * Get spouse(s)
     * MonthName is the name, MonthInt the number of the month
     * @return array<int, array<string, mixed>>
     * @phpstan-return list<SpouseDef>
     * @see IMDB person page /bio
     */
    public function spouse(): array
    {
        return $this->biography()->spouse();
    }

    /**
     * Get the Children
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function children(): array
    {
        return $this->biography()->children();
    }

    /**
     * Get the Parents
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function parents(): array
    {
        return $this->biography()->parents();
    }

    /**
     * Get the relatives
     * @phpstan-return list<RelativeDef>
     * @see IMDB person page /bio
     */
    public function relatives(): array
    {
        return $this->biography()->relatives();
    }

    /**
     * Get the person's mini bio
     * @phpstan-return MiniBioDef
     * @see IMDB person page /bio
     */
    public function bio(): array
    {
        return $this->biography()->bio();
    }

    /**
     * Get the Trivia
     * @phpstan-return NameTriviaDef trivias
     * @see IMDB person page /bio
     */
    public function trivia(): array
    {
        return $this->biography()->trivia();
    }

    /**
     * Get the Personal Quotes
     * @phpstan-return NameQuoteDef quotes
     * @see IMDB person page /bio
     */
    public function quotes(): array
    {
        return $this->biography()->quotes();
    }

    /**
     * Get the "trademarks" of the person
     * @phpstan-return TrademarkDef trademarks
     * @see IMDB person page /bio
     */
    public function trademark(): array
    {
        return $this->biography()->trademark();
    }

    /**
     * Get the salary list
     * @phpstan-return list<SalaryDef>
     * @see IMDB person page /bio
     */
    public function salary(): array
    {
        return $this->biography()->salary();
    }

    #============================================================[ /publicity ]===

    /**
     * Print media about this person
     * @phpstan-return PubPrintDef
     * @see IMDB person page /publicity
     */
    public function pubprints(): array
    {
        return $this->publicity()->pubprints();
    }

    /**
     * Biographical Movies
     * @phpstan-return PubMovieDef
     * @see IMDB person page /publicity
     */
    public function pubmovies(): array
    {
        return $this->publicity()->pubmovies();
    }

    /**
     * Portrayal listings about this person
     * @phpstan-return PubPortrayalDef
     * @see IMDB person page /publicity
     */
    public function pubportrayal(): array
    {
        return $this->publicity()->pubportrayal();
    }

    /**
     * Get the Publicity Articles of this name
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubarticle(): array
    {
        return $this->publicity()->pubarticle();
    }

    /**
     * Get the Publicity Interviews of this name
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubinterview(): array
    {
        return $this->publicity()->pubinterview();
    }

    /**
     * Get the Publicity Magazines of this name
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubmagazine(): array
    {
        return $this->publicity()->pubmagazine();
    }

    /**
     * Get the Publicity Pictorials of this name
     * @phpstan-return list<PublicityDef>
     * @see IMDB person page /publicity
     */
    public function pubpictorial(): array
    {
        return $this->publicity()->pubpictorial();
    }

    /**
     * Other works of this person
     * @phpstan-return OtherWorkDef
     * @see IMDB person page /otherworks
     */
    public function otherWorks(): array
    {
        return $this->biography()->otherWorks();
    }

    /**
     * external websites with info of this name, excluding external reviews.
     * @phpstan-return ExtSitesDef
     * @see IMDB page /externalsites
     */
    public function extSites(): array
    {
        return $this->profile()->extSites();
    }

    /**
     * Get image URLs for (default 6) pictures from photo page
     * @param int $amount how many images, max = 9999
     * @param bool $thumb boolean
     *      true: height is always the same (set in config), width is variable!
     *      false: untouched max width 1000 pixels
     * @return string[] string image source
     */
    public function mainphoto(int $amount = 6, bool $thumb = true): array
    {
        return $this->media()->mainphoto($amount, $thumb);
    }

    #-------------------------------------------------------[ Awards ]---
    /**
     * Get all awards for a name
     * @param bool $winsOnly Default: false, set to true to only get won awards
     * @param string $event Default: "" eventId Example " ev0000003" to only get Oscars
     *  Possible values for $event:
     *  ev0000003 (Oscar)
     *  ev0000223 (Emmy)
     *  ev0000292 (Golden Globe)
     *
     * @phpstan-return array<string, list<AwardsShort>|AwardsWins>
     * @see IMDB page / (TitlePage)
     */
    public function award(bool $winsOnly = false, string $event = ''): array
    {
        return $this->credits()->award($winsOnly, $event);
    }

    /**
     * All prestigious title credits for this person
     * @phpstan-return KnownForDef
     * @see IMDB person page /credits
     */
    public function creditKnownFor(): array
    {
        return $this->credits()->creditKnownFor();
    }

    /**
     * Get all credits for a person
     * @phpstan-return NameCreditsDef
     * @see IMDB page /credits
     */
    public function credit(): array
    {
        return $this->credits()->credit();
    }

    /**
     * Get all video URL's and images from videogallery page
     * @phpstan-return NameVideoDef
     */
    public function video(): array
    {
        return $this->media()->video();
    }

    /**
     * Get news items about this name, max 100 items!
     * @phpstan-return NameNewsDef
     */
    public function news(): array
    {
        return $this->media()->news();
    }

    /**
     * Check if imdbid is redirected to another id or not.
     * It sometimes happens that imdb redirects an existing id to a new id.
     * If user uses search class this check isn't nessecary as the returned results already contain a possible new imdbid
     * @info $this->imdbID The imdbid used to call this class
     * @info $nameImdbId the returned imdbid from Graphql call (in some cases this can be different)
     * @return string|false $nameImdbId (the new redirected imdbId) or false (no redirect)
     * @see IMDB page / (TitlePage)
     */
    public function checkRedirect(): string|bool
    {
        return $this->profile()->checkRedirect();
    }

    /**
     * Build award filter string
     * @param bool $winsOnly
     * @param string $event eventId
     * @return string $filter
     */
    public function awardFilter(bool $winsOnly, string $event): string
    {
        return $this->credits()->awardFilter($winsOnly, $event);
    }
}
