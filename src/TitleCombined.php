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
class TitleCombined extends MdbBase
{
    protected readonly Image $imageFunctions;
    protected readonly int $newImageWidth;
    protected readonly int $newImageHeight;
    private ?TitleCombinedOverview $overviewComponent = null;

    /**
     * @param string $id IMDb ID. e.g. 285331 for https://www.imdb.com/title/tt0285331/
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(string $id, ?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->setid($id);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->photoThumbnailWidth;
        $this->newImageHeight = $this->config->photoThumbnailHeight;
    }

    /**
     * Get the lazy-loaded overview component.
     *
     * @return TitleCombinedOverview
     */
    public function overview(): TitleCombinedOverview
    {
        if ($this->overviewComponent === null) {
            $this->overviewComponent = new TitleCombinedOverview(
                $this->imdbID,
                $this->graphql,
                $this->imageFunctions,
                $this->newImageWidth,
                $this->newImageHeight
            );
        }

        return $this->overviewComponent;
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
