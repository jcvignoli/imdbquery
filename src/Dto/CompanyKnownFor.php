<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a known-for title associated with a company.
 *
 * @see CompanyProfile
 */
final class CompanyKnownFor
{
    /**
     * @param string|null $id IMDb title ID without 'tt' prefix
     * @param string|null $name Title name
     * @param list<CompanyJob> $jobs Jobs performed by the company
     * @param list<string> $countries Countries associated with the title
     * @param int|null $year Release year
     * @param int|null $endYear End year if applicable
     */
    public function __construct(
        public readonly ?string $id,
        public readonly ?string $name,
        public readonly array $jobs,
        public readonly array $countries,
        public readonly ?int $year,
        public readonly ?int $endYear
    ) {
    }

    /**
     * Hydrate from an associative array.
     *
     * @param array{id: string|null, name: string|null, jobs: list<array{category: string|null, job: string|null}>, countries: list<string>, year: int|null, endYear: int|null} $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $jobs = [];
        foreach ($data['jobs'] as $job) {
            $jobs[] = CompanyJob::fromArray($job);
        }

        return new self(
            $data['id'],
            $data['name'],
            $jobs,
            $data['countries'],
            $data['year'],
            $data['endYear']
        );
    }

    /**
     * Convert to an associative array.
     *
     * @return array{id: string|null, name: string|null, jobs: list<array{category: string|null, job: string|null}>, countries: list<string>, year: int|null, endYear: int|null}
     */
    public function toArray(): array
    {
        $jobs = [];
        foreach ($this->jobs as $job) {
            $jobs[] = $job->toArray();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'jobs' => $jobs,
            'countries' => $this->countries,
            'year' => $this->year,
            'endYear' => $this->endYear,
        ];
    }
}
