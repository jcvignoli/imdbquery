<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Name;

use DateTimeImmutable;
use Imdb\Image;
use stdClass;

/**
 * Shared pure hydration and normalization helpers for Name and NameSearch components.
 *
 * @see \Imdb\Name
 * @phpstan-import-type AwardsShort from \Imdb\Name
 * @phpstan-import-type AwardsWins from \Imdb\Name
 * @phpstan-import-type BirthDateDef from \Imdb\Name
 * @phpstan-import-type DateDef from \Imdb\Name
 * @phpstan-import-type DeathDateDef from \Imdb\Name
 * @phpstan-import-type ExtSitesDef from \Imdb\Name
 * @phpstan-import-type HeightDef from \Imdb\Name
 * @phpstan-import-type PublicityDef from \Imdb\Name
 * @phpstan-import-type RankDef from \Imdb\Name
 * @phpstan-import-type RelativeDef from \Imdb\Name
 * @phpstan-import-type SalaryDef from \Imdb\Name
 * @phpstan-import-type SimpleDateDef from \Imdb\Name
 * @phpstan-import-type SpouseDef from \Imdb\Name
 */
final class NameHydrator
{
    /**
     * Strip an IMDb ID prefix (such as 'nm' or 'tt') and return a string (empty string if missing).
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to strip
     * @return string Normalized ID
     */
    public static function stripPrefix(mixed $rawId, string $prefix): string
    {
        return is_string($rawId) ? str_replace($prefix, '', $rawId) : '';
    }

    /**
     * Strip an IMDb ID prefix (such as 'nm' or 'tt') or return null if not a string.
     *
     * @param mixed $rawId Raw IMDb identifier
     * @param string $prefix Prefix to strip
     * @return string|null Normalized ID or null
     */
    public static function stripPrefixOrNull(mixed $rawId, string $prefix): ?string
    {
        return is_string($rawId) ? str_replace($prefix, '', $rawId) : null;
    }

    /**
     * Format an integer month (1..12) to its full English month name.
     *
     * @param mixed $monthInt Month number
     * @return string|null Full month name or null
     */
    public static function formatMonthName(mixed $monthInt): ?string
    {
        if (!is_int($monthInt) || $monthInt <= 0) {
            return null;
        }
        $dateObj = DateTimeImmutable::createFromFormat('!m', (string) $monthInt);
        if ($dateObj !== false) {
            return $dateObj->format('F');
        }
        return null;
    }

    /**
     * Extract day/month/mon/year components from a GraphQL dateComponents object.
     *
     * @param mixed $dateComponents GraphQL dateComponents object
     * @phpstan-return DateDef
     */
    public static function extractDateComponents(mixed $dateComponents): array
    {
        $monthInt = is_object($dateComponents) && isset($dateComponents->month) && is_int($dateComponents->month) ?
            $dateComponents->month : null;

        return array(
            'day' => is_object($dateComponents) && isset($dateComponents->day) && is_int($dateComponents->day) ?
                $dateComponents->day : null,
            'month' => self::formatMonthName($monthInt),
            'mon' => $monthInt,
            'year' => is_object($dateComponents) && isset($dateComponents->year) && is_int($dateComponents->year) ?
                $dateComponents->year : null
        );
    }

    /**
     * Extract day/month/year integers from a GraphQL date object.
     *
     * @param mixed $dateObj GraphQL date object
     * @phpstan-return SimpleDateDef
     */
    public static function extractSimpleDate(mixed $dateObj): array
    {
        return array(
            'day' => is_object($dateObj) && isset($dateObj->day) && is_int($dateObj->day) ? $dateObj->day : null,
            'month' => is_object($dateObj) && isset($dateObj->month) && is_int($dateObj->month) ? $dateObj->month : null,
            'year' => is_object($dateObj) && isset($dateObj->year) && is_int($dateObj->year) ? $dateObj->year : null
        );
    }

    /**
     * Convert a snake_case or delimited category ID into camelCase.
     *
     * @param mixed $rawCategoryId Raw category ID
     * @param string $separator Delimiter used in the category ID
     * @return string Normalized camelCase category key
     */
    public static function camelCaseCategory(mixed $rawCategoryId, string $separator = '_'): string
    {
        $catId = is_string($rawCategoryId) && $rawCategoryId !== '' ? $rawCategoryId : 'unknown';
        if ($separator === '') {
            return lcfirst($catId);
        }
        $catIdSplit = explode($separator, $catId);
        $categoryId = '';
        foreach ($catIdSplit as $catIdItem) {
            $categoryId .= ucwords($catIdItem);
        }
        return lcfirst($categoryId);
    }

    /**
     * Build a resized thumbnail URL from an image node with url, width, and height.
     *
     * @param mixed $imageNode GraphQL image node
     * @param Image $imageFunctions Image URL helper
     * @param int $width Target width
     * @param int $height Target height
     * @return string|null Resized image URL or null
     */
    public static function buildThumbnailUrl(
        mixed $imageNode,
        Image $imageFunctions,
        int $width,
        int $height
    ): ?string {
        if (
            !is_object($imageNode) ||
            !isset($imageNode->url, $imageNode->width, $imageNode->height) ||
            !is_string($imageNode->url) ||
            $imageNode->url === ''
        ) {
            return null;
        }
        $img = str_replace('.jpg', '', $imageNode->url);
        $parameter = $imageFunctions->resultParameter(
            $imageNode->width,
            $imageNode->height,
            $width,
            $height
        );
        return $img . $parameter;
    }

    /**
     * Build both full (1000px) and thumbnail image URLs from a primaryImage object.
     *
     * @param mixed $primaryImage GraphQL primaryImage node
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{full: string|null, thumb: string|null}
     */
    public static function buildFullAndThumbImageUrls(
        mixed $primaryImage,
        Image $imageFunctions,
        int $thumbWidth = 140,
        int $thumbHeight = 207
    ): array {
        $fullUrl = null;
        $thumbUrl = null;
        if (
            is_object($primaryImage) &&
            isset($primaryImage->url) &&
            is_string($primaryImage->url) &&
            $primaryImage->url !== ''
        ) {
            $img = str_replace('.jpg', '', $primaryImage->url);
            $fullUrl = $img . 'QL100_UX1000_.jpg';
            if (isset($primaryImage->width, $primaryImage->height)) {
                $parameter = $imageFunctions->resultParameter(
                    $primaryImage->width,
                    $primaryImage->height,
                    $thumbWidth,
                    $thumbHeight
                );
                $thumbUrl = $img . $parameter;
            }
        }

        return array(
            'full' => $fullUrl,
            'thumb' => $thumbUrl
        );
    }

    /**
     * Hydrate birth date and location from a GraphQL Name object.
     *
     * @param mixed $nameNode GraphQL name object
     * @phpstan-return BirthDateDef
     */
    public static function hydrateBorn(mixed $nameNode): array
    {
        $date = self::extractDateComponents(is_object($nameNode) ? ($nameNode->birthDate->dateComponents ?? null) : null);
        return [
            'day' => $date['day'],
            'month' => $date['month'],
            'mon' => $date['mon'],
            'year' => $date['year'],
            'place' => is_object($nameNode) && isset($nameNode->birthLocation->text) && is_string($nameNode->birthLocation->text)
                ? $nameNode->birthLocation->text
                : null,
        ];
    }

    /**
     * Hydrate death date, location, cause, and status from a GraphQL Name object.
     *
     * @param mixed $nameNode GraphQL name object
     * @phpstan-return DeathDateDef
     */
    public static function hydrateDied(mixed $nameNode): array
    {
        $date = self::extractDateComponents(is_object($nameNode) ? ($nameNode->deathDate->dateComponents ?? null) : null);
        $rawStatus = is_object($nameNode) ? ($nameNode->deathStatus ?? null) : null;
        $status = ($rawStatus === 'ALIVE' || $rawStatus === 'DEAD' || $rawStatus === 'PRESUMED_DEAD') ? $rawStatus : null;
        return [
            'day' => $date['day'],
            'month' => $date['month'],
            'mon' => $date['mon'],
            'year' => $date['year'],
            'place' => is_object($nameNode) && isset($nameNode->deathLocation->text) && is_string($nameNode->deathLocation->text)
                ? $nameNode->deathLocation->text
                : null,
            'cause' => is_object($nameNode) && isset($nameNode->deathCause->text) && is_string($nameNode->deathCause->text)
                ? $nameNode->deathCause->text
                : null,
            'status' => $status,
        ];
    }

    /**
     * Hydrate a single spouse entry.
     *
     * @param object $spouse Raw GraphQL spouse object
     * @phpstan-return SpouseDef
     */
    public static function hydrateSpouse(object $spouse): array
    {
        $imdbId = null;
        if (isset($spouse->spouse->name) && is_object($spouse->spouse->name)) {
            if (isset($spouse->spouse->name->id) && is_string($spouse->spouse->name->id) && $spouse->spouse->name->id !== '') {
                $imdbId = self::stripPrefix($spouse->spouse->name->id, 'nm');
            }
        }
        $comment = [];
        $children = 0;
        if (
            isset($spouse->attributes)
            && is_array($spouse->attributes)
            && count($spouse->attributes) > 0
        ) {
            foreach ($spouse->attributes as $attribute) {
                if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                    if (stripos($attribute->text, 'child') !== false) {
                        $children = (int) preg_replace('/[^0-9]/', '', $attribute->text);
                    } else {
                        $comment[] = $attribute->text;
                    }
                }
            }
        }
        return [
            'imdb' => $imdbId,
            'name' => isset($spouse->spouse->asMarkdown->plainText) && is_string($spouse->spouse->asMarkdown->plainText)
                ? $spouse->spouse->asMarkdown->plainText
                : null,
            'dateText' => isset($spouse->timeRange->displayableProperty->value->plainText) && is_string($spouse->timeRange->displayableProperty->value->plainText)
                ? $spouse->timeRange->displayableProperty->value->plainText
                : null,
            'comment' => $comment,
            'children' => $children,
            'current' => isset($spouse->current) && is_string($spouse->current) ? $spouse->current : '',
        ];
    }

    /**
     * Hydrate a mini-bio edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{desc: string|null, author: string|null}
     */
    public static function hydrateBioEdge(object $edge): array
    {
        return [
            'desc' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText)
                ? $edge->node->text->plainText
                : null,
            'author' => isset($edge->node->author->plainText) && is_string($edge->node->author->plainText)
                ? $edge->node->author->plainText
                : null,
        ];
    }

    /**
     * Hydrate a salary edge.
     *
     * @param object $edge Raw GraphQL edge
     * @phpstan-return SalaryDef
     */
    public static function hydrateSalaryEdge(object $edge): array
    {
        $comments = [];
        if (isset($edge->node->attributes) && is_array($edge->node->attributes)) {
            foreach ($edge->node->attributes as $attribute) {
                if (isset($attribute->text) && is_string($attribute->text) && $attribute->text !== '') {
                    $comments[] = $attribute->text;
                }
            }
        }
        $rawYear = $edge->node->title->releaseYear->year ?? null;
        $year = is_string($rawYear) ? $rawYear : (is_int($rawYear) ? (string) $rawYear : null);
        $rawAmount = $edge->node->amount->amount ?? null;
        $amount = (is_string($rawAmount) || is_int($rawAmount)) ? (string) $rawAmount : null;

        return [
            'imdb' => self::stripPrefixOrNull($edge->node->title->id ?? null, 'tt'),
            'name' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text)
                ? $edge->node->title->titleText->text
                : null,
            'year' => $year,
            'amount' => $amount,
            'currency' => isset($edge->node->amount->currency) && is_string($edge->node->amount->currency)
                ? $edge->node->amount->currency
                : null,
            'comment' => $comments,
        ];
    }

    /**
     * Hydrate an otherWorks edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{category: string|null, fromDate: SimpleDateDef|null, toDate: SimpleDateDef|null, text: string|null}
     */
    public static function hydrateOtherWorkEdge(object $edge): array
    {
        return [
            'category' => isset($edge->node->category->text) && is_string($edge->node->category->text)
                ? $edge->node->category->text
                : null,
            'fromDate' => self::extractSimpleDate($edge->node->fromDate ?? null),
            'toDate' => self::extractSimpleDate($edge->node->toDate ?? null),
            'text' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText)
                ? $edge->node->text->plainText
                : null,
        ];
    }

    /**
     * Hydrate a relation edge (children, parents, or other relatives).
     *
     * @param object $edge Raw GraphQL edge
     * @phpstan-return RelativeDef|null
     */
    public static function hydrateRelationEdge(object $edge): ?array
    {
        if (!isset($edge->node->relationName->name) && !isset($edge->node->relationName->nameText)) {
            return null;
        }
        if (isset($edge->node->relationName->name) && is_object($edge->node->relationName->name)) {
            $id = self::stripPrefixOrNull($edge->node->relationName->name->id ?? null, 'nm');
            $relName = isset($edge->node->relationName->name->nameText->text) && is_string($edge->node->relationName->name->nameText->text)
                ? $edge->node->relationName->name->nameText->text
                : null;
        } else {
            $id = null;
            $relName = isset($edge->node->relationName->nameText) && is_string($edge->node->relationName->nameText)
                ? $edge->node->relationName->nameText
                : null;
        }
        return [
            'imdb' => $id,
            'name' => $relName,
            'relType' => isset($edge->node->relationshipType->text) && is_string($edge->node->relationshipType->text)
                ? $edge->node->relationshipType->text
                : null,
        ];
    }

    /**
     * Hydrate award edges into event-grouped awards and total win/nomination counts.
     *
     * @param array<int, stdClass> $edges Raw GraphQL award edges
     * @param Image $imageFunctions Image URL helper
     * @phpstan-return array<string, list<AwardsShort>|AwardsWins>
     */
    public static function hydrateAwardEdges(array $edges, Image $imageFunctions): array
    {
        $winnerCount = 0;
        $nomineeCount = 0;
        /** @phpstan-var array<string, list<AwardsShort>> $awardsByEvent */
        $awardsByEvent = [];
        foreach ($edges as $edge) {
            $eventName = isset($edge->node->award->event->text) && is_string($edge->node->award->event->text)
                ? $edge->node->award->event->text
                : '';
            $awardIsWinner = isset($edge->node->isWinner) && is_bool($edge->node->isWinner)
                ? $edge->node->isWinner
                : false;
            $conclusion = $awardIsWinner === true ? 'Winner' : 'Nominee';
            $awardIsWinner === true ? $winnerCount++ : $nomineeCount++;
            $titles = [];
            if (
                isset($edge->node->awardedEntities->secondaryAwardTitles)
                && is_array($edge->node->awardedEntities->secondaryAwardTitles)
                && count($edge->node->awardedEntities->secondaryAwardTitles) > 0
            ) {
                foreach ($edge->node->awardedEntities->secondaryAwardTitles as $title) {
                    $images = self::buildFullAndThumbImageUrls(
                        $title->title->primaryImage ?? null,
                        $imageFunctions
                    );
                    $titles[] = [
                        'titleId' => self::stripPrefix($title->title->id ?? null, 'tt'),
                        'titleName' => isset($title->title->titleText->text) && is_string($title->title->titleText->text)
                            ? $title->title->titleText->text
                            : null,
                        'titleNote' => isset($title->note->plainText) && is_string($title->note->plainText)
                            ? trim($title->note->plainText, ' ()')
                            : null,
                        'titleFullImageUrl' => $images['full'],
                        'titleThumbImageUrl' => $images['thumb'],
                    ];
                }
            }
            $awardsByEvent[$eventName][] = [
                'awardYear' => isset($edge->node->award->eventEdition->year) && is_int($edge->node->award->eventEdition->year)
                    ? $edge->node->award->eventEdition->year
                    : null,
                'awardWinner' => $awardIsWinner,
                'awardCategory' => isset($edge->node->award->category->text) && is_string($edge->node->award->category->text)
                    ? $edge->node->award->category->text
                    : null,
                'awardName' => isset($edge->node->award->text) && is_string($edge->node->award->text)
                    ? $edge->node->award->text
                    : null,
                'awardNotes' => isset($edge->node->award->notes->plainText) && is_string($edge->node->award->notes->plainText)
                    ? $edge->node->award->notes->plainText
                    : null,
                'awardTitles' => $titles,
                'awardOutcome' => $conclusion,
            ];
        }
        $awards = $awardsByEvent;
        if ($winnerCount > 0 || $nomineeCount > 0) {
            $awards['total'] = [
                'win' => $winnerCount,
                'nom' => $nomineeCount,
            ];
        }
        return $awards;
    }

    /**
     * Hydrate a knownFor edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{title: string|null, titleId: string, titleYear: int|null, titleEndYear: int|null, titleCharacters: list<string>, titleFullImageUrl: string|null, titleThumbImageUrl: string|null}
     */
    public static function hydrateKnownForEdge(object $edge, Image $imageFunctions): array
    {
        $images = self::buildFullAndThumbImageUrls(
            $edge->node->credit->title->primaryImage ?? null,
            $imageFunctions
        );
        $characters = [];
        if (
            isset($edge->node->credit->characters)
            && is_array($edge->node->credit->characters)
            && count($edge->node->credit->characters) > 0
        ) {
            foreach ($edge->node->credit->characters as $character) {
                if (isset($character->name) && is_string($character->name) && $character->name !== '') {
                    $characters[] = $character->name;
                }
            }
        }
        return [
            'title' => isset($edge->node->credit->title->titleText->text) && is_string($edge->node->credit->title->titleText->text)
                ? $edge->node->credit->title->titleText->text
                : null,
            'titleId' => self::stripPrefix($edge->node->credit->title->id ?? null, 'tt'),
            'titleYear' => isset($edge->node->credit->title->releaseYear->year) && is_int($edge->node->credit->title->releaseYear->year)
                ? $edge->node->credit->title->releaseYear->year
                : null,
            'titleEndYear' => isset($edge->node->credit->title->releaseYear->endYear) && is_int($edge->node->credit->title->releaseYear->endYear)
                ? $edge->node->credit->title->releaseYear->endYear
                : null,
            'titleCharacters' => $characters,
            'titleFullImageUrl' => $images['full'],
            'titleThumbImageUrl' => $images['thumb'],
        ];
    }

    /**
     * Hydrate a person credit edge along with its normalized camelCase category ID.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{categoryId: string, item: array{titleId: string, titleName: string|null, titleType: string|null, year: int|null, endYear: int|null, characters: list<string>, jobs: list<string>, titleFullImageUrl: string|null, titleThumbImageUrl: string|null}}
     */
    public static function hydrateCreditEdge(object $edge, Image $imageFunctions): array
    {
        $characters = [];
        if (
            isset($edge->node->characters)
            && is_array($edge->node->characters)
            && count($edge->node->characters) > 0
        ) {
            foreach ($edge->node->characters as $character) {
                if (isset($character->name) && is_string($character->name) && $character->name !== '') {
                    $characters[] = $character->name;
                }
            }
        }
        $jobs = [];
        if (
            isset($edge->node->jobs)
            && is_array($edge->node->jobs)
            && count($edge->node->jobs) > 0
        ) {
            foreach ($edge->node->jobs as $job) {
                if (isset($job->text) && is_string($job->text) && $job->text !== '') {
                    $jobs[] = $job->text;
                }
            }
        }
        $images = self::buildFullAndThumbImageUrls(
            $edge->node->title->primaryImage ?? null,
            $imageFunctions
        );
        return [
            'categoryId' => self::camelCaseCategory($edge->node->category->id ?? null),
            'item' => [
                'titleId' => self::stripPrefix($edge->node->title->id ?? null, 'tt'),
                'titleName' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text)
                    ? $edge->node->title->titleText->text
                    : null,
                'titleType' => isset($edge->node->title->titleType->text) && is_string($edge->node->title->titleType->text)
                    ? $edge->node->title->titleType->text
                    : null,
                'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year)
                    ? $edge->node->title->releaseYear->year
                    : null,
                'endYear' => isset($edge->node->title->releaseYear->endYear) && is_int($edge->node->title->releaseYear->endYear)
                    ? $edge->node->title->releaseYear->endYear
                    : null,
                'characters' => $characters,
                'jobs' => $jobs,
                'titleFullImageUrl' => $images['full'],
                'titleThumbImageUrl' => $images['thumb'],
            ],
        ];
    }

    /**
     * Hydrate a mainphoto image edge into a resized or full image URL, or null if invalid.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbHeight Target thumbnail height
     * @param bool $thumb True for thumbnail, false for full size (1000px)
     * @return string|null Image URL or null
     */
    public static function hydrateMainPhotoEdge(
        object $edge,
        Image $imageFunctions,
        int $thumbHeight,
        bool $thumb
    ): ?string {
        $rawUrl = $edge->node->url ?? null;
        if (!is_string($rawUrl) || $rawUrl === '') {
            return null;
        }
        $imgUrl = str_replace('.jpg', '', $rawUrl);
        if ($thumb === true && isset($edge->node->width, $edge->node->height)) {
            $newImageWidth = $imageFunctions->thumbUrlNewWidth(
                $edge->node->width,
                $edge->node->height,
                $thumbHeight
            );
            return $imgUrl . 'QL75_UX' . (string) $newImageWidth . '_.jpg';
        }
        return $imgUrl . 'QL100_UX1000_.jpg';
    }

    /**
     * Hydrate a Name primaryVideos edge along with its contentType key.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{contentType: string, item: array{id: string, name: string|null, runtime: int|null, description: string|null, titleName: string|null, titleYear: int|null, playbackUrl: string, imageUrl: string|null}}
     */
    public static function hydrateVideoEdge(object $edge, Image $imageFunctions): array
    {
        $videoId = self::stripPrefix($edge->node->id ?? null, 'vi');
        $thumbUrl = self::buildThumbnailUrl($edge->node->thumbnail ?? null, $imageFunctions, 500, 281);
        $contentType = isset($edge->node->contentType->displayName->value) && is_string($edge->node->contentType->displayName->value)
            ? $edge->node->contentType->displayName->value
            : '';

        return [
            'contentType' => $contentType,
            'item' => [
                'id' => $videoId,
                'name' => isset($edge->node->name->value) && is_string($edge->node->name->value)
                    ? $edge->node->name->value
                    : null,
                'runtime' => isset($edge->node->runtime->value) && is_int($edge->node->runtime->value)
                    ? $edge->node->runtime->value
                    : null,
                'description' => isset($edge->node->description->value) && is_string($edge->node->description->value)
                    ? $edge->node->description->value
                    : null,
                'titleName' => isset($edge->node->primaryTitle->titleText->text) && is_string($edge->node->primaryTitle->titleText->text)
                    ? $edge->node->primaryTitle->titleText->text
                    : null,
                'titleYear' => isset($edge->node->primaryTitle->releaseYear->year) && is_int($edge->node->primaryTitle->releaseYear->year)
                    ? $edge->node->primaryTitle->releaseYear->year
                    : null,
                'playbackUrl' => $videoId !== '' ? 'https://www.imdb.com/video/vi' . $videoId . '/' : '',
                'imageUrl' => $thumbUrl,
            ],
        ];
    }

    /**
     * Hydrate a Name news edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @return array{id: string, title: string|null, author: string|null, date: string|null, extUrl: string|null, extHomepageUrl: string|null, extHomepageLabel: string|null, textHtml: string|null, textText: string|null, thumbnailUrl: string|null}
     */
    public static function hydrateNewsEdge(object $edge, Image $imageFunctions): array
    {
        $thumbUrl = self::buildThumbnailUrl($edge->node->image ?? null, $imageFunctions, 500, 281);
        return [
            'id' => self::stripPrefix($edge->node->id ?? null, 'ni'),
            'title' => isset($edge->node->articleTitle->plainText) && is_string($edge->node->articleTitle->plainText)
                ? $edge->node->articleTitle->plainText
                : null,
            'author' => isset($edge->node->byline) && is_string($edge->node->byline)
                ? $edge->node->byline
                : null,
            'date' => isset($edge->node->date) && is_string($edge->node->date)
                ? $edge->node->date
                : null,
            'extUrl' => isset($edge->node->externalUrl) && is_string($edge->node->externalUrl)
                ? $edge->node->externalUrl
                : null,
            'extHomepageUrl' => isset($edge->node->source->homepage->url) && is_string($edge->node->source->homepage->url)
                ? $edge->node->source->homepage->url
                : null,
            'extHomepageLabel' => isset($edge->node->source->homepage->label) && is_string($edge->node->source->homepage->label)
                ? $edge->node->source->homepage->label
                : null,
            'textHtml' => isset($edge->node->text->plaidHtml) && is_string($edge->node->text->plaidHtml)
                ? $edge->node->text->plaidHtml
                : null,
            'textText' => isset($edge->node->text->plainText) && is_string($edge->node->text->plainText)
                ? $edge->node->text->plainText
                : null,
            'thumbnailUrl' => $thumbUrl,
        ];
    }

    /**
     * Hydrate popularity rank from a GraphQL Name object.
     *
     * @param mixed $nameNode GraphQL name object
     * @phpstan-return RankDef
     */
    public static function hydrateRank(mixed $nameNode): array
    {
        if (
            is_object($nameNode)
            && isset($nameNode->meterRanking->currentRank)
            && is_int($nameNode->meterRanking->currentRank)
            && $nameNode->meterRanking->currentRank !== 0
        ) {
            return [
                'currentRank' => $nameNode->meterRanking->currentRank,
                'changeDirection' => isset($nameNode->meterRanking->rankChange->changeDirection) && is_string($nameNode->meterRanking->rankChange->changeDirection)
                    ? $nameNode->meterRanking->rankChange->changeDirection
                    : null,
                'difference' => isset($nameNode->meterRanking->rankChange->difference) && is_int($nameNode->meterRanking->rankChange->difference)
                    ? $nameNode->meterRanking->rankChange->difference
                    : null,
            ];
        }
        return [];
    }

    /**
     * Hydrate height (imperial feet/inches and metric cm) from a GraphQL Name object.
     *
     * @param mixed $nameNode GraphQL name object
     * @phpstan-return HeightDef
     */
    public static function hydrateHeight(mixed $nameNode): array
    {
        if (
            is_object($nameNode)
            && isset($nameNode->height->measurement->value)
            && (is_int($nameNode->height->measurement->value) || is_float($nameNode->height->measurement->value))
            && $nameNode->height->measurement->value > 0
        ) {
            $value = (float) $nameNode->height->measurement->value;
            $inchesTotal = $value * 0.393701;
            $feet = intval($inchesTotal / 12.0);
            $inches = round($inchesTotal - (float) ($feet * 12), 1);
            return [
                'imperial' => [
                    'feet' => $feet,
                    'inches' => $inches,
                ],
                'metric' => (int) round($value),
            ];
        }
        return [];
    }

    /**
     * Hydrate externalLinks edges into category-grouped external sites.
     *
     * @param array<int, stdClass> $edges Raw GraphQL externalLinks edges
     * @phpstan-return ExtSitesDef
     */
    public static function hydrateExtSitesEdges(array $edges): array
    {
        $categoryIds = [
            'official' => 'official',
            'video' => 'video',
            'photo' => 'photo',
            'sound' => 'sound',
            'misc' => 'misc',
        ];
        $externalSites = [];
        foreach ($categoryIds as $categoryId) {
            $externalSites[$categoryId] = [];
        }
        foreach ($edges as $edge) {
            $language = [];
            if (isset($edge->node->externalLinkLanguages) && is_array($edge->node->externalLinkLanguages)) {
                foreach ($edge->node->externalLinkLanguages as $lang) {
                    if (isset($lang->text) && is_string($lang->text) && $lang->text !== '') {
                        $language[] = $lang->text;
                    }
                }
            }
            $catKey = isset($edge->node->externalLinkCategory->id) && is_string($edge->node->externalLinkCategory->id)
                ? $edge->node->externalLinkCategory->id
                : 'misc';
            $targetCategory = $categoryIds[$catKey] ?? 'misc';
            $externalSites[$targetCategory][] = [
                'label' => isset($edge->node->label) && is_string($edge->node->label) && $edge->node->label !== ''
                    ? $edge->node->label
                    : null,
                'url' => isset($edge->node->url) && is_string($edge->node->url) && $edge->node->url !== ''
                    ? $edge->node->url
                    : null,
                'language' => $language,
            ];
        }
        return $externalSites;
    }

    /**
     * Hydrate a print biography publicity edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{title: string|null, author: list<string>, publisher: string|null, isbn: string|null}
     */
    public static function hydratePubPrintEdge(object $edge): array
    {
        $authors = [];
        if (isset($edge->node->authors) && is_array($edge->node->authors)) {
            foreach ($edge->node->authors as $author) {
                if (isset($author->plainText) && is_string($author->plainText) && $author->plainText !== '') {
                    $authors[] = $author->plainText;
                }
            }
        }
        return [
            'title' => isset($edge->node->title->text) && is_string($edge->node->title->text)
                ? $edge->node->title->text
                : null,
            'author' => $authors,
            'publisher' => isset($edge->node->publisher) && is_string($edge->node->publisher)
                ? $edge->node->publisher
                : null,
            'isbn' => isset($edge->node->isbn) && is_string($edge->node->isbn)
                ? $edge->node->isbn
                : null,
        ];
    }

    /**
     * Hydrate a film biography publicity edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{title: string|null, id: string, year: int|null, seriesTitle: string|null, seriesSeason: int|null, seriesEpisode: int|null}
     */
    public static function hydratePubMovieEdge(object $edge): array
    {
        return [
            'title' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text)
                ? $edge->node->title->titleText->text
                : null,
            'id' => self::stripPrefix($edge->node->title->id ?? null, 'tt'),
            'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year)
                ? $edge->node->title->releaseYear->year
                : null,
            'seriesTitle' => isset($edge->node->title->series->series->titleText->text) && is_string($edge->node->title->series->series->titleText->text)
                ? $edge->node->title->series->series->titleText->text
                : null,
            'seriesSeason' => isset($edge->node->title->series->displayableEpisodeNumber->displayableSeason->text) && is_int($edge->node->title->series->displayableEpisodeNumber->displayableSeason->text)
                ? $edge->node->title->series->displayableEpisodeNumber->displayableSeason->text
                : null,
            'seriesEpisode' => isset($edge->node->title->series->displayableEpisodeNumber->episodeNumber->text) && is_int($edge->node->title->series->displayableEpisodeNumber->episodeNumber->text)
                ? $edge->node->title->series->displayableEpisodeNumber->episodeNumber->text
                : null,
        ];
    }

    /**
     * Hydrate a portrayal publicity edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{title: string|null, id: string, year: int|null}
     */
    public static function hydratePubPortrayalEdge(object $edge): array
    {
        return [
            'title' => isset($edge->node->title->titleText->text) && is_string($edge->node->title->titleText->text)
                ? $edge->node->title->titleText->text
                : null,
            'id' => self::stripPrefix($edge->node->title->id ?? null, 'tt'),
            'year' => isset($edge->node->title->releaseYear->year) && is_int($edge->node->title->releaseYear->year)
                ? $edge->node->title->releaseYear->year
                : null,
        ];
    }

    /**
     * Hydrate an Article, Interview, Magazine, or Pictorial publicity edge.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{publication: string|null, regionId: string|null, title: string|null, date: SimpleDateDef, reference: string|null, authors: list<string>}
     */
    public static function hydratePubOtherEdge(object $edge): array
    {
        $date = self::extractSimpleDate($edge->node->date ?? null);
        $authors = [];
        if (
            isset($edge->node->authors)
            && is_array($edge->node->authors)
            && count($edge->node->authors) > 0
        ) {
            foreach ($edge->node->authors as $author) {
                if (isset($author->plainText) && is_string($author->plainText) && $author->plainText !== '') {
                    $authors[] = $author->plainText;
                }
            }
        }
        return [
            'publication' => isset($edge->node->publication) && is_string($edge->node->publication)
                ? $edge->node->publication
                : null,
            'regionId' => isset($edge->node->region->id) && is_string($edge->node->region->id)
                ? $edge->node->region->id
                : null,
            'title' => isset($edge->node->title->text) && is_string($edge->node->title->text)
                ? $edge->node->title->text
                : null,
            'date' => $date,
            'reference' => isset($edge->node->reference) && is_string($edge->node->reference)
                ? $edge->node->reference
                : null,
            'authors' => $authors,
        ];
    }

    /**
     * Hydrate a mainSearch edge for NameSearchExecutor.
     *
     * @param object $edge Raw GraphQL edge
     * @return array{id: string, name: string|null, knownFor: array{title: string|null, titleYear: int|null}, primaryProfession: string|null}
     */
    public static function hydrateNameSearchEdge(object $edge): array
    {
        $creditKnownFor = [
            'title' => $edge->node->entity->knownFor->edges[0]->node->credit->title->titleText->text ?? null,
            'titleYear' => $edge->node->entity->knownFor->edges[0]->node->credit->title->releaseYear->year ?? null,
        ];
        $id = self::stripPrefix($edge->node->entity->id ?? null, 'nm');
        $name = isset($edge->node->entity->nameText->text) && is_string($edge->node->entity->nameText->text)
            ? $edge->node->entity->nameText->text
            : null;
        $primaryProfession = isset($edge->node->entity->primaryProfessions[0]->category->text) && is_string($edge->node->entity->primaryProfessions[0]->category->text)
            ? $edge->node->entity->primaryProfessions[0]->category->text
            : null;

        return [
            'id' => $id,
            'name' => $name,
            'knownFor' => $creditKnownFor,
            'primaryProfession' => $primaryProfession,
        ];
    }

    /**
     * Hydrate an advancedNameSearch edge.
     *
     * @param object $edge Raw GraphQL edge
     * @param Image $imageFunctions Image URL helper
     * @param int $thumbWidth Target thumbnail width
     * @param int $thumbHeight Target thumbnail height
     * @return array{imdbid: string, name: string|null, bio: string|null, professions: list<string>, knownFor: list<array{titleId: string, title: string|null, year: int|null, endYear: int|null}>, imgUrl: string|null}
     */
    public static function hydrateAdvancedSearchEdge(
        object $edge,
        Image $imageFunctions,
        int $thumbWidth,
        int $thumbHeight
    ): array {
        $professions = [];
        if (isset($edge->node->name->primaryProfessions) && is_array($edge->node->name->primaryProfessions)) {
            foreach ($edge->node->name->primaryProfessions as $profession) {
                if (isset($profession->category->text) && is_string($profession->category->text) && $profession->category->text !== '') {
                    $professions[] = $profession->category->text;
                }
            }
        }

        $knownFor = [];
        if (isset($edge->node->name->knownFor->edges) && is_array($edge->node->name->knownFor->edges)) {
            foreach ($edge->node->name->knownFor->edges as $known) {
                $rawTitleId = $known->node->credit->title->id ?? null;
                $rawTitleText = $known->node->credit->title->titleText->text ?? null;
                $rawYear = $known->node->credit->title->releaseYear->year ?? null;
                $rawEndYear = $known->node->credit->title->releaseYear->endYear ?? null;
                $knownFor[] = [
                    'titleId' => self::stripPrefix($rawTitleId, 'tt'),
                    'title' => is_string($rawTitleText) ? $rawTitleText : null,
                    'year' => is_int($rawYear) ? $rawYear : null,
                    'endYear' => is_int($rawEndYear) ? $rawEndYear : null,
                ];
            }
        }

        $imgUrl = self::buildThumbnailUrl(
            $edge->node->name->primaryImage ?? null,
            $imageFunctions,
            $thumbWidth,
            $thumbHeight
        );

        $rawNameId = $edge->node->name->id ?? null;
        $rawNameText = $edge->node->name->nameText->text ?? null;
        $rawBioText = $edge->node->name->bio->text->plainText ?? null;

        return [
            'imdbid' => self::stripPrefix($rawNameId, 'nm'),
            'name' => is_string($rawNameText) ? $rawNameText : null,
            'bio' => is_string($rawBioText) ? $rawBioText : null,
            'professions' => $professions,
            'knownFor' => $knownFor,
            'imgUrl' => $imgUrl,
        ];
    }
}
