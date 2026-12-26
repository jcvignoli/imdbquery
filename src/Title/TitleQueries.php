<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title;

use Imdb\Enum\SortBy;
use Imdb\Enum\SortOrder;

/**
 * GraphQL queries and fragments used by \Imdb\Title and its traits
 *
 * @see \Imdb\Title
 */
final class TitleQueries
{
    /**
     * Runtimes query
     */
    public const QUERY_RUNTIMES = <<<'EOF'
query Runtimes($id: ID!) {
  title(id: $id) {
    runtimes(first: 9999) {
      edges {
        node {
          attributes {
            text
          }
          country {
            text
          }
          seconds
        }
      }
    }
  }
}
EOF;

    /**
     * Rating query
     */
    public const QUERY_RATING = <<<'EOF'
query Rating($id: ID!) {
  title(id: $id) {
    ratingsSummary {
      aggregateRating
    }
  }
}
EOF;

    /**
     * Rating votes query
     */
    public const QUERY_RATING_VOTES = <<<'EOF'
query RatingVotes($id: ID!) {
  title(id: $id) {
    ratingsSummary {
      voteCount
    }
  }
}
EOF;

    /**
     * Metacritic query
     */
    public const QUERY_METACRITIC = <<<'EOF'
query Metacritic($id: ID!) {
  title(id: $id) {
    metacritic {
      url
      metascore {
        score
        reviewCount
      }
      reviews(first:9999) {
        edges {
          node {
            reviewer
            score
            site
            url
            quote {
              value
            }
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Rank query
     */
    public const QUERY_RANK = <<<'EOF'
query Rank($id: ID!) {
  title(id: $id) {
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

    /**
     * FAQ query fragment
     */
    public const FRAGMENT_FAQ = <<<'EOF'
question {
  plainText
}
answer {
  plainText
}
isSpoiler
EOF;

    /**
     * Recommendations query
     */
    public const QUERY_RECOMMENDATIONS = <<<'EOF'
query Recommendations($id: ID!) {
  title(id: $id) {
    moreLikeThisTitles(first: 12) {
      edges {
        node {
          id
          titleText {
            text
          }
          ratingsSummary {
            aggregateRating
          }
          primaryImage {
            url
            width
            height
          }
          releaseYear {
            year
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Languages query
     */
    public const QUERY_LANGUAGES = <<<'EOF'
query Languages($id: ID!) {
  title(id: $id) {
    spokenLanguages {
      spokenLanguages {
        text
      }
    }
  }
}
EOF;

    /**
     * Genres query
     */
    public const QUERY_GENRES = <<<'EOF'
query Genres($id: ID!) {
  title(id: $id) {
    titleGenres {
      genres {
        genre {
          text
        }
        subGenres {
          keyword {
            text {
              text
            }
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Plot outline query
     */
    public const QUERY_PLOT_OUTLINE = <<<'EOF'
query PlotOutline($id: ID!) {
  title(id: $id) {
    plot {
      plotText {
        plainText
      }
    }
  }
}
EOF;

    /**
     * Countries query
     */
    public const QUERY_COUNTRIES = <<<'EOF'
query Countries($id: ID!) {
  title(id: $id) {
    countriesOfOrigin {
      countries {
        text
      }
    }
  }
}
EOF;

    /**
     * Release dates query fragment
     */
    public const FRAGMENT_RELEASE_DATES = <<<'EOF'
country {
  text
}
day
month
year
attributes {
  text
}
EOF;

    /**
     * Also known as (AKAs) query fragment
     */
    public const FRAGMENT_ALSO_KNOW = <<<'EOF'
country {
  id
  text
}
text
attributes {
  text
}
language {
  id
  text
}
EOF;

    /**
     * MPAA certificates query fragment
     */
    public const FRAGMENT_MPAA = <<<'EOF'
country {
  text
}
rating
attributes {
  text
}
EOF;

    /**
     * Top rated query
     */
    public const QUERY_TOP_RATED = <<<'EOF'
query TopRated($id: ID!) {
  title(id: $id) {
    ratingsSummary {
      topRanking {
        rank
      }
    }
  }
}
EOF;

    /**
     * Taglines query
     */
    public const QUERY_TAGLINES = <<<'EOF'
query Taglines($id: ID!) {
  title(id: $id) {
    taglines(first: 9999) {
      edges {
        node {
          text
        }
      }
    }
  }
}
EOF;

    /**
     * Principal credits query
     */
    public const QUERY_PRINCIPAL_CREDITS = <<<'EOF'
query PrincipalCredits($id: ID!) {
  title(id: $id) {
    principalCredits {
      credits(limit: 3) {
        name {
          nameText {
            text
          }
          id
        }
        category {
          text
        }
      }
    }
  }
}
EOF;

    /**
     * Cast query fragment
     */
    public const FRAGMENT_CAST = <<<'EOF'
name {
  nameText {
    text
  }
  id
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
  attributes {
    text
  }
}
EOF;

    /**
     * Crazy credits query fragment
     */
    public const FRAGMENT_CRAZY_CREDIT = <<<'EOF'
text {
  plainText
}
EOF;

    /**
     * Is ongoing query
     */
    public const QUERY_IS_ONGOING = <<<'EOF'
query IsOngoing($id: ID!) {
  title(id: $id) {
    episodes {
      isOngoing
    }
  }
}
EOF;

    /**
     * Goofs query fragment
     */
    public const FRAGMENT_GOOFS = <<<'EOF'
category {
  id
}
displayableArticle {
  body {
    plainText
  }
}
isSpoiler
EOF;

    /**
     * Quotes query fragment
     */
    public const FRAGMENT_QUOTES = <<<'EOF'
displayableArticle {
  body {
    plaidHtml
  }
}
EOF;

    /**
     * Trivia query fragment
     */
    public const FRAGMENT_TRIVIA = <<<'EOF'
category {
  id
}
displayableArticle {
  body {
    plainText
  }
}
isSpoiler
trademark {
  plainText
}
relatedNames {
  nameText {
    text
  }
  id
}
EOF;

    /**
     * Soundtrack query fragment
     */
    public const FRAGMENT_SOUNDTRACK = <<<'EOF'
text
comments {
  plaidHtml
}
EOF;

    /**
     * Filming locations query fragment
     */
    public const FRAGMENT_LOCATIONS = <<<'EOF'
displayableProperty {
  qualifiersInMarkdownList {
    plainText
  }
  value {
    plainText
  }
}
EOF;

    /**
     * Connections query fragment
     */
    public const FRAGMENT_CONNECTIONS = <<<'EOF'
associatedTitle {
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
  series {
    series {
      titleText {
        text
      }
    }
  }
}
category {
  id
}
description {
  plainText
}
EOF;

    /**
     * External sites query fragment
     */
    public const FRAGMENT_EXT_SITES = <<<'EOF'
label
url
externalLinkCategory {
  id
}
externalLinkLanguages {
  text
}
EOF;

    /**
     * Production budget query
     */
    public const QUERY_PRODUCTION_BUDGET = <<<'EOF'
query ProductionBudget($id: ID!) {
  title(id: $id) {
    productionBudget {
      budget {
        amount
        currency
      }
    }
  }
}
EOF;

    /**
     * Ranked lifetime grosses query
     */
    public const QUERY_RANKED_LIFETIME_GROSSES = <<<'EOF'
query RankedLifetimeGrosses($id: ID!) {
  title(id: $id) {
    rankedLifetimeGrosses(first: 9999) {
      edges {
        node {
          boxOfficeAreaType {
            text
          }
          total {
            amount
            currency
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Keywords query fragment
     */
    public const FRAGMENT_KEYWORDS = <<<'EOF'
itemCategory {
  itemCategoryId
}
keyword {
  id
  text {
    text
  }
}
EOF;

    /**
     * Alternate versions query fragment
     */
    public const FRAGMENT_ALTERNATE_VERSIONS = <<<'EOF'
text {
  plainText
}
EOF;

    /**
     * Trailers query
     */
    public const QUERY_TRAILERS = <<<'EOF'
query Video($id: ID!) {
  title(id: $id) {
    primaryVideos(first: 9999) {
      edges {
        node {
          id
          name {
            value
          }
          thumbnail {
            url
            width
            height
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

    /**
     * Video strip query
     */
    public const QUERY_VIDEOS = <<<'EOF'
query Video($id: ID!) {
  title(id: $id) {
    videoStrip(first:9999) {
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

    /**
     * Main award query
     */
    public const QUERY_MAIN_AWARD = <<<'EOF'
query MainAward($id: ID!) {
  title(id: $id) {
    prestigiousAwardSummary {
      award {
        text
      }
      nominations
      wins
    }
  }
}
EOF;

    /**
     * Award nominations query fragment
     */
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
  ... on AwardedTitles {
    secondaryAwardNames {
      name {
        id
        nameText {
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

    /**
     * Featured reviews query
     */
    public const QUERY_REVIEWS = <<<'EOF'
query Reviews($id: ID!) {
  title(id: $id) {
    featuredReviews(first: 5) {
      edges {
        node {
          summary {
            originalText
          }
          author {
            nickName
          }
          authorRating
          text {
            originalText {
              plainText
            }
          }
          submissionDate
        }
      }
    }
  }
}
EOF;

    /**
     * Adult title query
     */
    public const QUERY_ADULT = <<<'EOF'
query Adult($id: ID!) {
  title(id: $id) {
    isAdult
  }
}
EOF;

    /**
     * Watch options query
     */
    public const QUERY_WATCH_OPTION = <<<'EOF'
query WatchOption($id: ID!) {
  title(id: $id) {
    watchOptionsByCategory(limit: 250) {
      categorizedWatchOptionsList {
        categoryName {
          value
        }
        watchOptions(limit: 250) {
          provider {
            id
            name {
              value
            }
            logos {
              icon {
                url
                width
                height
              }
            }
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Production status query
     */
    public const QUERY_PRODUCTION_STATUS = <<<'EOF'
query ProductionStatus($id: ID!) {
  title(id: $id) {
    productionStatus {
      currentProductionStage {
        text
      }
    }
  }
}
EOF;

    /**
     * News query
     */
    public const QUERY_NEWS = <<<'EOF'
query News($id: ID!) {
  title(id: $id) {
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

    /**
     * Title and year query
     */
    public const QUERY_TITLE_YEAR = <<<'EOF'
query TitleYear($id: ID!) {
  title(id: $id) {
    titleText {
      text
    }
    originalTitleText {
      text
    }
    titleType {
      text
    }
    releaseYear {
      year
      endYear
    }
  }
}
EOF;

    /**
     * Poster query
     */
    public const QUERY_POSTER = <<<'EOF'
query Poster($id: ID!) {
  title(id: $id) {
    primaryImage {
      url
      width
      height
    }
  }
}
EOF;

    /**
     * Company credits query fragment
     */
    public const FRAGMENT_COMPANY_CREDITS = <<<'EOF'
company {
  id
}
displayableProperty {
  value {
    plainText
  }
}
countries(limit: 1) {
  text
}
attributes {
  text
}
yearsInvolved {
  year
}
EOF;

    /**
     * Credit crew query fragment
     */
    public const FRAGMENT_CREDIT_CREW = <<<'EOF'
name {
  nameText {
    text
  }
  id
  primaryImage {
    url
    width
    height
  }
}
... on Crew {
  jobs {
    text
  }
  attributes {
    text
  }
  episodeCredits(first: 9999) {
    total
    yearRange {
      year
      endYear
    }
  }
}
EOF;

    /**
     * Seasons query
     */
    public const QUERY_SEASONS = <<<'EOF'
query Seasons($id: ID!) {
  title(id: $id) {
    episodes {
      displayableSeasons(first: 9999) {
        edges {
          node {
            text
          }
        }
      }
      displayableYears(first: 9999) {
        edges {
          node {
            text
          }
        }
      }
    }
  }
}
EOF;

    /**
     * Redirect check query
     */
    public const QUERY_REDIRECT = <<<'EOF'
query Redirect($id: ID!) {
  title(id: $id) {
    meta {
      canonicalId
    }
  }
}
EOF;

    /**
     * Build ParentsGuide query
     *
     * @param string $filter Filter string
     * @return string
     */
    public static function getParentsGuideQuery(string $filter = ""): string
    {
        return <<<EOF
query ParentsGuide (\$id: ID!) {
  title(id: \$id) {
    parentsGuide {
      categories $filter {
        category {
          id
        }
        severity {
          text
          votedFor
        }
        totalSeverityVotes
        guideItems(first: 9999) {
          edges {
            node {
              isSpoiler
              text {
                plainText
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
     * Build Plots query
     *
     * @param string $filter Filter string
     * @return string
     */
    public static function getPlotsQuery(string $filter = ""): string
    {
        return <<<EOF
query Plots(\$id: ID!) {
  title(id: \$id) {
    plots(first: 9999$filter) {
      edges {
        node {
          author
          plotText {
            plainText
          }
        }
      }
    }
  }
}
EOF;
    }

    /**
     * Build MainPhoto query
     *
     * @param int $amount Amount of images to retrieve
     * @return string
     */
    public static function getMainPhotoQuery(int $amount): string
    {
        return <<<EOF
query MainPhoto(\$id: ID!) {
  title(id: \$id) {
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
     * Build Episodes query
     *
     * @param string $filter Season/year filter string
     * @return string
     */
    public static function getEpisodesQuery(string $filter): string
    {
        return <<<EOF
query Episodes(\$id: ID!, \$after: ID) {
  title(id: \$id) {
    episodes {
      episodes(first: 9999, after: \$after $filter) {
        edges {
          node {
            id
            titleText {
              text
            }
            plot {
              plotText {
                plainText
              }
            }
            primaryImage {
              url
              width
              height
            }
            releaseDate {
              day
              month
              year
            }
            series {
              displayableEpisodeNumber {
                episodeNumber {
                  episodeNumber
                }
              }
            }
          }
        }
        pageInfo {
          endCursor
          hasNextPage
        }
      }
    }
  }
}
EOF;
    }

    /**
     * Build TechSpec query
     *
     * @param string $spec Spec name
     * @param string $property Property field
     * @return string
     */
    public static function getTechSpecQuery(string $spec, string $property): string
    {
        return <<<EOF
query TechSpec(\$id: ID!) {
  title(id: \$id) {
    technicalSpecifications {
      $spec {
        items {
          $property
          attributes {
            text
          }
        }
      }
    }
  }
}
EOF;
    }

    /**
     * TitleCombinedMain query
     */
    public const QUERY_TITLE_COMBINED_MAIN = <<<'EOF'
query TitleCombinedMain($id: ID!) {
  title(id: $id) {
    titleText {
      text
    }
    originalTitleText {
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
    runtime {
      seconds
    }
    ratingsSummary {
      aggregateRating
    }
    titleGenres {
      genres {
        genre {
          text
        }
        subGenres {
          keyword {
            text {
              text
            }
          }
        }
      }
    }
    plot {
      plotText {
        plainText
      }
    }
    principalCredits {
      credits(limit: 3) {
        name {
          nameText {
            text
          }
          id
        }
        category {
          text
        }
      }
    }
    meta {
      canonicalId
    }
  }
}
EOF;

    /**
     * Build MainSearch query for TitleSearch
     *
     * @param int $amount Result count limit
     * @param string $searchTerms Term to search
     * @param string $types Comma-separated title types
     * @param string $startDateVal Formatted start date value (or 'null')
     * @param string $endDateVal Formatted end date value (or 'null')
     * @return string
     */
    public static function buildMainSearchQuery(
        int $amount,
        string $searchTerms,
        string $types,
        string $startDateVal,
        string $endDateVal
    ): string {
        return <<<EOF
query Search{
  mainSearch(
    first: $amount
    options: {
      searchTerm: "$searchTerms"
      type: TITLE
      includeAdult: true
      titleSearchOptions: {
        type: [$types]
        releaseDateRange: {
          start: $startDateVal
          end: $endDateVal
        }
      }
    }
  ) {
    edges {
      node{
        entity {
          ... on Title {
            id
            titleText {
              text
            }
            originalTitleText {
              text
            }
            titleType {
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
}
EOF;
    }

    /**
     * Build AdvancedTitleSearch query for TitleSearchAdvanced
     *
     * @param int $amount Result count limit
     * @param SortBy|string $sortBy Sort field
     * @param SortOrder|string $sortOrder Sort direction
     * @param string $constraints Formatted constraints string
     * @return string
     * @throws \InvalidArgumentException When $sortBy or $sortOrder is invalid
     */
    public static function buildAdvancedSearchQuery(
        int $amount,
        SortBy|string $sortBy,
        SortOrder|string $sortOrder,
        string $constraints
    ): string {
        $resolvedSortBy = SortBy::fromInput($sortBy)->value;
        $resolvedSortOrder = SortOrder::fromInput($sortOrder)->value;
        return <<<EOF
query advancedSearch{
  advancedTitleSearch(
    first: $amount, sort: {sortBy: $resolvedSortBy sortOrder: $resolvedSortOrder}
    constraints: $constraints
  ) {
    total
    edges {
      node{
        title {
          id
          originalTitleText {
            text
          }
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
          runtime {
            seconds
          }
          ratingsSummary {
            aggregateRating
            voteCount
          }
          plot {
            plotText {
              plainText
            }
          }
          metacritic {
            metascore {
              score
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
     * Build Paginated GraphQL Query for graphQlGetAll
     *
     * @param string $queryName Query operation name
     * @param string $propertyName Property field on title
     * @param string $query Inner node query fragment
     * @param string $filter Optional filter argument
     * @param string $after Optional after cursor argument
     * @return string
     */
    public static function buildGraphQlAllQuery(string $queryName, string $propertyName, string $query, string $filter = "", string $after = ""): string
    {
        return <<<EOF
query {$queryName}(\$id: ID!) {
  title(id: \$id) {
    {$propertyName}(first: 250$filter$after) {
      pageInfo {
        hasNextPage
        endCursor
      }
      edges {
        node {
          {$query}
        }
      }
    }
  }
}
EOF;
    }
}
