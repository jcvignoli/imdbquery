<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name\Components;

use DateTime;

/**
 * Builds and validates GraphQL constraint strings for NameSearchAdvanced.
 *
 * @see \Imdb\NameSearchAdvanced
 */
final class NameSearchConstraints
{
    /**
     * Check input parameters and build constraints.
     *
     * @param string $searchTerm Search term for person name
     * @param string $birthDay Month-day ISO string (e.g. '--11-19' or '11-19')
     * @param string $birthDateRangeStart Start ISO date (e.g. '1975-01-01')
     * @param string $birthDateRangeEnd End ISO date (e.g. '1995-01-01')
     * @param string $deathDateRangeStart Start ISO date (e.g. '1975-01-01')
     * @param string $deathDateRangeEnd End ISO date (e.g. '1995-01-01')
     * @param string $birthPlace Search term for birth place
     * @return string Constraints string or empty string if no valid constraints are supplied
     */
    public function build(
        string $searchTerm,
        string $birthDay,
        string $birthDateRangeStart,
        string $birthDateRangeEnd,
        string $deathDateRangeStart,
        string $deathDateRangeEnd,
        string $birthPlace
    ): string {
        $constraint = '{';

        if (trim($searchTerm) !== '') {
            $constraint .= 'nameTextConstraint: {searchTerm: "' . $searchTerm . '"}';
        }

        $birthDateRange = $this->checkBirthDates($birthDateRangeStart, $birthDateRangeEnd, $birthDay);
        if ($birthDateRange !== false) {
            $constraint .= $birthDateRange;
        }

        $deathDateRange = $this->checkDeathDates($deathDateRangeStart, $deathDateRangeEnd);
        if ($deathDateRange !== false) {
            $constraint .= $deathDateRange;
        }

        if (trim($birthPlace) !== '') {
            $constraint .= ' birthPlaceConstraint: {birthPlace: "' . $birthPlace . '"}';
        }

        if ($constraint === '{') {
            return '';
        }

        $constraint .= 'explicitContentConstraint: {explicitContentFilter: INCLUDE_ADULT}';
        $constraint .= '}';

        return $constraint;
    }

    /**
     * Check if provided date is valid Y-m-d format.
     *
     * @param string $date Input date
     * @return bool
     */
    public function validateDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * Check if input birthday is not empty and valid.
     *
     * @param string $birthDate ISO date string ('--04-24' or '04-24')
     * @return string|false Normalized '--MM-DD' or false
     */
    public function checkBirthDay(string $birthDate): string|bool
    {
        $parts = explode('-', $birthDate);
        if (count($parts) === 4) {
            return '--' . $parts[2] . '-' . $parts[3];
        }
        if (count($parts) === 2) {
            return '--' . $parts[0] . '-' . $parts[1];
        }
        return false;
    }

    /**
     * Check if input birth dates are not empty and valid.
     *
     * @param string $startDate Start ISO date string ('1975-01-01')
     * @param string $endDate End ISO date string ('1975-01-01')
     * @param string $birthDay Birthday string like '--10-19' or '10-19'
     * @return string|false Constraints fragment or false
     */
    public function checkBirthDates(string $startDate, string $endDate, string $birthDay): string|bool
    {
        if ($birthDay === '' && $startDate === '' && $endDate === '') {
            return false;
        }

        $constraint = 'birthDateConstraint: {';
        if ($startDate !== '' && $endDate !== '') {
            if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                $constraint .= 'birthDateRange: {start:"' . $startDate . '"end:"' . $endDate . '"}';
                if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                    $constraint .= 'birthday:"' . $birthDay . '"}';
                } else {
                    $constraint .= '}';
                }
            } else {
                return false;
            }
        } elseif ($startDate !== '' && $this->validateDate($startDate) !== false) {
            $constraint .= 'birthDateRange: {start:"' . $startDate . '"}';
            if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                $constraint .= 'birthday:"' . $birthDay . '"}';
            } else {
                $constraint .= '}';
            }
        } else {
            if ($this->validateDate($endDate) !== false) {
                $constraint .= 'birthDateRange: {end:"' . $endDate . '"}';
            }
            if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                $constraint .= 'birthday:"' . $birthDay . '"}';
            } else {
                return false;
            }
        }

        return $constraint;
    }

    /**
     * Check if input death dates are not empty and valid.
     *
     * @param string $startDate Start ISO date string ('1975-01-01')
     * @param string $endDate End ISO date string ('1975-01-01')
     * @return string|false Constraints fragment or false
     */
    public function checkDeathDates(string $startDate, string $endDate): string|bool
    {
        if ($startDate === '' && $endDate === '') {
            return false;
        }

        $constraint = 'deathDateConstraint: {';
        if ($startDate !== '' && $endDate !== '') {
            if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                $constraint .= 'deathDateRange: {start:"' . $startDate . '"end:"' . $endDate . '"}}';
            } else {
                return false;
            }
        } elseif ($startDate !== '' && $this->validateDate($startDate) !== false) {
            $constraint .= 'deathDateRange: {start:"' . $startDate . '"}}';
        } elseif ($this->validateDate($endDate) !== false) {
            $constraint .= 'deathDateRange: {end:"' . $endDate . '"}}';
        } else {
            return false;
        }

        return $constraint;
    }
}
