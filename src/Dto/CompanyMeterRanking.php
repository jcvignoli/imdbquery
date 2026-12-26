<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a company's IMDbPro meter ranking.
 *
 * @see CompanyProfile
 */
final class CompanyMeterRanking
{
    /**
     * @param int|null $currentRank Current rank
     * @param 'UP'|'DOWN'|'FLAT'|'SAME'|null $changeDirection Rank change direction
     * @param int|null $difference Rank delta
     */
    public function __construct(
        public readonly ?int $currentRank,
        public readonly ?string $changeDirection,
        public readonly ?int $difference
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{currentRank: int|null, changeDirection: 'UP'|'DOWN'|'FLAT'|'SAME'|null, difference: int|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['currentRank'],
            $data['changeDirection'],
            $data['difference']
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{currentRank: int|null, changeDirection: 'UP'|'DOWN'|'FLAT'|'SAME'|null, difference: int|null}
     */
    public function toArray(): array
    {
        return [
            'currentRank' => $this->currentRank,
            'changeDirection' => $this->changeDirection,
            'difference' => $this->difference,
        ];
    }
}
