<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing an employment entry for a company staff member.
 *
 * @see CompanyStaffMember
 */
final class CompanyEmployment
{
    /**
     * @param string|null $employmentTitle Employment title
     * @param string|null $occupation Occupation name
     * @param string|null $branch Company branch
     */
    public function __construct(
        public readonly ?string $employmentTitle,
        public readonly ?string $occupation,
        public readonly ?string $branch
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{employmentTitle: string|null, occupation: string|null, branch: string|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['employmentTitle'],
            $data['occupation'],
            $data['branch']
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{employmentTitle: string|null, occupation: string|null, branch: string|null}
     */
    public function toArray(): array
    {
        return [
            'employmentTitle' => $this->employmentTitle,
            'occupation' => $this->occupation,
            'branch' => $this->branch,
        ];
    }
}
