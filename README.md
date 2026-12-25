IMDbQuery
=======

PHP library for retrieving film and TV information from IMDb.<br>
This library uses GraphQL API from imdb to get the data.<br>

Retrieve all information from IMDb including films, TV series, TV episodes, people and coming soon releases.<br>
Search for titles on IMDb.<br>
Download film posters, actor, recommendations, foto's and episode images.<br>
The results can be localized and cached.<br>
Localization only seems to effect title, photo, plotoutline and recommendations (titles only). Check wiki homepage to enable.<br>

This library originated from an IMDBPHP library created by [Andreas Itzchak Rehberg](https://izzy.rehbergs.info/ "Personal Websie"). A few years later, when Andreas got tired, so T. Boothman took over [IMDbPHP](https://github.com/tboothman/imdbphp/ "IMDbPHP GIT"). When Boothman got tired, [Duck700](https://github.com/duck7000/imdbGraphQLPHP "IMDbGraphQLPHP GIT") took over. Now, it was taken over here.

Quick Start
===========

* Clone this repo or download the latest [release zip]
* Find a film you want the data for e.g. A clockwork orange https://www.imdb.com/title/tt0066921/
* Include `bootstrap.php`.
* Get some data

For Title search:
```php
$imdb = new \Imdb\TitleSearch();
$results = $imdb->search("1408", "MOVIE,TV", "1955-01-01", "2000-01-01");
All info is in the wiki page
```

For Advanced title search:
```php
$imdb = new \Imdb\TitleSearchAdvanced();
$results = $imdb->advancedSearch($searchTerm, $genres, $types, $creditId, $startDate, $endDate, $countryId, $languageId);
All info is in the wiki page
```

For Titles:
```php
$title = new \Imdb\Title("335266");
$rating = $title->rating();
$plotOutline = $title->plotoutline();
```
For Name search:
```php
$imdb = new \Imdb\NameSearch();
$results = $imdb->search("Peter Fonda");
```

For Names:
```php
$name = new \Imdb\Name("0000154");
$name = $name->name();
$nickname = $name->nickname();
```

For Calendar:
```php
$calendar = new \Imdb\Calendar();
$releases = $calendar->comingSoon();
```

ImdbClient: One ring to rule them all

Instead of new Title(...) / new TitleSearch(...) directly, consumers create one ImdbClient and use its   
factory methods:

```php
use Imdb\Config;
use Imdb\ImdbClient;

$config = new Config();
$client = new ImdbClient($config); // also accepts optional $logger, $cache, $graphql, $image          

$search  = $client->titleSearch();
$results = $search->search('The Matrix');

$title = $client->title('0133093');
$actor = $client->name('0000206');
```

### Requirements
* PHP >= works 8.1
* PHP cURL extension
* PHP json extension
