<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Chart;

/**
 * GraphQL queries used by \Imdb\Chart and its components.
 *
 * @see \Imdb\Chart
 */
final class ChartQueries
{
    public const QUERY_TOP_250_NAME = <<<'EOF'
query Top250Name {
  nameChartRankings(
  first: 250
  input: {rankingsChartType: INDIA_STAR_METER}
  ) {
    edges {
      node {
        rank
        item {
          nameText {
            text
          }
          id
          creditSummary {
            categories {
              category {
                text
              }
            }
          }
          knownFor(first: 1) {
            edges {
              node {
                title {
                  id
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

    public const QUERY_MOST_POPULAR_NAME = <<<'EOF'
query MostPopularName {
  chartNames(
    first: 100
    chart: {chartType: MOST_POPULAR_NAMES}
    sort: {sortBy: POPULARITY, sortOrder: ASC}
  ) {
    edges {
      node {
        id
        nameText {
          text
        }
        creditCategories {
          category {
            text
          }
        }
        knownFor(first: 1) {
          edges {
            node {
              title {
                id
                titleText {
                  text
                }
                releaseYear{
                  year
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
        meterRanking {
          currentRank
          rankChange {
            difference
            changeDirection
          }
        }
      }
    }
  }
}
EOF;

    public const QUERY_TOP_BOX_OFFICE = <<<'EOF'
query BoxOffice{
  boxOfficeWeekendChart(limit: 10) {
    entries {
      title {
        id
        titleText {
          text
        }
        releaseDate {
          day
          month
          year
        }
        ratingsSummary {
          aggregateRating
          voteCount
        }
        primaryImage {
          url
          width
          height
        }
        lifetimeGross(boxOfficeArea: DOMESTIC) {
          total {
            amount
            currency
          }
        }
      }
      weekendGross {
        total {
          amount
          currency
        }
      }
    }
    weekendEndDate
    weekendStartDate
  }
}
EOF;

    /**
     * Build the Top250Title GraphQL query.
     *
     * @param string $listType Rankings chart type (e.g. TOP_250, TOP_250_TV, BOTTOM_100)
     * @return string GraphQL query
     */
    public static function buildTop250TitleQuery(string $listType): string
    {
        return <<<EOF
query Top250Title {
  titleChartRankings(
    first: 250
    input: {rankingsChartType: $listType}
  ) {
    edges {
      node{
        item {
          id
          titleText {
            text
          }
          releaseYear {
            year
          }
          ratingsSummary {
            topRanking {
              rank
            }
            aggregateRating
            voteCount
          }
          primaryImage {
            url
            width
            height
          }
          runtime {
            seconds
            displayableProperty {
              value {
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
     * Build the MostPopularTitle GraphQL query.
     *
     * @param string $listType Chart type (e.g. MOST_POPULAR_MOVIES, TOP_RATED_MOVIES)
     * @param string|null $genreId Optional genre filter (e.g. "Horror")
     * @return string GraphQL query
     */
    public static function buildMostPopularTitleQuery(string $listType, ?string $genreId = null): string
    {
        $filter = '';
        if ($genreId !== '' && $genreId !== null) {
            $filter = 'genreConstraint:{allGenreIds:["' . $genreId . '"]}';
        }

        return <<<EOF
query MostPopularTitle {
  chartTitles(
    first: 9999
    chart: {chartType: $listType}
    sort: {sortBy: RANKING, sortOrder: ASC}
    filter:{explicitContentConstraint:{explicitContentFilter:INCLUDE_ADULT}$filter}
  ) {
    edges {
      currentRank
      node {
        id
        titleGenres {
          genres {
            genre {
              text
            }
          }
        }
        titleText {
          text
        }
        releaseYear {
          year
        }
        runtime {
          seconds
          displayableProperty {
            value {
              plainText
            }
          }
        }
        ratingsSummary {
          aggregateRating
          voteCount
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
EOF;
    }
}
