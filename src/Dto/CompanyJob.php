<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a company job on a known-for title.
 *
 * @see CompanyKnownFor
 */
final class CompanyJob
{
    /**
     * @param string|null $category Job category
     * @param string|null $job Job description
     */
    public function __construct(
        public readonly ?string $category,
        public readonly ?string $job
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{category: string|null, job: string|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['category'],
            $data['job']
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{category: string|null, job: string|null}
     */
    public function toArray(): array
    {
        return [
            'category' => $this->category,
            'job' => $this->job,
        ];
    }
}
