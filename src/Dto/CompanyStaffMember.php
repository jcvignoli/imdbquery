<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a key staff member of a company.
 *
 * @see CompanyProfile
 */
final class CompanyStaffMember
{
    /**
     * @param string|null $id IMDb name ID without 'nm' prefix
     * @param string|null $name Staff member name
     * @param list<CompanyEmployment> $employments Employment roles at the company
     */
    public function __construct(
        public readonly ?string $id,
        public readonly ?string $name,
        public readonly array $employments
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{id: string|null, name: string|null, employments: list<array{employmentTitle: string|null, occupation: string|null, branch: string|null}>} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $employments = [];
        foreach ($data['employments'] as $employment) {
            $employments[] = CompanyEmployment::fromArray($employment);
        }

        return new self(
            $data['id'],
            $data['name'],
            $employments
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{id: string|null, name: string|null, employments: list<array{employmentTitle: string|null, occupation: string|null, branch: string|null}>}
     */
    public function toArray(): array
    {
        $employments = [];
        foreach ($this->employments as $employment) {
            $employments[] = $employment->toArray();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'employments' => $employments,
        ];
    }
}
