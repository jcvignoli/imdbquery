<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Trailers;

/**
 * GraphQL queries used by \Imdb\Trailers and its components.
 *
 * @see \Imdb\Trailers
 */
final class TrailersQueries
{
    public const QUERY_RECENT_VIDEO = <<<'EOF'
query RecentVideo {
  recentVideos(
    limit: 100
    queryFilter: {contentTypes: TRAILER}
  ) {
    videos {
      id
      createdDate
      primaryTitle {
        id
        titleText {
          text
        }
        releaseDate {
          displayableProperty {
            value {
              plainText
            }
          }
        }
        primaryImage {
          url
          width
          height
        }
      }
      runtime {
        value
      }
      name {
        value
      }
    }
  } 
}
EOF;

    public const QUERY_TRENDING_VIDEO = <<<'EOF'
query TrendingVideo {
  trendingTitles(limit: 250) {
    titles {
      id
      titleText {
        text
      }
      releaseDate {
        displayableProperty {
          value {
            plainText
          }
        }
      }
      primaryImage {
        url
        width
        height
      }
      latestTrailer {
        createdDate
        id
        runtime {
          value
        }
        name {
          value
        }
      }
      
    }
  } 
}
EOF;
}
