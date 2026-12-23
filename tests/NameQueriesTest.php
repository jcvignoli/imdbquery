<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Name\NameQueries;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Regression tests for NameQueries constants and dynamic builders.
 *
 * Ensures GraphQL query strings preserve exact variable placeholders ($id, $after)
 * and non-empty fragments.
 *
 * @see \Imdb\Name\NameQueries
 */
class NameQueriesTest extends TestCase
{
    /**
     * Verify every constant in NameQueries is a non-empty string.
     *
     * @return void
     */
    public function testAllQueryConstantsAreNonEmptyStrings(): void
    {
        $reflection = new ReflectionClass(NameQueries::class);
        $constants = $reflection->getConstants();

        $this->assertCount(27, $constants);

        foreach ($constants as $name => $value) {
            $this->assertIsString($value, "Constant {$name} must be a string");
            $this->assertNotSame('', trim($value), "Constant {$name} must not be empty");
        }
    }

    /**
     * Verify dynamic query builders preserve GraphQL $id/$after variables and expected structure.
     *
     * @return void
     */
    public function testDynamicQueryBuildersPreserveGraphQlVariablesAndStructure(): void
    {
        $mainPhotoQuery = NameQueries::getMainPhotoQuery(6);
        $this->assertStringContainsString('query MainPhoto($id: ID!)', $mainPhotoQuery);
        $this->assertStringContainsString('images(first: 6)', $mainPhotoQuery);

        $pubFragment = NameQueries::getPubOtherListingFragment('PublicityArticle');
        $this->assertStringContainsString('... on PublicityArticle', $pubFragment);

        $salariesQuery = NameQueries::buildGraphQlAllQuery(
            'Salaries',
            'titleSalaries',
            NameQueries::FRAGMENT_SALARY
        );
        $this->assertStringContainsString('query Salaries($id: ID!, $after: ID)', $salariesQuery);
        $this->assertStringContainsString('titleSalaries(first: 9999, after: $after)', $salariesQuery);

        $searchQuery = NameQueries::buildNameSearchQuery(10, 'Keanu Reeves');
        $this->assertStringContainsString('query Search', $searchQuery);
        $this->assertStringContainsString('searchTerm: "Keanu Reeves"', $searchQuery);
        $this->assertStringContainsString('type: NAME', $searchQuery);

        $advancedQuery = NameQueries::buildAdvancedNameSearchQuery(
            10,
            'POPULARITY',
            'ASC',
            '{nameTextConstraint: {searchTerm: "Keanu"}}'
        );
        $this->assertStringContainsString('query AdvancedNameSearch', $advancedQuery);
        $this->assertStringContainsString('advancedNameSearch(', $advancedQuery);
        $this->assertStringContainsString('sortBy: POPULARITY sortOrder: ASC', $advancedQuery);
    }
}
