# IMDbQuery Architecture Guide

This document explains the internal architecture of **IMDbQuery**, the role of each layer (facades, lazy components, GraphQL queries, hydrators, DTOs, enums, and shared infrastructure), and how to extend the library when adding new IMDb data.

---

## 1. High-Level Overview

IMDbQuery is organized as a **layered, modular facade architecture** backed by IMDb's GraphQL API:

```text
Caller
  │
  ▼
ImdbClient (optional shared factory)
  │
  ▼
Domain Facade (e.g. Title, Name, Company, Calendar, Chart, Trailers, User, *Search)
  │  └─ lazy-loads & memoizes
  ▼
Domain Component (e.g. Title\Components\TitleBoxOffice, Name\Components\NameCredits)
  │  ├─ 1. builds query/variables via *Queries (e.g. TitleQueries)
  │  ├─ 2. executes via GraphQL::query() or GraphQL::paginate()
  │  │       └─ L1 memory cache ─▶ L2 PSR-16 Cache ─▶ Request (cURL keep-alive)
  │  └─ 3. transforms raw \stdClass response via *Hydrator (e.g. TitleHydrator)
  │          └─ normalizes into typed arrays or immutable DTOs (src/Dto/*)
  ▼
Typed PHP Array / readonly DTO / Domain Object
```

### Core Design Principles

1. **Public facades stay stable**: Callers interact with root classes (`Imdb\Title`, `Imdb\Name`, `Imdb\ImdbClient`, etc.). Internal complexity is split into focused collaborators.
2. **GraphQL strings, execution, and data mapping are strictly separated**:
   - `*Queries` classes hold GraphQL documents and query builders.
   - `GraphQL` handles caching, HTTP transport, and cursor pagination.
   - `*Hydrator` classes convert raw `\stdClass` GraphQL payloads into clean PHP structures.
3. **Lazy domain components**: Large facades (`Title`, `Name`) split their methods across cohesive `Components\*` classes that are instantiated only when first needed and memoized on the facade.
4. **PSR compliance & testability**: Logging uses `Psr\Log\LoggerInterface`, caching uses `Psr\SimpleCache\CacheInterface`, and HTTP/media transport (`GraphQL`, `MediaDownloader`) accept injectable factories for deterministic unit testing.

---

## 2. Directory & Namespace Layout

PSR-4 maps `Imdb\` to `src/`.

| Path | Responsibility |
| --- | --- |
| `src/ImdbClient.php` | Recommended factory sharing one `Config`, `LoggerInterface`, `CacheInterface`, `GraphQL`, and `Image` across all facades. |
| `src/MdbBase.php` | Base class for facades: holds `readonly` collaborators (`$config`, `$logger`, `$cache`, `$graphql`) and validates IMDb IDs via `setid()`. |
| `src/GraphQL.php` | GraphQL client with L1 in-memory cache, L2 PSR-16 cache (`xxh128` keys), `Request` reuse, and `paginate()` cursor loop. |
| `src/Cache.php`, `src/Request.php`, `src/Config.php` | Default PSR-16 filesystem cache, cURL HTTP client, and library configuration. |
| `src/Image.php`, `src/MediaDownloader.php`, `src/Media/` | Image URL builders (`buildThumbnailUrl()`, `buildFullAndThumbUrls()`), local photo downloader, and shared media traits (`PosterMediaTrait`). |
| `src/Support/` | Cross-domain base classes and helpers (`AbstractGraphQlComponent`, `AbstractMainSearchExecutor`, `ValueHelper`). |
| `src/Dto/` | Immutable `readonly` Data Transfer Objects (e.g. `Episode`, `CastMember`, `CompanyProfile`, `AirdateParts`). |
| `src/Enum/` | PHP 8.1 string-backed enums (`TitleType`, `SortBy`, `SortOrder`, `NewsCategory`). |
| `src/<Domain>.php` | Public facade class (e.g. `Title`, `Name`, `Calendar`, `Chart`, `Company`, `Trailers`, `User`, `TitleSearch`, etc.). |
| `src/<Domain>/<Domain>Queries.php` | GraphQL query strings, fragments, and query builders for that domain. |
| `src/<Domain>/<Domain>Hydrator.php` | Pure normalization/hydration routines mapping `\stdClass` payloads to PHP arrays/DTOs. |
| `src/<Domain>/Components/*` | Cohesive domain slices executing queries and calling the hydrator. |

---

## 3. Infrastructure & Request Lifecycle

### `ImdbClient` and `MdbBase`
- **`ImdbClient`** (`src/ImdbClient.php`) instantiates a single `Config`, `LoggerInterface` (defaults to `NullLogger`), `CacheInterface` (defaults to `Imdb\Cache`), `GraphQL`, and `Image` instance and injects them into every facade (`$client->title('0133093')`, `$client->name('0000206')`, etc.).
- Sharing `GraphQL` across calls preserves the **L1 in-memory cache** and the **cURL HTTP/2 keep-alive connection**.
- **`MdbBase`** (`src/MdbBase.php`) is extended by entity and search facades. Its `setid()` method normalizes 1–8 digit IDs (zero-padded to at least 7 digits) or `tt`/`nm`-prefixed IDs, throwing `\InvalidArgumentException` on invalid input.

### `GraphQL::query()` and `GraphQL::paginate()`
- **`GraphQL::query(string $query, ?string $qn = null, array $variables = []): stdClass`** (`src/GraphQL.php`):
  1. Computes an `xxh128` cache key from `$query`, `$qn`, and `$variables`.
  2. Checks L1 `$this->memoryCache[$key]`.
  3. Checks L2 PSR-16 `$this->cache->get($key)` and `json_decode()`s it.
  4. Falls back to `Request` POST against the IMDb GraphQL endpoint. Failed responses return `new stdClass()` (or throw `Imdb\Exception` when `Config::$throwHttpExceptions` is `true`) and are **not** cached.
- **`GraphQL::paginate(callable $requestBuilder, callable $connectionExtractor, ?string $queryName = null): array`**:
  Handles cursor-based Relay pagination (`edges` + `pageInfo.hasNextPage` + `pageInfo.endCursor`), looping until all pages are collected.

---

## 4. The Domain Module Pattern

Every major domain (`Title`, `Name`, `Calendar`, `Chart`, `Company`, `Keyword`, `Trailers`, `User`) follows the same four-part structure:

### A. Facade (`Title`, `Name`, etc.)
- Defines shared `@phpstan-type` aliases at the class docblock level so return shapes are documented once and imported everywhere via `@phpstan-import-type`.
- Holds nullable component fields (e.g. `private ?TitleBoxOffice $boxOfficeComponent = null;`) and lazy-instantiates them via `createComponent()` (`Title`, `Name`) and `??=`.
- Exposes clean proxy methods (e.g. `Title::budget()`, `Title::episodeDto()`) that delegate directly to the appropriate component.

### B. Components (`src/<Domain>/Components/*`)
- **`AbstractGraphQlComponent`** (`src/Support/AbstractGraphQlComponent.php`): Base class for `AbstractTitleComponent` and `AbstractNameComponent`. Provides `readonly` `$imdbID`, `$graphql`, `$config`, `$logger`, `$imageFunctions`, and `paginateEntityField()`.
- **`AbstractTitleComponent` / `AbstractNameComponent`**: Provide `graphQlGetAll(...)` for standard Relay connections directly under `title` or `name`.
- **`AbstractMainSearchExecutor`** (`src/Support/AbstractMainSearchExecutor.php`): Shared base class for `mainSearch`-backed search executors (`CompanySearchExecutor`, `KeywordSearchExecutor`), handling blank-input short-circuiting and `mainSearch->edges` extraction.
- Components never hold a back-reference to the parent facade. When a component needs data from another domain slice (e.g. `TitleEpisodes` needing `movietype()`, or `TitleTechnical` needing `mainType()`), the facade passes a narrow `Closure` provider into that component's constructor.

### C. `*Queries` (`TitleQueries`, `NameQueries`, etc.)
- Store GraphQL operations (`public const QUERY_*`), reusable fragments (`public const FRAGMENT_*`), and static query-builder methods.
- Keeping queries as constants or deterministic builders ensures cache keys remain predictable and easy to inspect.
  - **Note on `TitleQueries::buildGraphQlAllQuery()`**: Existing unit tests (`tests/TitleQueriesTest.php`) assert the exact `md5()` of generated queries to protect cache-key stability. Avoid altering formatting in `buildGraphQlAllQuery()` unnecessarily.

### D. The Role of Hydration (`*Hydrator`)
IMDb's GraphQL responses are deeply nested `\stdClass` trees with nullable nodes, inconsistent optional fields, `tt`/`nm`/`co` ID prefixes, and split date objects (`{day, month, year}`).

**Hydrators** (`TitleHydrator`, `NameHydrator`, `CompanyHydrator`, `CalendarHydrator`, `ChartHydrator`, `KeywordHydrator`, `TrailersHydrator`, `UserHydrator`) isolate the rest of the library from raw GraphQL shapes:
- **Null-safety & shape normalization**: Guard missing or null properties (`isset()`, `is_object()`, `is_string()`, `is_array()`) and return consistent defaults (`null`, `[]`, `''`).
- **ID cleaning**: Strip prefixes (`tt`, `nm`, `co`, `ni`) using `ValueHelper::stripPrefix()` / `ValueHelper::stripPrefixOrNull()`.
- **Image URL generation**: Convert `primaryImage` objects into full and thumbnail URLs using `Image::buildFullAndThumbUrls()` and `Config` thumbnail dimensions.
- **Date formatting**: Turn `{day, month, year}` objects into ISO strings, human-readable dates (`TitleHydrator::buildHumanDateString()`), or `AirdateParts` DTOs.
- **Pure & stateless**: Hydrator methods are `public static` with no network or cache side effects, making them trivial to unit-test with fixture `\stdClass` objects.

### E. DTOs (`src/Dto/*`) and Enums (`src/Enum/*`)
- **DTOs** (`CastMember`, `Episode`, `AirdateParts`, `CompanyProfile`, `CompanyAffiliation`, `CompanyEmployment`, `CompanyJob`, `CompanyKnownFor`, `CompanyMeterRanking`, `CompanyStaffMember`):
  - `final class` with `public readonly` properties for type-safe IDE autocompletion and static analysis.
  - Provide `fromArray(array $data): self` and `toArray(): array` so DTO-returning methods (like `Title::castDto()` / `Title::episodeDto()`) and legacy array-returning methods (`Title::cast()` / `Title::episode()`) stay aligned without duplicating hydration logic.
- **Enums** (`TitleType`, `SortBy`, `SortOrder`, `NewsCategory`):
  - PHP 8.1 string-backed `enum`s with `fromInput()` (and `normalizeList()` on `TitleType`) to accept either enum cases or raw strings for backward compatibility while validating invalid values early with `\InvalidArgumentException`.

---

## 5. How to Add a New Type of Information

### Scenario A: Adding a New Method to an Existing Domain (e.g. `Title` or `Name`)

Suppose you want to expose a new IMDb field (e.g. a new field on `title`) as `$title->myNewFeature()`.

1. **Add the GraphQL query or fragment in `src/Title/TitleQueries.php`**
   - For a single-object query, add a `QUERY_MY_NEW_FEATURE` constant accepting `$id: ID!`.
   - For a paginated Relay connection (`edges { node { ... } } pageInfo { hasNextPage endCursor }`), add a `FRAGMENT_MY_NEW_FEATURE` constant containing the `node { ... }` body.

2. **Define the return shape (`@phpstan-type` and/or DTO)**
   - Add a `@phpstan-type MyNewFeatureDef ...` alias to the class docblock of `src/Title.php`, and import it with `@phpstan-import-type MyNewFeatureDef from Title` in `TitleHydrator` and the target component.
   - If you also want a typed object API (recommended for structured records), create a `final class` with `public readonly` properties in `src/Dto/MyNewFeature.php` implementing `fromArray()` and `toArray()`, and expose both `myNewFeature()` (array) and `myNewFeatureDto()` (DTO).
   - If the field accepts constrained IMDb GraphQL enum inputs, add or reuse a string-backed enum in `src/Enum/`.

3. **Add the hydration routine in `src/Title/TitleHydrator.php`**
   - Add a `public static function hydrateMyNewFeature(stdClass $node): array` (or `hydrateMyNewFeatureEdge(stdClass $edge)`).
   - Use strict comparisons (`!== null`, `!== ''`, `isset()`, `instanceof \stdClass`) — never `empty()` or `?:`.
   - Reuse `ValueHelper::stripPrefix()` for IDs and `Image::buildFullAndThumbUrls()` for images.

4. **Implement the method in the appropriate component (`src/Title/Components/*`)**
   - Pick the cohesive component (`TitleCommunity`, `TitleBoxOffice`, `TitleCredits`, `TitleEpisodes`, `TitleMedia`, `TitleTechnical`, `TitleTrivia`), or create a new `final class` extending `AbstractTitleComponent` if introducing a distinct sub-domain.
   - For a non-paginated query:
     ```php
     $data = $this->graphql->query(
         TitleQueries::QUERY_MY_NEW_FEATURE,
         'MyNewFeature',
         ['id' => "tt{$this->imdbID}"]
     );
     if (!isset($data->title) || !$data->title instanceof \stdClass) {
         return [];
     }
     return TitleHydrator::hydrateMyNewFeature($data->title);
     ```
   - For a paginated connection directly under `title`:
     ```php
     $edges = $this->graphQlGetAll('MyNewFeature', 'myNewField', TitleQueries::FRAGMENT_MY_NEW_FEATURE);
     $results = [];
     foreach ($edges as $edge) {
         $results[] = TitleHydrator::hydrateMyNewFeatureEdge($edge);
     }
     return $results;
     ```
   - Note: Do **not** add ad-hoc single-method caching properties on components; `GraphQL::query()` already caches by query + variables in L1 memory and PSR-16.

5. **Expose the proxy method on `src/Title.php`**
   - Add `public function myNewFeature(): array` delegating to `$this->myComponent()->myNewFeature()`, with full PHPDoc (`@phpstan-return MyNewFeatureDef`, `@see`).
   - If you created a new component class, add its nullable property (`private ?TitleMyComponent $myComponent = null;`) and memoized getter (`$this->myComponent ??= $this->createComponent(TitleMyComponent::class);`) on `Title`.

6. **Write PHPUnit tests in `tests/`**
   - Test both the happy path and missing/empty GraphQL payloads by mocking `GraphQL` (or adding fixture cache entries) and verifying DTO/array hydration in `tests/`.

7. **Update `docs/CHANGELOG.md` and run QA**
   - Document the addition in `docs/CHANGELOG.md` (and remove any completed item from `docs/TODO.md`).

### Scenario B: Adding a Brand-New Domain Module

If you are adding an entirely new IMDb root entity or endpoint (outside `Title`, `Name`, etc.):

1. Create `src/<Domain>/<Domain>Queries.php`, `src/<Domain>/<Domain>Hydrator.php`, and `src/<Domain>/Components/*`.
2. Create the public facade `src/<Domain>.php` extending `MdbBase` (or accepting `Config`, `LoggerInterface`, `CacheInterface`, `GraphQL` in `__construct`).
3. Add a factory method on `ImdbClient` (`src/ImdbClient.php`) so callers get shared L1/L2 caching and keep-alive automatically.
4. Add unit tests in `tests/<Domain>Test.php` and update `docs/CHANGELOG.md`.

---

## 6. Coding Standards & QA Verification

All code in `src/` and `tests/` must follow `AGENTS.md` and pass the full QA suite:

- **PHP 8.1+**: `declare(strict_types=1);` in every PHP file, PSR-4 autoloading, `readonly` properties, union types, string-backed enums.
- **Strictness & readability**:
  - Never use `empty()` — use strict comparisons (`=== []`, `=== ''`, `=== null`, `isset()`, `instanceof`).
  - Never use short ternary `?:` — use `??` or full ternary `? :`.
  - Always use `[]` instead of `array()`.
  - Full PHPDoc on every class, method, and function (`@param`, `@return`, `@phpstan-*`, `@see`).

Run all five checks after any change:

```bash
vendor/bin/phpunit --no-progress
vendor/bin/phpstan analyse --no-progress
vendor/bin/psalm --no-progress
vendor/bin/phpcs
vendor/bin/phan
```
