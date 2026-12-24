<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\User\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\User\UserHydrator;
use Imdb\User\UserQueries;

/**
 * Component handling public predefined and user-created IMDb lists.
 *
 * @see \Imdb\User
 * @phpstan-import-type PredefinedUserListDef from \Imdb\User
 * @phpstan-import-type CustomUserListDef from \Imdb\User
 */
final class UserLists
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config IMDbQuery configuration
     * @param Image $imageFunctions Image sizing helper
     * @param string $imdbID Numeric IMDb user ID (without 'ur' prefix)
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly Image $imageFunctions,
        protected readonly string $imdbID
    ) {
    }

    /**
     * Get public predefined WATCH_LIST of a user ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function watch(): array
    {
        return $this->listHelperPredefined('WATCH_LIST');
    }

    /**
     * Get public predefined FAVORITE_ACTORS list of a user ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function favoriteActors(): array
    {
        return $this->listHelperPredefined('FAVORITE_ACTORS');
    }

    /**
     * Get public predefined NOT_INTERESTED list of a user ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function notInterested(): array
    {
        return $this->listHelperPredefined('NOT_INTERESTED');
    }

    /**
     * Get public predefined SEEN list of a user ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function seen(): array
    {
        return $this->listHelperPredefined('SEEN');
    }

    /**
     * Get public user-defined TITLES lists of a user ID.
     *
     * @phpstan-return list<CustomUserListDef>
     */
    public function userTitles(): array
    {
        return $this->listHelperUser('TITLES');
    }

    /**
     * Get public user-defined PEOPLE lists of a user ID.
     *
     * @phpstan-return list<CustomUserListDef>
     */
    public function userPeople(): array
    {
        return $this->listHelperUser('PEOPLE');
    }

    /**
     * Fetch and hydrate a public predefined list for the user.
     *
     * @param string $listClass Values: SEEN, NOT_INTERESTED, FAVORITE_THEATRES, FAVORITE_ACTORS, CHECK_INS, WATCH_LIST
     * @phpstan-return PredefinedUserListDef|array{}
     */
    protected function listHelperPredefined(string $listClass): array
    {
        $userId = 'ur' . $this->imdbID;
        $query = UserQueries::buildPredefinedListQuery($listClass, $userId);
        $data = $this->graphql->query($query, 'WatchListPage', ['id' => $userId]);

        if (!isset($data->predefinedList) || !is_object($data->predefinedList)) {
            return [];
        }
        if (!isset($data->predefinedList->items->edges) || !is_array($data->predefinedList->items->edges)) {
            return [];
        }

        return UserHydrator::hydratePredefinedList(
            $data->predefinedList,
            $this->imageFunctions,
            $this->config->photoThumbnailWidth,
            $this->config->photoThumbnailHeight
        );
    }

    /**
     * Fetch and hydrate public user-created lists for the user.
     *
     * @param string $listElementType Values: TITLES, PEOPLE, VIDEOS, IMAGES, GALLERIES
     * @phpstan-return list<CustomUserListDef>
     */
    protected function listHelperUser(string $listElementType): array
    {
        $userId = 'ur' . $this->imdbID;
        $query = UserQueries::buildUserListQuery($listElementType, $userId);
        $data = $this->graphql->query($query, 'UserList', ['id' => $userId]);

        if (
            !isset($data->lists->edges)
            || !is_array($data->lists->edges)
            || count($data->lists->edges) === 0
        ) {
            return [];
        }

        return UserHydrator::hydrateUserLists(
            $data->lists->edges,
            $listElementType,
            $this->imageFunctions,
            $this->config->photoThumbnailWidth,
            $this->config->photoThumbnailHeight
        );
    }
}
