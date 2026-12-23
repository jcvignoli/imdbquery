## Proceed with only one instrution at a time, each instruction starting with "-"

- refactor Company and CompanySearch the same way Title and Calendar were refactored
- In Name and Title classes in Components, the return of many methods is based on returning class properties (like $deathday property in NameBio). Assess if it's really needed, if not, just return the data.
- phpdoc instructions are repeated many times, try to simplify using @phpstan-* instructions. Example: method died() in Name class and NameBio return same array. Same for $deathday property in NameBio.
- analyse IMDBGraphQL in https://github.com/duck7000/imdbGraphQLPHP. The current IMDbQuery has diverged from that version a few months ago. Explain what are the main improvements brought to imdbGraphQLPHP that could be of interest to the IMDbQuery
