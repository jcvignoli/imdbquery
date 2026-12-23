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

