<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Calendar;

use Imdb\Enum\SortBy;
use Imdb\Enum\SortOrder;

/**
 * GraphQL queries used by \Imdb\Calendar and its components.
 *
 * @see \Imdb\Calendar
 */
final class CalendarQueries
{
    /**
     * Build ComingSoon query.
     *
     * @param string $type Coming soon title type (e.g. MOVIE, TV, TV_EPISODE)
     * @param string $disablePopularityFilter Popularity filter ('true' or 'false')
     * @param string $region Country region override (e.g. 'US', 'DE')
     * @param string $startDate ISO start date ('Y-m-d')
     * @param string $futureDate ISO end date ('Y-m-d')
     * @return string
     */
    public static function buildComingSoonQuery(
        string $type,
        string $disablePopularityFilter,
        string $region,
        string $startDate,
        string $futureDate
    ): string {
        return <<<EOF
query ComingSoon {
    comingSoon(
      first: 9999
      comingSoonType: $type
      disablePopularityFilter: $disablePopularityFilter
      regionOverride: "$region"
      releasingOnOrAfter: "$startDate"
      releasingOnOrBefore: "$futureDate"
      sort: {sortBy: RELEASE_DATE, sortOrder: ASC}) {
    edges {
      node {
        titleText {
          text
        }
        id
        releaseDate {
          day
          month
          year
        }
        titleGenres {
          genres {
            genre {
              text
            }
          }
        }
        principalCredits(filter: {categories: "cast"}) {
          credits {
            name {
              nameText {
                text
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
EOF;
    }

    /**
     * Build ComingSoonStreaming query.
     *
     * @param string $listProviderId Streaming provider list ID (e.g. '549391228')
     * @param SortBy|string $sortBy Sort by field
     * @param SortOrder|string $sortOrder Sort order (ASC or DESC)
     * @return string
     * @throws \InvalidArgumentException When $sortBy or $sortOrder is invalid
     */
    public static function buildComingSoonStreamingQuery(
        string $listProviderId,
        SortBy|string $sortBy,
        SortOrder|string $sortOrder
    ): string {
        $resolvedSortBy = SortBy::fromInput($sortBy)->value;
        $resolvedSortOrder = SortOrder::fromInput($sortOrder)->value;
        return <<<EOF
query ComingSoonStreaming {
  list(id: "ls$listProviderId") {
    createdDate
    id
    lastModifiedDate
    name {
      originalText
    }
    items(
      first: 250
      sort: {by: $resolvedSortBy, order: $resolvedSortOrder}
    ) {
      edges {
        node {
          description {
            originalText {
              plainText
            }
          }
          item {
            ... on Title {
              id
              titleText {
                text
              }
              releaseYear {
                year
              }
              titleType {
                text
              }
              runtime {
                seconds
              }
              ratingsSummary {
                aggregateRating
                voteCount
              }
              metacritic {
                metascore {
                  score
                }
              }
              plot {
                plotText {
                  plainText
                }
              }
              principalCredits(filter: {categories: ["cast", "director"]}) {
                category {
                  text
                }
                credits(limit: 3) {
                  name {
                    id
                    nameText {
                      text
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
  }
}
EOF;
    }
}
