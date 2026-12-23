Antigravity: Analyse of GraphQL (web/index.php, in https://github.com/jcvignoli/graphql) which is utilised as a proxy by lumiere-movies wordpress plugin to send GraphQL queries.
Is there any use of GraphQL we could make in imdbquery?
Or the other way round, any use of imdbquery classes in GraphQL ?

I analysed /graphql/web/index.php, /graphql/web/q.php, /graphql/web/class/Env.php, and /graphql/web/composer.json in /graphql/web, along with how lumiere-movies configures it in class/Plugins/Manual/Imdbphp.php:77.

──────                                                                                                    
How /graphql/web Works                                                                                 
                                                                                            
  • Introspection cache: index.php intercepts __schema / __type queries, recursively crawls IMDb's GraphQL 
  types, and caches each type definition as JSON under ../graphql/web/cache/.                              
  • Live query proxy: Standard POST GraphQL operations (such as those sent by imdbquery / lumiere-movies)  
  are not cached by index.php; they are forwarded to https://api.graphql.imdb.com via Guzzle with x-imdb-*,
  accept-language, user-agent, content-type, and optional authorization (IMDB_AUTH_TOKEN from .env) headers,
  and the raw request body is appended to log.txt.  
                                                       
──────                                                                                                   
1. Can imdbquery make use of /graphql/web?                                                             
                                                                                                           
  • Already supported at runtime: Config::$apiUrl already allows pointing GraphQL::doRequest() to a local /graphql/web/index.php instance (the exact mechanism lumiere-movies uses via imdbapiurl).               
  • Not needed for production caching: ../graphql/web only caches schema introspection, whereas imdbquery  
  already caches actual query responses via PSR-16 (CacheInterface) in GraphQL::query().
  • Useful for imdbquery development & debugging:
      • Debugging / inspection: Pointing $config->apiUrl to ../graphql/web/index.php lets you inspect all  
      outgoing queries in ../graphql/web/log.txt and inject IMDB_AUTH_TOKEN without modifying imdbquery.   
      • Header compatibility: GraphQL::doRequest() sends x-imdb-client-name, x-imdb-user-country, and X-   
      Imdb-User-Language, all of which getForwardableHeaders() in
      /graphql/web/index.php:204-218 forwards cleanly.
      • Future consideration: If IMDb ever requires an Authorization token for certain queries, adding an  
      optional $authToken property to Imdb\Config and forwarding it in GraphQL::doRequest() would remove   
      any need to route through ../graphql/web just for auth.
  
──────
2. Can /graphql/web make use of imdbquery classes?
  
  • Not recommended for index.php: index.php is intentionally a minimal HTTP proxy + introspection crawler 
  built on Guzzle PSR-7 responses ($res->getHeaders(), $res->getBody()). Replacing Guzzle with Imdb\Request
  or pulling imdbquery into /graphql/web/composer.json would add coupling without benefit.
  • Useful for q.php / smoke testing: /graphql/web/q.php currently duplicates a
  hardcoded GraphQL query (GetTitleReleaseDates) and raw cURL setup to test LOCAL_HOST. If imdbquery is    
  installed in /graphql (e.g., as a require-dev dependency), q.php or integration scripts could reuse    
  imdbquery query constants (such as TitleQueries / CalendarQueries) and Imdb\GraphQL with $config->apiUrl 
  = $_ENV['LOCAL_HOST'] to test the proxy against real library queries.

──────
3. Checking ../graphql/web/cache Against IMDbQuery (and Vice Versa)

  Context from inspecting ../graphql:
  • ../graphql/web/cache/ currently holds 2,465 cached GraphQL `__type` introspection JSON files (not query
    response caches), which ../graphql/export-schema.php compiles into ../graphql/data/schema.graphql (SDL).
  • ../graphql/package.json already includes `graphql` (graphql-js), `scripts/refresh-cache.ts` (for
    refreshing individual or crawled types in web/cache/), and `scripts/inspect.ts` (for live response drift
    detection against ../graphql/queries/).
  • Meanwhile, imdbquery/src/ has 51 `QUERY_*` constants across 6 `*Queries.php` classes plus dynamic/inline
    queries in Search/News/Executor classes.

  What can be done:

  A. Targeted & Drift-Driven Updates to ../graphql/web/cache/
    1. Targeted type refresh from imdbquery queries:
       Instead of crawling all 2,465 types in web/cache/, parse imdbquery's GraphQL queries against
       data/schema.graphql using `graphql`'s `TypeInfo` to extract only the GraphQL types actually used by
       imdbquery (a small subset of the 2,465 types), and pass them to `refresh-cache.ts --type <TypeName>`
       (or `?type=<TypeName>&refresh=1` on web/index.php).
    2. Drift-triggered cache invalidation:
       When `inspect.ts` (or imdbquery tests) reports a `[Missing Key]`, `[New Key Added]`, `[Type Changed]`,
       or GraphQL validation error on a query, map the failing query/path back to its GraphQL type(s) and
       refresh only those stale files in `web/cache/` (then re-run `export-schema.php`).
    3. Sync imdbquery queries into ../graphql/queries/:
       ../graphql/queries/ currently contains ~23 manually copied `.graphql` files. Generating `.graphql` +
       `.json` variable files from imdbquery's `*Queries.php` classes lets `inspect.ts` monitor all real
       imdbquery queries for live API drift.

  B. Offline Validation of imdbquery Queries Against ../graphql/web/cache/ (schema.graphql)
    1. Static GraphQL query validation:
       Using `graphql` (`buildSchema` + `validate`) already installed in ../graphql/node_modules, validate all
       static `QUERY_*` constants (and rendered dynamic queries) in imdbquery/src/ against
       ../graphql/data/schema.graphql. After refreshing `web/cache/` and regenerating `schema.graphql`, this
       immediately flags removed fields, renamed arguments, invalid enum values, or wrong variable types
       without hitting IMDb for every query.
    2. Proactive deprecation warnings:
       Every cached file in `../graphql/web/cache/` records `isDeprecated` and `deprecationReason` on fields
       and enum values. A script can cross-check imdbquery's queries against `web/cache/*` to warn when
       imdbquery uses a deprecated IMDb field before IMDb removes it.

  Caveat on dynamic queries in imdbquery:
    Some queries in imdbquery use PHP string interpolation or `sprintf` (e.g. `episodesQuery()` in
    `TitleQueries.php`, `TitleSearchExecutor`, `TitleAdvancedSearchExecutor`, `NameSearchAdvanced`). Static
    extraction handles `QUERY_*` constants directly, while interpolated queries need either a small PHP
    helper that renders them with sample arguments or exclusion/templating before GraphQL parsing.

