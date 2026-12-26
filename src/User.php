<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\User\Components\UserLists;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * User related stuff on IMDb (public predefined and custom user lists).
 *
 * @author Ed
 * @phpstan-type UserListTitleItemDef array{
 *     id: string|null,
 *     title: string|null,
 *     createdDate: string|null,
 *     lastModifiedDate: string|null,
 *     titleType: string|null,
 *     thumb: string
 * }
 * @phpstan-type UserListNameItemDef array{
 *     id: string|null,
 *     name: string|null,
 *     createdDate: string|null,
 *     lastModifiedDate: string|null,
 *     thumb: string
 * }
 * @phpstan-type PredefinedUserListDef array{
 *     id: string|null,
 *     name: string|null,
 *     createdDate: string|null,
 *     lastModifiedDate: string|null,
 *     listTypeId: string|null,
 *     authorId: string|null,
 *     authorNickName: string|null,
 *     items: list<UserListTitleItemDef>
 * }
 * @phpstan-type CustomUserListDef array{
 *     id: string|null,
 *     name: string|null,
 *     createdDate: string|null,
 *     lastModifiedDate: string|null,
 *     listTypeId: string|null,
 *     authorId: string|null,
 *     authorNickName: string|null,
 *     items: array{names?: list<UserListNameItemDef>, titles?: list<UserListTitleItemDef>}
 * }
 */
final class User extends MdbBase
{
    /**
     * @param string $id IMDb user ID (e.g. 'ur285331' or '285331')
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache
     */
    public function __construct(
        string $id,
        ?Config $config = null,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        protected readonly Image $imageFunctions = new Image(),
        ?GraphQL $graphql = null
    ) {
        parent::__construct($config, $logger, $cache, $graphql);
        $this->imdbID = '';
        $this->setid($id);
    }

    /**
     * Set and validate the IMDb user ID (accepts numeric IDs or 'ur' prefixed IDs).
     *
     * @param string $id IMDb user ID
     * @throws \InvalidArgumentException When the IMDb User ID format is invalid
     */
    #[\Override]
    protected function setid(string $id): void
    {
        if (preg_match('/^(?:ur)?(\d+)$/', $id, $matches) === 1) {
            $this->imdbID = $matches[1];
        } else {
            $this->logger->error("[User] Invalid IMDb User ID [{$id}]");
            throw new \InvalidArgumentException("Invalid IMDb User ID: '{$id}'.");
        }
    }

    /**
     * Get the user lists component.
     *
     * @return UserLists
     */
    public function lists(): UserLists
    {
        return new UserLists(
            $this->graphql,
            $this->config,
            $this->imageFunctions,
            $this->imdbID
        );
    }

    /**
     * Get public predefined WATCH_LIST of a User ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function watch(): array
    {
        return $this->lists()->watch();
    }

    /**
     * Get public predefined FAVORITE_ACTORS list of a User ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function favoriteActors(): array
    {
        return $this->lists()->favoriteActors();
    }

    /**
     * Get public predefined NOT_INTERESTED list of a User ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function notInterested(): array
    {
        return $this->lists()->notInterested();
    }

    /**
     * Get public predefined SEEN list of a User ID.
     *
     * @phpstan-return PredefinedUserListDef|array{}
     */
    public function seen(): array
    {
        return $this->lists()->seen();
    }

    /**
     * Get public user-defined TITLES lists of a User ID.
     *
     * @phpstan-return list<CustomUserListDef>
     */
    public function userTitles(): array
    {
        return $this->lists()->userTitles();
    }

    /**
     * Get public user-defined PEOPLE lists of a User ID.
     *
     * @phpstan-return list<CustomUserListDef>
     */
    public function userPeople(): array
    {
        return $this->lists()->userPeople();
    }
}
