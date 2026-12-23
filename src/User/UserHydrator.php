<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\User;

use Imdb\Image;

/**
 * Pure static hydration helpers for User GraphQL responses.
 *
 * @see \Imdb\User
 * @phpstan-import-type UserListTitleItemDef from \Imdb\User
 * @phpstan-import-type UserListNameItemDef from \Imdb\User
 * @phpstan-import-type PredefinedUserListDef from \Imdb\User
 * @phpstan-import-type CustomUserListDef from \Imdb\User
 */
final class UserHydrator
{
    /**
     * Build a resized thumbnail URL from an item's primaryImage node.
     *
     * @param object $item GraphQL item object
     * @param Image $imageFunctions Image sizing helper
     * @param int $newImageWidth Target thumbnail width
     * @param int $newImageHeight Target thumbnail height
     * @return string
     */
    public static function buildThumbnailUrl(
        object $item,
        Image $imageFunctions,
        int $newImageWidth,
        int $newImageHeight
    ): string {
        if (
            !isset($item->primaryImage->url)
            || !is_string($item->primaryImage->url)
            || $item->primaryImage->url === ''
        ) {
            return '';
        }

        if (
            !isset($item->primaryImage->width, $item->primaryImage->height)
            || !is_int($item->primaryImage->width)
            || !is_int($item->primaryImage->height)
            || $item->primaryImage->width <= 0
            || $item->primaryImage->height <= 0
        ) {
            return '';
        }

        $rawUrl = $item->primaryImage->url;
        /** @var string $img */
        $img = str_replace('.jpg', '', $rawUrl);
        $parameter = $imageFunctions->resultParameter(
            $item->primaryImage->width,
            $item->primaryImage->height,
            $newImageWidth,
            $newImageHeight
        );

        return $img . $parameter;
    }

    /**
     * Hydrate a predefinedList GraphQL object.
     *
     * @param object $predefinedList Raw GraphQL predefinedList object
     * @param Image $imageFunctions Image sizing helper
     * @param int $newImageWidth Target thumbnail width
     * @param int $newImageHeight Target thumbnail height
     * @return PredefinedUserListDef
     */
    public static function hydratePredefinedList(
        object $predefinedList,
        Image $imageFunctions,
        int $newImageWidth,
        int $newImageHeight
    ): array {
        /** @var list<UserListTitleItemDef> $items */
        $items = [];
        if (isset($predefinedList->items->edges) && is_array($predefinedList->items->edges)) {
            foreach ($predefinedList->items->edges as $edge) {
                $node = is_object($edge) && isset($edge->node) && is_object($edge->node) ? $edge->node : null;
                $itemObj = $node !== null && isset($node->item) && is_object($node->item) ? $node->item : null;
                $thumb = $itemObj !== null
                    ? self::buildThumbnailUrl($itemObj, $imageFunctions, $newImageWidth, $newImageHeight)
                    : '';

                $items[] = [
                    'id' => $itemObj !== null && isset($itemObj->id) && is_string($itemObj->id) ? $itemObj->id : null,
                    'title' => $itemObj !== null && isset($itemObj->titleText->text) && is_string($itemObj->titleText->text) ?
                        $itemObj->titleText->text : null,
                    'createdDate' => $node !== null && isset($node->createdDate) && is_string($node->createdDate) ?
                        $node->createdDate : null,
                    'lastModifiedDate' => $node !== null && isset($node->lastModifiedDate) && is_string($node->lastModifiedDate) ?
                        $node->lastModifiedDate : null,
                    'titleType' => $itemObj !== null && isset($itemObj->titleType->text) && is_string($itemObj->titleType->text) ?
                        $itemObj->titleType->text : null,
                    'thumb' => $thumb
                ];
            }
        }

        return [
            'id' => isset($predefinedList->id) && is_string($predefinedList->id) ? $predefinedList->id : null,
            'name' => isset($predefinedList->name->originalText) && is_string($predefinedList->name->originalText) ?
                $predefinedList->name->originalText : null,
            'createdDate' => isset($predefinedList->createdDate) && is_string($predefinedList->createdDate) ?
                $predefinedList->createdDate : null,
            'lastModifiedDate' => isset($predefinedList->lastModifiedDate) && is_string($predefinedList->lastModifiedDate) ?
                $predefinedList->lastModifiedDate : null,
            'listTypeId' => isset($predefinedList->listType->id) && is_string($predefinedList->listType->id) ?
                $predefinedList->listType->id : null,
            'authorId' => isset($predefinedList->author->userId) && is_string($predefinedList->author->userId) ?
                $predefinedList->author->userId : null,
            'authorNickName' => isset($predefinedList->author->nickName) && is_string($predefinedList->author->nickName) ?
                $predefinedList->author->nickName : null,
            'items' => $items
        ];
    }

    /**
     * Hydrate user-created lists edges.
     *
     * @param array<int, mixed> $edges Raw GraphQL lists.edges array
     * @param string $listElementType Element type ('TITLES' or 'PEOPLE')
     * @param Image $imageFunctions Image sizing helper
     * @param int $newImageWidth Target thumbnail width
     * @param int $newImageHeight Target thumbnail height
     * @return list<CustomUserListDef>
     */
    public static function hydrateUserLists(
        array $edges,
        string $listElementType,
        Image $imageFunctions,
        int $newImageWidth,
        int $newImageHeight
    ): array {
        /** @var list<CustomUserListDef> $userResults */
        $userResults = [];

        foreach ($edges as $edge) {
            if (!is_object($edge) || !isset($edge->node) || !is_object($edge->node)) {
                continue;
            }
            $listNode = $edge->node;
            /** @var array{names?: list<UserListNameItemDef>, titles?: list<UserListTitleItemDef>} $userItems */
            $userItems = [];

            if (isset($listNode->items->edges) && is_array($listNode->items->edges)) {
                foreach ($listNode->items->edges as $listEdge) {
                    $itemNode = is_object($listEdge) && isset($listEdge->node) && is_object($listEdge->node)
                        ? $listEdge->node
                        : null;
                    $itemObj = $itemNode !== null && isset($itemNode->item) && is_object($itemNode->item)
                        ? $itemNode->item
                        : null;
                    $thumb = $itemObj !== null
                        ? self::buildThumbnailUrl($itemObj, $imageFunctions, $newImageWidth, $newImageHeight)
                        : '';

                    if ($listElementType === 'PEOPLE') {
                        $userItems['names'][] = [
                            'id' => $itemObj !== null && isset($itemObj->id) && is_string($itemObj->id) ?
                                $itemObj->id : null,
                            'name' => $itemObj !== null && isset($itemObj->nameText->text) && is_string($itemObj->nameText->text) ?
                                $itemObj->nameText->text : null,
                            'createdDate' => $itemNode !== null && isset($itemNode->createdDate) && is_string($itemNode->createdDate) ?
                                $itemNode->createdDate : null,
                            'lastModifiedDate' => $itemNode !== null && isset($itemNode->lastModifiedDate) && is_string($itemNode->lastModifiedDate) ?
                                $itemNode->lastModifiedDate : null,
                            'thumb' => $thumb
                        ];
                    } elseif ($listElementType === 'TITLES') {
                        $userItems['titles'][] = [
                            'id' => $itemObj !== null && isset($itemObj->id) && is_string($itemObj->id) ?
                                $itemObj->id : null,
                            'title' => $itemObj !== null && isset($itemObj->titleText->text) && is_string($itemObj->titleText->text) ?
                                $itemObj->titleText->text : null,
                            'createdDate' => $itemNode !== null && isset($itemNode->createdDate) && is_string($itemNode->createdDate) ?
                                $itemNode->createdDate : null,
                            'lastModifiedDate' => $itemNode !== null && isset($itemNode->lastModifiedDate) && is_string($itemNode->lastModifiedDate) ?
                                $itemNode->lastModifiedDate : null,
                            'titleType' => $itemObj !== null && isset($itemObj->titleType->text) && is_string($itemObj->titleType->text) ?
                                $itemObj->titleType->text : null,
                            'thumb' => $thumb
                        ];
                    }
                }
            }

            $userResults[] = [
                'id' => isset($listNode->id) && is_string($listNode->id) ? $listNode->id : null,
                'name' => isset($listNode->name->originalText) && is_string($listNode->name->originalText) ?
                    $listNode->name->originalText : null,
                'createdDate' => isset($listNode->createdDate) && is_string($listNode->createdDate) ?
                    $listNode->createdDate : null,
                'lastModifiedDate' => isset($listNode->lastModifiedDate) && is_string($listNode->lastModifiedDate) ?
                    $listNode->lastModifiedDate : null,
                'listTypeId' => isset($listNode->listType->id) && is_string($listNode->listType->id) ?
                    $listNode->listType->id : null,
                'authorId' => isset($listNode->author->userId) && is_string($listNode->author->userId) ?
                    $listNode->author->userId : null,
                'authorNickName' => isset($listNode->author->nickName) && is_string($listNode->author->nickName) ?
                    $listNode->author->nickName : null,
                'items' => $userItems
            ];
        }

        return $userResults;
    }
}
