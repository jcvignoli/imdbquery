<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\User;

/**
 * GraphQL queries used by \Imdb\User and its components.
 *
 * @see \Imdb\User
 */
final class UserQueries
{
    /**
     * Build a query for a public predefined user list.
     *
     * @param string $listClass Predefined list class (e.g. WATCH_LIST, FAVORITE_ACTORS, NOT_INTERESTED, SEEN)
     * @param string $userId Full IMDb user ID with 'ur' prefix (e.g. 'ur285331')
     * @return string
     */
    public static function buildPredefinedListQuery(string $listClass, string $userId): string
    {
        return <<<EOF
query WatchListPage {
  predefinedList(classType: $listClass userId: "$userId") {
    id
    name {
      originalText
    }
    createdDate
    lastModifiedDate
    listType {
      id
    }
    author {
      userId
      nickName
    }
    items(first: 1000) {
      edges {
        node {
          createdDate
          lastModifiedDate
          item {
            ... on Title {
              id
              titleText {
                text
              }
              titleType {
                text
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

    /**
     * Build a query for public user-created lists.
     *
     * @param string $listElementType Element type (e.g. TITLES, PEOPLE)
     * @param string $userId Full IMDb user ID with 'ur' prefix (e.g. 'ur285331')
     * @return string
     */
    public static function buildUserListQuery(string $listElementType, string $userId): string
    {
        return <<<EOF
query UserList {
  lists(
    first: 1000
    listOwnerUserId: "$userId"
    filter: {
      classTypes: LIST
      listElementType: $listElementType
    }
  ) {
    edges {
      node {
        id
        listType {
          id
        }
        author {
          userId
          nickName
        }
        createdDate
        lastModifiedDate
        name {
          originalText
        }
        items(first: 9999) {
          edges {
            node {
              createdDate
              lastModifiedDate
              item {
                ... on Title {
                  id
                  titleText {
                    text
                  }
                  titleType {
                    text
                  }
                  primaryImage {
                    url
                    width
                    height
                  }
                }
                ... on Name {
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
