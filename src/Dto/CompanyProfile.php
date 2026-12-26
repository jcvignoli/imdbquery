<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing full IMDb company profile details.
 *
 * @see \Imdb\Company::companyInfoDto()
 * @see \Imdb\Company\Components\CompanyProfile::companyInfoDto()
 * @phpstan-import-type CompanyInfoResult from \Imdb\Company
 */
final class CompanyProfile
{
    /**
     * @param string|null $id IMDb company ID without 'co' prefix
     * @param string|null $name Company name
     * @param string|null $country Country name
     * @param CompanyMeterRanking|null $meterRanking IMDbPro meter ranking
     * @param list<string> $type Company types
     * @param list<CompanyStaffMember> $keyStaff Key staff members
     * @param list<CompanyKnownFor> $knownFor Known-for titles
     * @param list<CompanyAffiliation> $affiliations Company affiliations
     */
    public function __construct(
        public readonly ?string $id,
        public readonly ?string $name,
        public readonly ?string $country,
        public readonly ?CompanyMeterRanking $meterRanking,
        public readonly array $type,
        public readonly array $keyStaff,
        public readonly array $knownFor,
        public readonly array $affiliations
    ) {
    }

    /**
     * Hydrate a CompanyProfile DTO from the legacy associative array shape.
     *
     * @param CompanyInfoResult $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $keyStaff = [];
        foreach ($data['keyStaff'] as $staff) {
            $keyStaff[] = CompanyStaffMember::fromArray($staff);
        }

        $knownFor = [];
        foreach ($data['knownFor'] as $title) {
            $knownFor[] = CompanyKnownFor::fromArray($title);
        }

        $affiliations = [];
        foreach ($data['affiliations'] as $affiliation) {
            $affiliations[] = CompanyAffiliation::fromArray($affiliation);
        }

        return new self(
            $data['id'],
            $data['name'],
            $data['country'],
            $data['meterRanking'] !== null ? CompanyMeterRanking::fromArray($data['meterRanking']) : null,
            $data['type'],
            $keyStaff,
            $knownFor,
            $affiliations
        );
    }

    /**
     * Convert this DTO back to the legacy associative array shape.
     *
     * @return CompanyInfoResult
     */
    public function toArray(): array
    {
        $keyStaff = [];
        foreach ($this->keyStaff as $staff) {
            $keyStaff[] = $staff->toArray();
        }

        $knownFor = [];
        foreach ($this->knownFor as $title) {
            $knownFor[] = $title->toArray();
        }

        $affiliations = [];
        foreach ($this->affiliations as $affiliation) {
            $affiliations[] = $affiliation->toArray();
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'country' => $this->country,
            'meterRanking' => $this->meterRanking?->toArray(),
            'type' => $this->type,
            'keyStaff' => $keyStaff,
            'knownFor' => $knownFor,
            'affiliations' => $affiliations,
        ];
    }
}
