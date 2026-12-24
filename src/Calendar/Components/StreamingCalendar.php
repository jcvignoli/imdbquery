<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Calendar\Components;

use Imdb\Calendar;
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
 * @phpstan-import-type ComingSoonStreamingDef from Calendar
 */
final class StreamingCalendar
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
     * @phpstan-return ComingSoonStreamingDef
     */
    public function comingSoonStreaming(string $listProviderId): array
    {
        $calendarStreaming = [];
        $sortBy = $this->config->streamSortBy;
        $sortOrder = $this->config->streamSortOrder;

        $query = CalendarQueries::buildComingSoonStreamingQuery($listProviderId, $sortBy, $sortOrder);
        $data = $this->graphql->query($query, "ComingSoonStreaming", ["id" => "ls$listProviderId"]);
        if (!isset($data->list) || !$data->list instanceof stdClass) {
            return $calendarStreaming;
        }

        return CalendarHydrator::hydrateStreamingList(
            $data->list,
            $this->imageFunctions,
            $this->newImageWidth,
            $this->newImageHeight
        );
    }
}
