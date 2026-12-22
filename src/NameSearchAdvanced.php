<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Imdb\Image;

/**
 * Name Search Advanced Class for advanced searches
 */
class NameSearchAdvanced extends MdbBase
{
    protected Image $imageFunctions;
    protected int $newImageWidth;
    protected int $newImageHeight;

    /**
     * @param Config|null $config OPTIONAL override default config
     * @param LoggerInterface|null $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param CacheInterface|null $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->imageFunctions = new Image();
        $this->newImageWidth = $this->config->nameSearchAdvancedThumbnailWidth;
        $this->newImageHeight = $this->config->nameSearchAdvancedThumbnailHeight;
    }

    /**
     * Advanced Name Search
     *
     * @param string $searchTerm input searchTerm to search with specific name
     *
     * @param string $birthDay like (month-day iso) "--11-19" or "11-19" (both are supported)
     *
     * @param string $birthDateRangeStart start date (iso date string) ("1975-01-01")
     * @param string $birthDateRangeEnd end date (iso date string) ("1995-01-01")
     * if both dates are provided searches within the date span ("1950-01-01" - "1980-01-01")
     *
     * @param string $deathDateRangeStart start date (iso date string) ("1975-01-01")
     * @param string  $deathDateRangeEnd end date (iso date string) ("1995-01-01")
     * if both dates are provided searches within the date span ("1950-01-01" - "1980-01-01")
     *
     * @param string $birthPlace input searchTerm to search names with specific birth places
     *
     * @return array{
     *     totalFoundResults: int,
     *     names: list<array{
     *         imdbid: string,
     *         name: string,
     *         bio: string,
     *         professions: list<string>,
     *         knownFor: list<array{
     *             titleId: string,
     *             title: string,
     *             year: int,
     *             endYear: int|null
     *         }>,
     *         imgUrl: string|null
     *     }>
     * }|array{}
     */
    public function advancedNameSearch(
        string $searchTerm = '',
        string $birthDay = '',
        string $birthDateRangeStart = '',
        string $birthDateRangeEnd = '',
        string $deathDateRangeStart = '',
        string $deathDateRangeEnd = '',
        string $birthPlace = ''
    ): array {

        $results = array();
        $names = array();
        $constraints = $this->buildConstraints(
            $searchTerm,
            $birthDay,
            $birthDateRangeStart,
            $birthDateRangeEnd,
            $deathDateRangeStart,
            $deathDateRangeEnd,
            $birthPlace
        );
        if ($constraints === '') {
            return $results;
        }

        $amount = $this->config->nameSearchAdvancedAmount;
        $sortBy = $this->config->nameSortBy;
        $sortOrder = $this->config->nameSortOrder;

        $query = <<<EOF
query AdvancedNameSearch {
  advancedNameSearch(
    first: $amount, sort: {sortBy: $sortBy sortOrder: $sortOrder}
    constraints: $constraints
  ) {
    total
    edges {
      node{
        name {
          id
          nameText {
            text
          }
          primaryProfessions {
            category {
              text
            }
          }
          bio {
            text {
              plainText
            }
          }
          knownFor(first: 1) {
            edges {
              node {
                credit {
                  title {
                    id
                    titleText {
                      text
                    }
                    releaseYear {
                      year
                      endYear
                    }
                  }
                }
              }
            }
          }
          primaryImage {
            url
            width
            height
          }
        }
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "AdvancedNameSearch");
        if (!isset($data->advancedNameSearch)) {
            return $results;
        }
        if (
            isset($data->advancedNameSearch->edges) &&
            is_array($data->advancedNameSearch->edges) &&
            count($data->advancedNameSearch->edges) > 0
        ) {
            foreach ($data->advancedNameSearch->edges as $edge) {
                // professions
                $professions = array();
                if (isset($edge->node->name->primaryProfessions) && is_array($edge->node->name->primaryProfessions)) {
                    foreach ($edge->node->name->primaryProfessions as $profession) {
                        if (isset($profession->category->text) && $profession->category->text !== '') {
                            $professions[] = $profession->category->text;
                        }
                    }
                }

                // knownFor
                $knownFor = array();
                if (isset($edge->node->name->knownFor->edges) && is_array($edge->node->name->knownFor->edges)) {
                    foreach ($edge->node->name->knownFor->edges as $known) {
                        $rawTitleId = $known->node->credit->title->id ?? null;
                        $knownFor[] = array(
                            'titleId' => is_string($rawTitleId) ?
                                            str_replace('tt', '', $rawTitleId) : '',
                            'title' => isset($known->node->credit->title->titleText->text) ?
                                            $known->node->credit->title->titleText->text : null,
                            'year' => isset($known->node->credit->title->releaseYear->year) ?
                                            $known->node->credit->title->releaseYear->year : null,
                            'endYear' => isset($known->node->credit->title->releaseYear->endYear) ?
                                            $known->node->credit->title->releaseYear->endYear : null
                        );
                    }
                }

                // image url
                $imgUrl = null;
                if (isset($edge->node->name->primaryImage->url, $edge->node->name->primaryImage->width, $edge->node->name->primaryImage->height) && is_string($edge->node->name->primaryImage->url) && $edge->node->name->primaryImage->url !== '') {
                    $fullImageWidth = $edge->node->name->primaryImage->width;
                    $fullImageHeight = $edge->node->name->primaryImage->height;
                    $img = str_replace('.jpg', '', $edge->node->name->primaryImage->url);
                    $parameter = $this->imageFunctions->resultParameter($fullImageWidth, $fullImageHeight, $this->newImageWidth, $this->newImageHeight);
                    $imgUrl = $img . $parameter;
                }

                // Found names
                $rawNameId = $edge->node->name->id ?? null;
                $names[] = array(
                    'imdbid' => is_string($rawNameId) ?
                                    str_replace('nm', '', $rawNameId) : '',
                    'name' => isset($edge->node->name->nameText->text) ?
                                    $edge->node->name->nameText->text : null,
                    'bio' => isset($edge->node->name->bio->text->plainText) ?
                                $edge->node->name->bio->text->plainText : null,
                    'professions' => $professions,
                    'knownFor' => $knownFor,
                    'imgUrl' => $imgUrl
                );
            }
        }
        if ($names !== []) {
            $results = array(
                'totalFoundResults' => isset($data->advancedNameSearch->total) ?
                                             $data->advancedNameSearch->total : null,
                'names' => $names
            );
        }
        return $results;
    }

    #========================================================[ Helper functions]===

    /**
     * Check input parameters and build constraints
     * @param string $searchTerm
     * @param string $birthDay
     * @param string $birthDateRangeStart
     * @param string $birthDateRangeEnd
     * @param string $deathDateRangeStart
     * @param string $deathDateRangeEnd
     * @param string $birthPlace
     * @return string|false constraints or false
     */
    private function buildConstraints(
        string $searchTerm,
        string $birthDay,
        string $birthDateRangeStart,
        string $birthDateRangeEnd,
        string $deathDateRangeStart,
        string $deathDateRangeEnd,
        string $birthPlace
    ): string|bool {
        $constraint = '{';

        // Name search input
        if (trim($searchTerm) !== '') {
            $constraint .= 'nameTextConstraint: {searchTerm: "' . $searchTerm . '"}';
        }

        // Birth Date Range and BirthDay
        $birthDateRange = $this->checkBirthDates($birthDateRangeStart, $birthDateRangeEnd, $birthDay);
        if ($birthDateRange !== false) {
            $constraint .= $birthDateRange;
        }

        // Death Date Range
        $deathDateRange = $this->checkDeathDates($deathDateRangeStart, $deathDateRangeEnd);
        if ($deathDateRange !== false) {
            $constraint .= $deathDateRange;
        }

        // Birth Place
        if (trim($birthPlace) !== '') {
            $constraint .= ' birthPlaceConstraint: {birthPlace: "' . $birthPlace . '"}';
        }

        if ($constraint === '{') {
            return false;
        }

        // Adult constraint included
        $constraint .= 'explicitContentConstraint: {explicitContentFilter: INCLUDE_ADULT}';

        // end constraints
        $constraint .= '}';

        return $constraint;
    }

    /**
     * Check if provided date is valid
     * @param string $date input date
     * @return bool
     */
    private function validateDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * Check if input birthday is not empty and valid
     * @param string $birthDate iso date string ('--04-24')
     * @return bool|string
     */
    private function checkBirthDay(string $birthDate): string|bool
    {
        $parts = explode('-', $birthDate);
        if (count($parts) === 4) {
            return '--' . $parts[2] . '-' . $parts[3];
        } elseif (count($parts) === 2) {
            return '--' . $parts[0] . '-' . $parts[1];
        } else {
            return false;
        }
    }

    /**
     * Check if input birth dates not empty and valid
     * @param string $startDate (searches between startDate and present date) iso date string ('1975-01-01')
     * @param string $endDate (searches between endDate and earlier) iso date string ('1975-01-01')
     * @param string $birthDay input birhtday string like "--10-19" or "10-19"
     * @return string|false constraints or false
     */
    private function checkBirthDates(string $startDate, string $endDate, string $birthDay): string|bool
    {
        if ($birthDay !== '' || $startDate !== '' || $endDate !== '') {
            $constraint = 'birthDateConstraint: {';
            if ($startDate !== '' && $endDate !== '') {
                if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                    $constraint .= 'birthDateRange: {start:"' . $startDate . '"end:"' . $endDate . '"}';

                    //birthday?
                    if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                        $constraint .= 'birthday:"' . $birthDay . '"}';
                    } else {
                        $constraint .= '}';
                    }
                } else {
                    return false;
                }
            } else {
                if ($startDate !== '' && $this->validateDate($startDate) !== false) {
                    $constraint .= 'birthDateRange: {start:"' . $startDate . '"}';

                    //birthday?
                    if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                        $constraint .= 'birthday:"' . $birthDay . '"}';
                    } else {
                        $constraint .= '}';
                    }
                } else {
                    if ($this->validateDate($endDate) !== false) {
                        $constraint .= 'birthDateRange: {end:"' . $endDate . '"}';
                    }
                    // birthday only
                    if ($birthDay !== '' && $this->checkBirthDay($birthDay) !== false) {
                        $constraint .= 'birthday:"' . $birthDay . '"}';
                    } else {
                        return false;
                    }
                }
            }
            return $constraint;
        } else {
            return false;
        }
    }

    /**
     * Check if input death dates not empty and valid
     * @param string $startDate (searches between startDate and present date) iso date string ('1975-01-01')
     * @param string $endDate (searches between endDate and earlier) iso date string ('1975-01-01')
     * @return string|false constraints or false
     */
    private function checkDeathDates(string $startDate, string $endDate): string|bool
    {
        if ($startDate !== '' || $endDate !== '') {
            $constraint = 'deathDateConstraint: {';
            if ($startDate !== '' && $endDate !== '') {
                if ($this->validateDate($startDate) !== false && $this->validateDate($endDate) !== false) {
                    $constraint .= 'deathDateRange: {start:"' . $startDate . '"end:"' . $endDate . '"}}';
                } else {
                    return false;
                }
            } else {
                if ($startDate !== '' && $this->validateDate($startDate) !== false) {
                    $constraint .= 'deathDateRange: {start:"' . $startDate . '"}}';
                } else {
                    if ($this->validateDate($endDate) !== false) {
                        $constraint .= 'deathDateRange: {end:"' . $endDate . '"}}';
                    } else {
                        return false;
                    }
                }
            }
            return $constraint;
        } else {
            return false;
        }
    }
}
