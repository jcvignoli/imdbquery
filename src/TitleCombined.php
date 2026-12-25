<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Imdb\Title\Components\TitleCombinedOverview;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * A title on IMDb
 *
 * @phpstan-type TitleCombinedMainDef array{title: string|null, originalTitle: string|null, imdbid: string, reDirectId: string|false, movieType: string|null, year: int|string|null, endYear: int|string|null, imgThumb: string|null, imgFull: string|null, runtime: int|float, rating: float|int, genre: list<array{mainGenre: string|null, subGenre: list<string>}>|null, plotoutline: string|null, credits: array<string, list<array{name: string|null, imdbid: string|null}>>|null}|array{}
 */
final class TitleCombined extends MdbBase
{
    /**
     * @param string $id IMDb ID. e.g. 285331 for https://www.imdb.com/title/tt0285331/
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     * @param Image $imageFunctions Image URL helper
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
        $this->setid($id);
    }

    /**
     * Get the overview component.
     *
     * @return TitleCombinedOverview
     */
    public function overview(): TitleCombinedOverview
    {
        return new TitleCombinedOverview(
            $this->imdbID,
            $this->graphql,
            $this->imageFunctions,
            $this->config->photoThumbnailWidth,
            $this->config->photoThumbnailHeight
        );
    }

    /**
     * This method will only get main values of a imdb title (inside the black top part of the imdb page)
     *
     * @phpstan-return TitleCombinedMainDef
     */
    public function main(): array
    {
        return $this->overview()->main();
    }
}
