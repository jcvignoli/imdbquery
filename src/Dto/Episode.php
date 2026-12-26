<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a TV series episode.
 *
 * @see \Imdb\Title::episodeDto()
 * @see \Imdb\Title\Components\TitleEpisodes::episodeDto()
 * @phpstan-import-type EpisodeDef from \Imdb\Title
 */
final class Episode
{
    /**
     * @param string|null $imdbid IMDb title ID without 'tt' prefix
     * @param string|null $title Episode title
     * @param string|null $airdate Formatted airdate string
     * @param AirdateParts $airdateParts Split day/month/year airdate parts
     * @param string|null $plot Episode plot summary
     * @param int|string $season Season number or 'Unknown'/-1
     * @param int|string|null $episode Episode number
     * @param string|null $imgUrl Episode image URL
     */
    public function __construct(
        public readonly ?string $imdbid,
        public readonly ?string $title,
        public readonly ?string $airdate,
        public readonly AirdateParts $airdateParts,
        public readonly ?string $plot,
        public readonly int|string $season,
        public readonly int|string|null $episode,
        public readonly ?string $imgUrl
    ) {
    }

    /**
     * Hydrate an Episode DTO from an associative array.
     *
     * @param EpisodeDef $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['imdbid'],
            $data['title'],
            $data['airdate'],
            AirdateParts::fromArray($data['airdateParts']),
            $data['plot'],
            $data['season'],
            $data['episode'],
            $data['imgUrl']
        );
    }

    /**
     * Convert this DTO back to the legacy associative array shape.
     *
     * @return EpisodeDef
     */
    public function toArray(): array
    {
        return [
            'imdbid' => $this->imdbid,
            'title' => $this->title,
            'airdate' => $this->airdate,
            'airdateParts' => $this->airdateParts->toArray(),
            'plot' => $this->plot,
            'season' => $this->season,
            'episode' => $this->episode,
            'imgUrl' => $this->imgUrl,
        ];
    }
}
