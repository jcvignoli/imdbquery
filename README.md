# IMDbQuery

PHP library for retrieving film, TV, and person information from IMDb via its GraphQL API.

Retrieve detailed metadata for movies, TV series, episodes, people, companies, release calendars, charts, trailers, news, and public user lists — with optional localization, PSR-16 caching, PSR-3 logging, typed enums, and immutable DTOs.

> **History**: Originally created as *IMDBPHP* by [Andreas Itzchak Rehberg](https://izzy.rehbergs.info/ "Personal Website"), later maintained by T. Boothman ([IMDbPHP](https://github.com/tboothman/imdbphp/ "IMDbPHP GIT")) and [Duck7000](https://github.com/duck7000/imdbGraphQLPHP "IMDbGraphQLPHP GIT"), and now developed here by jcv.

---

## Requirements

* **PHP >= 8.1**
* PHP extensions: `ext-curl`, `ext-dom`, `ext-json`, `ext-libxml`, `ext-zlib`
* Composer (`psr/log` and `psr/simple-cache` are installed automatically)

---

## Installation

Install via Composer:

```bash
composer require jcvignoli/imdbquery
```

If you are using the repository directly without Composer's autoloader, include `vendor/autoload.php`.

---

## Quick Start (`ImdbClient`)

The recommended entry point is `Imdb\ImdbClient`. It shares a single `Config`, PSR-3 `LoggerInterface`, PSR-16 `CacheInterface`, `GraphQL` client (preserving L1 in-memory caching and HTTP keep-alive), and `Image` helper across all facades:

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Imdb\Config;
use Imdb\ImdbClient;

$config = new Config();
$client = new ImdbClient($config); // Also accepts optional $logger, $cache, $graphql, $image

// Fetch a movie or TV series (accepts '0133093' or 'tt0133093')
$title = $client->title('0133093');
echo $title->title() . ' (' . $title->year() . ")\n";
echo 'Rating: ' . $title->rating() . ' (' . $title->votes() . " votes)\n";
echo $title->plotoutline() . "\n";

// Search for titles
$results = $client->titleSearch()->search('The Matrix');

// Fetch a person (accepts '0000206' or 'nm0000206')
$person = $client->name('0000206');
echo $person->name() . "\n";
```

You can also instantiate any facade directly (for example `new \Imdb\Title('0133093', $config)`), though `ImdbClient` avoids creating duplicate HTTP/cache instances when making multiple calls.

---

## Configuration, Caching & Logging

Customize behavior through `Imdb\Config` and pass any PSR-3 logger or PSR-16 cache implementation to `ImdbClient`:

```php
use Imdb\Config;
use Imdb\ImdbClient;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;

$config = new Config();

// Disk cache (built-in PSR-16 cache)
$config->cacheDir = __DIR__ . '/cache/';
$config->cacheUse = true;
$config->cacheStore = true;
$config->cacheExpire = 604800; // 7 days in seconds

// Localization (affects title, photo, plotoutline, recommendations on titles)
$config->useLocalization = true;
$config->country = 'FR';
$config->language = 'fr-FR';

// Image storage for savephoto() / photoLocalurl()
$config->photodir = __DIR__ . '/images/';
$config->photoroot = '/images/';

// Optional PSR-3 logger (defaults to NullLogger)
$logger = new Logger('imdb');
$logger->pushHandler(new StreamHandler('php://stderr'));

// Optional custom PSR-16 CacheInterface as 3rd argument
$client = new ImdbClient($config, $logger);
```

---

## Usage Examples

### Titles & Episodes

```php
use Imdb\Enum\TitleType;

$title = $client->title('0133093');

$titleName   = $title->title();
$original    = $title->originalTitle();
$runtime     = $title->runtime();
$genres      = $title->genres();
$cast        = $title->cast();
$director    = $title->director();
$awards      = $title->award();
$recommendations = $title->recommendation();

// Fast single-query combined summary
$combined = $client->titleCombined('0133093');

// Title search with PHP 8.1 backed enums (or comma-separated strings for BC)
$movies = $client->titleSearch()->search(
    '1408',
    [TitleType::MOVIE, TitleType::TV],
    '1955-01-01',
    '2010-01-01'
);

// Advanced title search
$advanced = $client->titleSearchAdvanced()->advancedSearch(
    searchTerm: 'Matrix',
    genres: ['Action', 'Sci-Fi'],
    types: [TitleType::MOVIE]
);
```

### People

```php
// Search for a person
$people = $client->nameSearch()->search('Keanu Reeves');

// Fetch person details
$person = $client->name('0000206');
$fullName  = $person->name();
$birthInfo = $person->born();
$bio       = $person->bio();
$knownFor  = $person->knownFor();
$credits   = $person->creditsAll();
```

### Posters & Photos

```php
$title = $client->title('0133093');

// Get remote image URL (true = thumbnail, false = full size)
$thumbUrl = $title->photo(true);
$fullUrl  = $title->photo(false);

// Save locally and resolve the web-accessible path via $config->photodir / $config->photoroot
$title->savephoto('/path/to/images/tt0133093.jpg', true);
$localUrl = $title->photoLocalurl(true);
```

### Calendar, Charts, Trailers, News, Companies, Keywords & User Lists

```php
use Imdb\Enum\NewsCategory;

// Coming soon releases
$releases = $client->calendar()->comingSoon();

// Charts, trailers, and news
$topMovies = $client->chart()->top250();
$trailers  = $client->trailers()->getRecentTrailers();
$movieNews = $client->news()->newsList(NewsCategory::MOVIE);

// Company & keyword searches
$companies = $client->companySearch()->searchCompany('Warner Bros');
$company   = $client->company()->getCompanyInfo('0002663');
$keywords  = $client->keywordSearch()->searchKeyword('cyberpunk');

// Public IMDb user lists
$userList  = $client->user('ur0000001')->customList('ls0000001');
```

### Typed Enums & Readonly DTOs

In addition to traditional associative array methods, IMDbQuery provides:

* **PHP 8.1 string-backed enums** in `src/Enum/`:
  * `Imdb\Enum\TitleType`
  * `Imdb\Enum\NewsCategory`
  * `Imdb\Enum\SortBy`
  * `Imdb\Enum\SortOrder`
* **Immutable `readonly` DTOs** in `src/Dto/` (`CastMember`, `Episode`, `AirdateParts`, `CompanyProfile`, etc.) with `fromArray()` and `toArray()` helpers:

```php
/** @var list<\Imdb\Dto\CastMember> $castDtos */
$castDtos = $client->title('0133093')->castDto();
foreach ($castDtos as $member) {
    echo $member->name . ' as ' . implode(', ', $member->character) . "\n";
}

/** @var list<\Imdb\Dto\Episode> $episodes */
$episodes = $client->title('0944947')->episodeDto(1);

$companyProfile = $client->company()->companyInfoDto('0002663');
```

---

## Demo

Interactive examples for every facade are available in the `demo/` directory (see `demo/index.html`, `demo/movie.php`, `demo/person.php`, `demo/search.php`, `demo/config.php`).

---

## Development & Quality Checks

Run the full test and static-analysis suite via Composer / vendor binaries:

```bash
composer test                  # PHPUnit
composer phpstan               # PHPStan (strict rules)
composer psalm                 # Psalm
composer phpcs                 # PHP_CodeSniffer
composer phan                  # Phan
composer phpdd                 # PHP Deprecation Detector
```

A description of the architecture can be found in `docs/ARCHITECTURE.md`
