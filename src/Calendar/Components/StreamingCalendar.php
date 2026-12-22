<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Calendar\Components;

use Imdb\Calendar\CalendarQueries;
use Imdb\Calendar\CalendarHydrator;
use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use stdClass;

/**
 * Streaming providers upcoming releases calendar component.
 *
 * @see \Imdb\Calendar
 */
class StreamingCalendar
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param Image $imageFunctions Image URL helper
     * @param int $newImageWidth Configured calendar thumbnail width
     * @param int $newImageHeight Configured calendar thumbnail height
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly Image $imageFunctions,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Get upcoming releases from big streaming providers for current month.
     *
     * @param string $listProviderId Streaming provider list id (without 'ls' prefix)
     * @return array{
     *     listId: string,
     *     listName: string,
     *     listCreateDate: string,
     *     listLastModifiedDate: string,
     *     items: list<array{
     *         id: string,
     *         title: string,
     *         type: string,
     *         year: int,
     *         description: string,
     *         runtime: int,
     *         rating: float,
     *         votes: int,
     *         metacritic: int,
     *         plot: string,
     *         thumbUrl: string,
     *         credits: array<string, list<array{
     *             nameId: string,
     *             name: string
     *         }>>
     *     }>
     * }|array{}
     */
    public function comingSoonStreaming(string $listProviderId): array
    {
        $calendarStreaming = [];
        $sortBy = $this->config->streamSortBy;
        $sortOrder = $this->config->streamSortOrder;

        $query = CalendarQueries::buildComingSoonStreamingQuery($listProviderId, $sortBy, $sortOrder);
        $data = $this->graphql->query($query, "ComingSoonStreaming", ["id" => "ls$listProviderId"]);
        if (!isset($data->list)) {
            return $calendarStreaming;
        }

        $items = [];
        if (
            isset($data->list->items->edges)
            && is_array($data->list->items->edges)
            && count($data->list->items->edges) > 0
        ) {
            foreach ($data->list->items->edges as $edge) {
                if (!$edge instanceof stdClass) {
                    continue;
                }
                $items[] = CalendarHydrator::hydrateComingSoonStreamingEdge(
                    $edge,
                    $this->imageFunctions,
                    $this->newImageWidth,
                    $this->newImageHeight
                );
            }
        }

        $listId = isset($data->list->id) ? str_replace('ls', '', (string) $data->list->id) : '';

        return array(
            'listId' => $listId,
            'listName' => (string) ($data->list->name->originalText ?? ''),
            'listCreateDate' => (string) ($data->list->createdDate ?? ''),
            'listLastModifiedDate' => (string) ($data->list->lastModifiedDate ?? ''),
            'items' => $items,
        );
    }
}
