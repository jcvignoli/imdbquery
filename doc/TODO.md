## Proceed with only one instrution at a time, each instruction starting with "-"

- check if $orignalTitle in method fromSearchResult in Title class is useful; if not, remove it
- remove ignoreErrors: - '#Construct empty\(\) is not allowed#' in phpstan.neon and address the issues
- fix all psalm errors
- refactor Name, NameSearch, NameSearchAdvanced the same way Title was refactored
- Analyse ../graphql/web which is utilised as a proxy by lumiere-movies wordpress plugin in ../working-env/src to make the GraphQL queries. Is there any use of ../graphql/web we could make in imdbquery? Or the other way round, any use of imdbquery classes in ../graphql/web ?
