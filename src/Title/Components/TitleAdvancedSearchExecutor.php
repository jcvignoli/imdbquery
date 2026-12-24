<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Advanced title search executor component.
 *
 * @see \Imdb\TitleSearchAdvanced
 */
final class TitleAdvancedSearchExecutor
{
    /**
     * @param GraphQL $graphql GraphQL client
     * @param Config $config Library configuration
     * @param Image $imageFunctions Image URL helper
     * @param TitleSearchConstraints $constraints Constraints builder component
     * @param int $newImageWidth Configured thumbnail width
     * @param int $newImageHeight Configured thumbnail height
     */
    public function __construct(
        protected readonly GraphQL $graphql,
        protected readonly Config $config,
        protected readonly Image $imageFunctions,
        protected readonly TitleSearchConstraints $constraints,
        protected readonly int $newImageWidth,
        protected readonly int $newImageHeight
    ) {
    }

    /**
     * Execute advanced search IMDb on genres, titleTypes, creditId, startDate, endDate, countryId, languageId, keywords, and companyId.
     *
     * @param string $searchTerm Input searchTerm to search for specific titleText
     * @param string $genres Comma-separated genres (Horror,Action etc)
     * @param string $types Comma-separated types (movie,tvSeries etc)
     * @param string $creditId Name ID without 'nm' prefix
     * @param string $startDate ISO start date ("1975-01-01")
     * @param string $endDate ISO end date ("1975-01-01")
     * @param string $countryId Comma-separated ISO 3166 country codes
     * @param string $languageId Comma-separated ISO 639 language codes
     * @param string $keywords Comma-separated keywords
     * @param string $companyId Company ID without 'co' prefix
     * @return array{totalFoundResults: ?int, titles: array<int, array{imdbid: ?string, originalTitle: ?string, title: ?string, year: string, movietype: ?string, runtime: ?int, rating: ?float, voteCount: ?int, metacritic: ?int, plot: ?string, imgUrl: ?string}>}
     */
    public function advancedSearch(
        string $searchTerm = '',
        string $genres = '',
        string $types = '',
        string $creditId = '',
        string $startDate = '',
        string $endDate = '',
        string $countryId = '',
        string $languageId = '',
        string $keywords = '',
        string $companyId = ''
    ): array {
        $results = [
            'totalFoundResults' => null,
            'titles' => [],
        ];
        $titles = [];
        $constraints = $this->constraints->build(
            $searchTerm,
            $genres,
            $types,
            $creditId,
            $startDate,
            $endDate,
            $countryId,
            $languageId,
            $keywords,
            $companyId
        );
        if ($constraints === false) {
            return $results;
        }

        $amount = $this->config->titleSearchAdvancedAmount;
        $sortBy = $this->config->sortBy;
        $sortOrder = $this->config->sortOrder;

        $query = TitleQueries::buildAdvancedSearchQuery(
            $amount,
            $sortBy,
            $sortOrder,
            $constraints
        );
        $data = $this->graphql->query($query, "advancedSearch");
        if (!isset($data->advancedTitleSearch)) {
            return $results;
        }

        if (
            isset($data->advancedTitleSearch->edges) &&
            is_array($data->advancedTitleSearch->edges) &&
            count($data->advancedTitleSearch->edges) > 0
        ) {
            foreach ($data->advancedTitleSearch->edges as $edge) {
                $yearRange = '';
                if (isset($edge->node->title->releaseYear->year)) {
                    $yearRange .= (string) $edge->node->title->releaseYear->year;
                    if (isset($edge->node->title->releaseYear->endYear)) {
                        $yearRange .= '-' . $edge->node->title->releaseYear->endYear;
                    }
                }

                $imgUrl = null;
                if (
                    isset($edge->node->title->primaryImage->url) &&
                    is_string($edge->node->title->primaryImage->url) &&
                    $edge->node->title->primaryImage->url !== '' &&
                    isset($edge->node->title->primaryImage->width, $edge->node->title->primaryImage->height)
                ) {
                    $fullImageWidth = (int) $edge->node->title->primaryImage->width;
                    $fullImageHeight = (int) $edge->node->title->primaryImage->height;
                    $img = str_replace('.jpg', '', $edge->node->title->primaryImage->url);
                    $parameter = $this->imageFunctions->resultParameter(
                        $fullImageWidth,
                        $fullImageHeight,
                        $this->newImageWidth,
                        $this->newImageHeight
                    );
                    $imgUrl = $img . $parameter;
                }

                $imdbid = isset($edge->node->title->id) && is_string($edge->node->title->id)
                    ? TitleHydrator::cleanId($edge->node->title->id, 'tt')
                    : null;

                $originalTitle = isset($edge->node->title->originalTitleText->text)
                    && is_string($edge->node->title->originalTitleText->text)
                    ? $edge->node->title->originalTitleText->text
                    : null;

                $title = isset($edge->node->title->titleText->text)
                    && is_string($edge->node->title->titleText->text)
                    ? $edge->node->title->titleText->text
                    : null;

                $movietype = isset($edge->node->title->titleType->text)
                    && is_string($edge->node->title->titleType->text)
                    ? $edge->node->title->titleType->text
                    : null;

                $runtime = isset($edge->node->title->runtime->seconds)
                    ? (int) $edge->node->title->runtime->seconds
                    : null;

                $rating = isset($edge->node->title->ratingsSummary->aggregateRating)
                    ? (float) $edge->node->title->ratingsSummary->aggregateRating
                    : null;

                $voteCount = isset($edge->node->title->ratingsSummary->voteCount)
                    ? (int) $edge->node->title->ratingsSummary->voteCount
                    : null;

                $metacritic = isset($edge->node->title->metacritic->metascore->score)
                    ? (int) $edge->node->title->metacritic->metascore->score
                    : null;

                $plot = isset($edge->node->title->plot->plotText->plainText)
                    && is_string($edge->node->title->plot->plotText->plainText)
                    ? $edge->node->title->plot->plotText->plainText
                    : null;

                $titles[] = [
                    'imdbid' => $imdbid,
                    'originalTitle' => $originalTitle,
                    'title' => $title,
                    'year' => $yearRange,
                    'movietype' => $movietype,
                    'runtime' => $runtime,
                    'rating' => $rating,
                    'voteCount' => $voteCount,
                    'metacritic' => $metacritic,
                    'plot' => $plot,
                    'imgUrl' => $imgUrl,
                ];
            }
        }

        $totalFound = isset($data->advancedTitleSearch->total)
            ? (int) $data->advancedTitleSearch->total
            : null;

        return [
            'totalFoundResults' => $totalFound,
            'titles' => $titles,
        ];
    }
}
