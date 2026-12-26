<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name;

use Imdb\Enum\SortBy;
use Imdb\Enum\SortOrder;

/**
 * Central repository of GraphQL query strings and query builders for Name, NameSearch, and NameSearchAdvanced.
 *
 * @see \Imdb\Name
 * @see \Imdb\NameSearch
 * @see \Imdb\NameSearchAdvanced
 */
final class NameQueries
{
    public const QUERY_NAME = <<<'EOF'
query Name($id: ID!) {
  name(id: $id) {
    nameText {
      text
    }
  }
}
EOF;

    public const QUERY_BIRTH_NAME = <<<'EOF'
query BirthName($id: ID!) {
  name(id: $id) {
    birthName {
      text
    }
  }
}
EOF;

    public const QUERY_NICK_NAME = <<<'EOF'
query NickName($id: ID!) {
  name(id: $id) {
    nickNames {
      text
    }
  }
}
EOF;

    public const QUERY_AKA_NAME = <<<'EOF'
query AkaName($id: ID!) {
  name(id: $id) {
    akas(first: 9999) {
      edges {
        node {
          text
        }
      }
    }
  }
}
EOF;

    public const QUERY_BIRTH_DATE = <<<'EOF'
query BirthDate($id: ID!) {
  name(id: $id) {
    birthDate {
      dateComponents {
        day
        month
        year
      }
    }
    birthLocation {
      text
    }
  }
}
EOF;

    public const QUERY_DEATH_DATE = <<<'EOF'
query DeathDate($id: ID!) {
  name(id: $id) {
    deathDate {
      dateComponents {
        day
        month
        year
      }
    }
    deathLocation {
      text
    }
    deathCause {
      text
    }
    deathStatus
  }
}
EOF;

    public const QUERY_AGE = <<<'EOF'
query Age($id: ID!) {
  name(id: $id) {
    age {
      value
    }
  }
}
EOF;

    public const QUERY_PROFESSIONS = <<<'EOF'
query Professions($id: ID!) {
  name(id: $id) {
    primaryProfessions {
      category {
        text
      }
    }
  }
}
EOF;

    public const QUERY_RANK = <<<'EOF'
query Rank($id: ID!) {
  name(id: $id) {
    meterRanking {
      currentRank
      rankChange {
        changeDirection
        difference
      }
    }
  }
}
EOF;

    public const QUERY_BODY_HEIGHT = <<<'EOF'
query BodyHeight($id: ID!) {
  name(id: $id) {
    height {
      measurement {
        value
      }
    }
  }
}
EOF;

    public const QUERY_SPOUSES = <<<'EOF'
query Spouses($id: ID!) {
  name(id: $id) {
    spouses {
      spouse {
        name {
          id
        }
        asMarkdown {
          plainText
        }
      }
      timeRange {
        displayableProperty {
          value {
            plainText
          }
        }
      }
      attributes {
        text
      }
      current
    }
  }
}
EOF;

    public const QUERY_MINI_BIO = <<<'EOF'
query MiniBio($id: ID!) {
  name(id: $id) {
    bios(first: 9999) {
      edges {
        node {
          text {
            plainText
          }
          author {
            plainText
          }
        }
      }
    }
  }
}
EOF;

    public const QUERY_KNOWN_FOR = <<<'EOF'
query KnownFor($id: ID!) {
  name(id: $id) {
    knownFor(first: 9999) {
      edges {
        node{
          credit {
            title {
              id
              titleText {
                text
              }
              releaseYear {
                year
                endYear
              }
              primaryImage {
                url
                width
                height
              }
            }
            ... on Cast {
              characters {
                name
              }
            }
          }
        }
      }
    }
  }
}
EOF;

    public const QUERY_VIDEO = <<<'EOF'
query Video($id: ID!) {
  name(id: $id) {
    primaryVideos(first:9999) {
      edges {
        node {
          id
          name {
            value
          }
          runtime {
            value
          }
          contentType {
            displayName {
              value
            }
          }
          description {
            value
          }
          thumbnail {
            url
            width
            height
          }
          primaryTitle {
            titleText {
              text
            }
            releaseYear {
              year
            }
          }
        }
      }
    }
  }
}
EOF;

    public const QUERY_NEWS = <<<'EOF'
query News($id: ID!) {
  name(id: $id) {
    news(first: 100) {
      edges {
        node {
          id
          articleTitle {
            plainText
          }
          byline
          date
          externalUrl
          image {
            url
            width
            height
          }
          source {
            description
            homepage {
              label
              url
            }
          }
          text {
            plainText
            plaidHtml
          }
        }
      }
    }
  }
}
EOF;

    public const QUERY_POSTER = <<<'EOF'
query Poster($id: ID!) {
  name(id: $id) {
    primaryImage {
      url
      width
      height
    }
  }
}
EOF;

    public const QUERY_REDIRECT = <<<'EOF'
query Redirect($id: ID!) {
  name(id: $id) {
    meta {
      canonicalId
    }
  }
}
EOF;

    public const FRAGMENT_SALARY = <<<'EOF'
title {
  titleText {
    text
  }
  id
  releaseYear {
    year
  }
}
amount {
  amount
  currency
}
attributes {
  text
}
EOF;

    public const FRAGMENT_PUB_PRINT = <<<'EOF'
... on NamePrintBiography {
  title {
    text
  }
  authors {
    plainText
  }
  isbn
  publisher
}
EOF;

    public const FRAGMENT_PUB_FILM = <<<'EOF'
... on NameFilmBiography {
  title {
    titleText {
      text
    }
    id
    releaseYear {
      year
    }
    series {
      displayableEpisodeNumber {
        displayableSeason {
          text
        }
        episodeNumber {
          text
        }
      }
      series {
        titleText {
          text
        }
      }
    }
  }
}
EOF;

    public const FRAGMENT_PUB_PORTRAYAL = <<<'EOF'
... on NamePortrayal {
  title {
    titleText {
      text
    }
    id
    releaseYear {
      year
    }
  }
}
EOF;

    public const FRAGMENT_OTHER_WORKS = <<<'EOF'
category {
  text
}
fromDate
toDate
text {
  plainText
}
EOF;

    public const FRAGMENT_EXTERNAL_SITES = <<<'EOF'
label
url
externalLinkCategory {
  id
}
externalLinkLanguages {
  text
}
EOF;

    public const FRAGMENT_AWARD = <<<'EOF'
award {
  event {
    text
  }
  text
  category {
    text
  }
  eventEdition {
    year
  }
  notes {
    plainText
  }
}
isWinner
awardedEntities {
  ... on AwardedNames {
    secondaryAwardTitles {
      title {
        id
        titleText {
          text
        }
        primaryImage {
          url
          width
          height
        }
      }
      note {
        plainText
      }
    }
  }
}
EOF;

    public const FRAGMENT_CREDITS = <<<'EOF'
category {
  id
}
title {
  id
  titleText {
    text
  }
  titleType {
    text
  }
  releaseYear {
    year
    endYear
  }
  primaryImage {
    url
    width
    height
  }
}
... on Cast {
  characters {
    name
  }
}
... on Crew {
  jobs {
    text
  }
}
EOF;

    public const FRAGMENT_DATA = <<<'EOF'
text {
  plainText
}
EOF;

    public const FRAGMENT_RELATIONS = <<<'EOF'
relationName {
  name {
    id
    nameText {
      text
    }
  }
  nameText
}
relationshipType {
  text
}
EOF;

    /**
     * Build the GraphQL query for mainphoto().
     *
     * @param int $amount Maximum number of images to request
     * @return string GraphQL query
     */
    public static function getMainPhotoQuery(int $amount): string
    {
        return <<<EOF
query MainPhoto(\$id: ID!) {
  name(id: \$id) {
    images(first: $amount) {
      edges {
        node {
          url
          width
          height
        }
      }
    }
  }
}
EOF;
    }

    /**
     * Build the GraphQL node fragment for publicity listing types.
     *
     * @param string $listingType Publicity listing GraphQL type name
     * @return string GraphQL fragment
     */
    public static function getPubOtherListingFragment(string $listingType): string
    {
        return <<<EOF
... on $listingType {
  authors {
    plainText
  }
  publication
  reference
  date
  region {
    id
  }
  title {
    text
  }
}
EOF;
    }

    /**
     * Build a paginated GraphQL query for graphQlGetAll().
     *
     * @param string $queryName GraphQL operation name
     * @param string $fieldName Field name on Name object
     * @param string $nodeQuery Inner node GraphQL fragment
     * @param string $filter Optional filter argument
     * @return string Compact GraphQL query
     */
    public static function buildGraphQlAllQuery(
        string $queryName,
        string $fieldName,
        string $nodeQuery,
        string $filter = ''
    ): string {
        $query = <<<EOF
query $queryName(\$id: ID!, \$after: ID) {
  name(id: \$id) {
    $fieldName(first: 9999, after: \$after$filter) {
      edges {
        node {
          $nodeQuery
        }
      }
      pageInfo {
        endCursor
        hasNextPage
      }
    }
  }
}
EOF;

        return implode("\n", array_map('trim', explode("\n", $query)));
    }

    /**
     * Build the GraphQL query for NameSearch::search().
     *
     * @param int $amount Maximum number of results
     * @param string $searchTerms Search query string
     * @return string GraphQL query
     */
    public static function buildNameSearchQuery(int $amount, string $searchTerms): string
    {
        return <<<EOF
query Search {
  mainSearch(
    first: $amount
    options:{
      searchTerm: "$searchTerms"
      type: NAME
      includeAdult: true
      }
    ) {
    edges {
      node {
        entity {
          ... on Name {
            id
            nameText {
              text
            }
            knownFor(first: 1) {
              edges {
                node{
                  credit {
                    title {
                      titleText {
                        text
                      }
                      releaseYear {
                        year
                      }
                    }
                  }
                }
              }
            }
            primaryProfessions(limit: 1) {
              category {
                text
              }
            }
          }
        }
      }
    }
  }
}
EOF;
    }

    /**
     * Build the GraphQL query for NameSearchAdvanced::advancedNameSearch().
     *
     * @param int $amount Maximum number of results
     * @param SortBy|string $sortBy Sort field
     * @param SortOrder|string $sortOrder Sort direction
     * @param string $constraints Serialized GraphQL constraints object
     * @return string GraphQL query
     * @throws \InvalidArgumentException When $sortBy or $sortOrder is invalid
     */
    public static function buildAdvancedNameSearchQuery(
        int $amount,
        SortBy|string $sortBy,
        SortOrder|string $sortOrder,
        string $constraints
    ): string {
        $resolvedSortBy = SortBy::fromInput($sortBy)->value;
        $resolvedSortOrder = SortOrder::fromInput($sortOrder)->value;
        return <<<EOF
query AdvancedNameSearch {
  advancedNameSearch(
    first: $amount, sort: {sortBy: $resolvedSortBy sortOrder: $resolvedSortOrder}
    constraints: $constraints
  ) {
    total
    edges {
      node{
        name {
          id
          nameText {
            text
          }
          primaryProfessions {
            category {
              text
            }
          }
          bio {
            text {
              plainText
            }
          }
          knownFor(first: 1) {
            edges {
              node {
                credit {
                  title {
                    id
                    titleText {
                      text
                    }
                    releaseYear {
                      year
                      endYear
                    }
                  }
                }
              }
            }
          }
          primaryImage {
            url
            width
            height
          }
        }
      }
    }
  }
}
EOF;
    }
}
