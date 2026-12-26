<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a company affiliation.
 *
 * @see CompanyProfile
 */
final class CompanyAffiliation
{
    /**
     * @param string|null $companyName Affiliated company name
     * @param string|null $description Affiliation description
     */
    public function __construct(
        public readonly ?string $companyName,
        public readonly ?string $description
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{companyName: string|null, description: string|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['companyName'],
            $data['description']
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{companyName: string|null, description: string|null}
     */
    public function toArray(): array
    {
        return [
            'companyName' => $this->companyName,
            'description' => $this->description,
        ];
    }
}
