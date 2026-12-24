<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

/**
 * Constraint builder and validator for TitleSearchAdvanced GraphQL queries.
 *
 * @see \Imdb\TitleSearchAdvanced
 */
final class TitleSearchConstraints
{
    /**
     * Check input parameters and build GraphQL constraints object string.
     *
     * @param string|null $searchTerm Search term for titleText
     * @param string|null $genres Comma-separated genres
     * @param string|null $types Comma-separated title types
     * @param string|null $creditId Name ID without 'nm' prefix
     * @param string|null $startDate ISO start date ('1975-01-01')
     * @param string|null $endDate ISO end date ('1975-01-01')
     * @param string|null $countryId Comma-separated ISO 3166 country codes
     * @param string|null $languageId Comma-separated ISO 639 language codes
     * @param string|null $keywords Comma-separated keywords
     * @param string|null $companyId Company ID without 'co' prefix
     * @return string|false GraphQL constraints literal or false when no valid constraint is set
     */
    public function build(
        ?string $searchTerm,
        ?string $genres,
        ?string $types,
        ?string $creditId,
        ?string $startDate,
        ?string $endDate,
        ?string $countryId,
        ?string $languageId,
        ?string $keywords,
        ?string $companyId
    ): string|false {
        $constraint = '{';

        if ($searchTerm !== null && strlen(trim($searchTerm)) > 0) {
            $constraint .= 'titleTextConstraint:{searchTerm:"' . $searchTerm . '"}';
        }

        $checkedGenres = $this->checkItems($genres);
        if (is_string($checkedGenres) && strlen($checkedGenres) > 0) {
            $constraint .= 'genreConstraint:{allGenreIds:["' . $checkedGenres . '"]}';
        }

        $checkedTypes = $this->checkItems($types);
        if (is_string($checkedTypes) && strlen($checkedTypes) > 0) {
            $constraint .= 'titleTypeConstraint:{anyTitleTypeIds:["' . $checkedTypes . '"]}';
        }

        if ($creditId !== null && $creditId !== '') {
            $creditId = "nm$creditId";
        }
        $checkedCreditId = $this->checkItems($creditId);
        if (is_string($checkedCreditId) && strlen($checkedCreditId) > 0) {
            $constraint .= 'creditedNameConstraint:{anyNameIds:["' . $checkedCreditId . '"]}';
        }

        $dateRange = $this->checkDates($startDate, $endDate);
        if (is_string($dateRange) && strlen($dateRange) > 0) {
            $constraint .= $dateRange;
        }

        $checkedCountryId = $this->checkItems($countryId);
        if (is_string($checkedCountryId) && strlen($checkedCountryId) > 0) {
            $constraint .= 'originCountryConstraint:{anyCountries:["' . $checkedCountryId . '"]}';
        }

        $checkedLanguageId = $this->checkItems($languageId);
        if (is_string($checkedLanguageId) && strlen($checkedLanguageId) > 0) {
            $constraint .= 'languageConstraint:{anyLanguages:["' . $checkedLanguageId . '"]}';
        }

        $checkedKeywords = $this->checkItems($keywords);
        if (is_string($checkedKeywords) && strlen($checkedKeywords) > 0) {
            $constraint .= 'keywordConstraint:{anyKeywords:["' . $checkedKeywords . '"]}';
        }

        if ($companyId !== null && $companyId !== '') {
            $companyId = "co$companyId";
        }
        $checkedCompanyId = $this->checkItems($companyId);
        if (is_string($checkedCompanyId) && strlen($checkedCompanyId) > 0) {
            $constraint .= 'creditedCompanyConstraint:{anyCompanyIds:["' . $checkedCompanyId . '"]}';
        }

        if ($constraint === '{') {
            return false;
        }

        $constraint .= 'explicitContentConstraint:{explicitContentFilter:INCLUDE_ADULT}';
        $constraint .= '}';

        return $constraint;
    }

    /**
     * Check if there is at least one, possibly more comma-separated input items.
     *
     * @param string|null $items Input string
     * @return string|false Joined quoted items or false if empty
     */
    private function checkItems(?string $items): string|false
    {
        if (!is_string($items) || strlen($items) === 0 || trim($items) === '') {
            return false;
        }
        $parts = array_map('trim', explode(',', $items));
        return implode('","', $parts);
    }

    /**
     * Check if provided date is valid Y-m-d format.
     *
     * @param string|null $date Input date
     * @return bool
     */
    private function validateDate(?string $date): bool
    {
        if (!is_string($date) || strlen($date) === 0) {
            return false;
        }
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * Check if input dates are non-empty and valid, returning GraphQL releaseDateConstraint.
     *
     * @param string|null $startDate ISO start date
     * @param string|null $endDate ISO end date
     * @return string|false
     */
    private function checkDates(?string $startDate, ?string $endDate): string|false
    {
        if (($startDate !== null && $startDate !== '') || ($endDate !== null && $endDate !== '')) {
            $constraint = 'releaseDateConstraint:{';
            if ($startDate !== null && $startDate !== '' && $endDate !== null && $endDate !== '') {
                if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                    $constraint .= 'releaseDateRange:{start:"' . $startDate . '"end:"' . $endDate . '"}}';
                } else {
                    return false;
                }
            } elseif ($startDate !== null && $startDate !== '' && $this->validateDate($startDate) !== false) {
                $constraint .= 'releaseDateRange:{start:"' . $startDate . '"}}';
            } elseif ($endDate !== null && $endDate !== '' && $this->validateDate($endDate) !== false) {
                $constraint .= 'releaseDateRange:{end:"' . $endDate . '"}}';
            } else {
                return false;
            }
            return $constraint;
        }
        return false;
    }
}
