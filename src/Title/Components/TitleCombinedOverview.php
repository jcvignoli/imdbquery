<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\GraphQL;
use Imdb\Image;
use Imdb\TitleCombined;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Combined title overview component retrieving main title details in a single GraphQL request.
 *
 * @see \Imdb\TitleCombined
 * @phpstan-import-type TitleCombinedMainDef from TitleCombined
 */
final class TitleCombinedOverview
{
    /**
     * @param string $imdbID 7-digit IMDb title identifier (without 'tt' prefix)
     * @param GraphQL $graphql GraphQL client
     * @param Image $imageFunctions Image URL helper
     * @param int $newImageWidth Configured poster thumbnail width
     * @param int $newImageHeight Configured poster thumbnail height
     */
    public function __construct(
        protected readonly string $imdbID,
        protected readonly GraphQL $graphql,
        protected readonly Image $imageFunctions,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Get main values of an IMDb title (top section of the IMDb page).
     *
     * @phpstan-return TitleCombinedMainDef
     */
    public function main(): array
    {
        $query = TitleQueries::QUERY_TITLE_COMBINED_MAIN;
        $data = $this->graphql->query($query, "TitleCombinedMain", ["id" => "tt$this->imdbID"]);
        if (!isset($data->title) || !is_object($data->title)) {
            return [];
        }

        return TitleHydrator::hydrateCombinedMain(
            $data->title,
            $this->imdbID,
            $this->imageFunctions,
            $this->newImageWidth,
            $this->newImageHeight
        );
    }
}
