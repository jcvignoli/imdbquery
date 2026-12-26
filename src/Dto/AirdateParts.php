<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing split airdate parts of an episode.
 *
 * @see Episode
 */
final class AirdateParts
{
    /**
     * @param int|null $day Day of month
     * @param int|null $month Month number
     * @param int|null $year Year
     */
    public function __construct(
        public readonly ?int $day,
        public readonly ?int $month,
        public readonly ?int $year
    ) {
    }

    /**
     * Hydrate an AirdateParts DTO from an associative array.
     *
     * @param array{day: int|null, month: int|null, year: int|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['day'],
            $data['month'],
            $data['year']
        );
    }

    /**
     * Convert this DTO back to an associative array.
     *
     * @return array{day: int|null, month: int|null, year: int|null}
     */
    public function toArray(): array
    {
        return [
            'day' => $this->day,
            'month' => $this->month,
            'year' => $this->year,
        ];
    }
}
