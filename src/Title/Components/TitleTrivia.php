<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title;
use Imdb\Title\TitleQueries;

/**
 * Trivia, goofs, quotes, soundtracks, crazy credits, and alternate versions component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type TriviaArrayDef from Title
 */
class TitleTrivia extends AbstractTitleComponent
{
    /** @var array<array<string>|string> */
    protected array $quotes = array();
    /** @var list<array{soundtrack: string, credits: list<string>, creditSplit: array{creditors: list<array{creditType: string|null, name: string, nameId: string|null, attribute: string|null}>, comment: list<string>}}> */
    protected array $soundtracks = array();
    /** @phpstan-var TriviaArrayDef */
    protected array $trivias = array();
    /** @var array<array-key, array<array{content: string|null, isSpoiler: bool}>> */
    protected array $goofs = array();
    /** @var string[] */
    protected array $crazyCredits = array();
    /** @var string[] */
    protected array $alternateversions = array();

    /**
     * Get the Crazy Credits
     *
     * @return string[]
     * @see IMDB page /crazycredits
     */
    public function crazyCredit(): array
    {
        if ($this->crazyCredits === []) {
            $query = TitleQueries::FRAGMENT_CRAZY_CREDIT;
            $data = $this->graphQlGetAll("CrazyCredits", "crazyCredits", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    if (
                        isset($edge->node->text->plainText) &&
                        is_string($edge->node->text->plainText) &&
                        $edge->node->text->plainText !== ''
                    ) {
                        $cleaned = preg_replace('/\s\s+/', ' ', $edge->node->text->plainText);
                        if (is_string($cleaned)) {
                            $this->crazyCredits[] = $cleaned;
                        }
                    }
                }
            }
        }
        return $this->crazyCredits;
    }

    /**
     * Get the goofs
     *
     * @param bool $spoil boolean if true spoilers are also included.
     * @return array<array-key, array<array{content: string|null, isSpoiler: bool}>>
     * @see IMDB page /goofs
     */
    public function goof(bool $spoil = false): array
    {
        if ($this->goofs === []) {
            $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = TitleQueries::FRAGMENT_GOOFS;
            $data = $this->graphQlGetAll("Goofs", "goofs", $query, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    // category Id
                    $catId = isset($edge->node->category->id) && is_string($edge->node->category->id) && $edge->node->category->id !== '' ?
                        $edge->node->category->id :
                        'unknown';
                    $catIdSplit = explode('_', $catId);
                    $categoryId = '';
                    foreach ($catIdSplit as $catIdItem) {
                        $categoryId .= ucwords($catIdItem);
                    }
                    $categoryId = lcfirst($categoryId);
                    $this->goofs[$categoryId][] = array(
                        'content' => isset($edge->node->displayableArticle->body->plainText) && is_string($edge->node->displayableArticle->body->plainText) ?
                                        $edge->node->displayableArticle->body->plainText : null,
                        'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler) ?
                                        $edge->node->isSpoiler : false
                    );
                }
            }
        }
        return $this->goofs;
    }

    /**
     * Get the quotes for a given movie
     *
     * @return array<array<string>|string>
     * @see IMDB page /quotes
     */
    public function quote(): array
    {
        if ($this->quotes === []) {
            $query = TitleQueries::FRAGMENT_QUOTES;
            $data = $this->graphQlGetAll("Quotes", "quotes", $query);
            if (count($data) > 0) {
                foreach ($data as $key => $edge) {
                    if (isset($edge->node->displayableArticle->body->plaidHtml) && $edge->node->displayableArticle->body->plaidHtml !== '') {
                        $quoteParts = explode("<li>", $edge->node->displayableArticle->body->plaidHtml);
                        foreach ($quoteParts as $quoteItem) {
                            if (trim(strip_tags($quoteItem)) !== '') {
                                $this->quotes[$key][] = trim(strip_tags($quoteItem));
                            }
                        }
                    }
                }
            }
        }
        return $this->quotes;
    }

    /**
     * Get the trivia info
     *
     * @param bool $spoil if true spoilers are also included.
     * @phpstan-return TriviaArrayDef
     * @see IMDB page /trivia
     */
    public function trivia(bool $spoil = false): array
    {
        if ($this->trivias === []) {
            $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = TitleQueries::FRAGMENT_TRIVIA;
            $data = $this->graphQlGetAll("Trivia", "trivia", $query, $filter);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $names = array();
                    if (
                        isset($edge->node->relatedNames) &&
                        is_array($edge->node->relatedNames) &&
                        count($edge->node->relatedNames) > 0
                    ) {
                        foreach ($edge->node->relatedNames as $name) {
                            $rawTriviaNameId = $name->id ?? null;
                            $names[] = array(
                                'name' => isset($name->nameText->text) && is_string($name->nameText->text) ?
                                                $name->nameText->text : null,
                                'id' => is_string($rawTriviaNameId) ?
                                            str_replace('nm', '', $rawTriviaNameId) : null
                            );
                        }
                    }
                    // category Id
                    $catId = isset($edge->node->category->id) && is_string($edge->node->category->id) && $edge->node->category->id !== '' ?
                        $edge->node->category->id :
                        'unknown';
                    $catIdSplit = explode('-', $catId);
                    $categoryId = '';
                    foreach ($catIdSplit as $catIdItem) {
                        $categoryId .= ucwords($catIdItem);
                    }
                    $categoryId = lcfirst($categoryId);
                    $rawContent = isset($edge->node->displayableArticle->body->plainText) && is_string($edge->node->displayableArticle->body->plainText) ?
                        preg_replace('/\s\s+/', ' ', $edge->node->displayableArticle->body->plainText) :
                        null;
                    $this->trivias[$categoryId][] = array(
                        'content' => is_string($rawContent) ? $rawContent : null,
                        'names' => $names,
                        'trademark' => isset($edge->node->trademark->plainText) && is_string($edge->node->trademark->plainText) ?
                                            $edge->node->trademark->plainText : null,
                        'isSpoiler' => isset($edge->node->isSpoiler) && is_bool($edge->node->isSpoiler) ?
                                        $edge->node->isSpoiler : false
                    );
                }
            }
        }
        return $this->trivias;
    }

    /**
     * Get the soundtrack listing
     *
     * @return list<array{soundtrack: string, credits: list<string>, creditSplit: array{creditors: list<array{creditType: string|null, name: string, nameId: string|null, attribute: string|null}>, comment: list<string>}}>
     * @see IMDB page /soundtrack
     */
    public function soundtrack(): array
    {
        if ($this->soundtracks === []) {
            $query = TitleQueries::FRAGMENT_SOUNDTRACK;
            $data = $this->graphQlGetAll("Soundtrack", "soundtrack", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    $title = 'Unknown';
                    if (isset($edge->node->text) && $edge->node->text !== '') {
                        $title = trim($edge->node->text);
                    }
                    $credits = array();
                    $creditComments = array();
                    $crediters = array();
                    if (
                        isset($edge->node->comments) &&
                        is_array($edge->node->comments) &&
                        count($edge->node->comments) > 0
                    ) {
                        foreach ($edge->node->comments as $comment) {
                            if (trim(strip_tags($comment->plaidHtml)) !== '') {
                                $comment = $comment->plaidHtml;
                            } else {
                                continue;
                            }
                            if (stripos($comment, "arrangement with") === false) {
                                // check and replace :
                                if (($posArrangement = stripos($comment, ":")) !== false) {
                                    $comment = substr_replace($comment, " by", $posArrangement, strlen(":"));
                                }
                                if (($posBy = stripos($comment, "by")) !== false) {
                                    // split at "by"
                                    $creditRaw = substr($comment, $posBy + 2);
                                    $creditType = trim(substr($comment, 0, $posBy + 2), "[] ");
                                    // replace characters (& and) with , and explode it in array
                                    $patterns = array(
                                        '/^.*?\K&amp;(?![^>]*\/\s*a\s*>)/',
                                        '/^.*?\Kand(?![^>]*\/\s*a\s*>)/'
                                    );
                                    $creditRaw = preg_replace($patterns, ',', $creditRaw);
                                    if ($creditRaw !== null) {
                                        $creditRawParts = explode(",", $creditRaw);
                                        $creditRawParts = array_values(array_filter($creditRawParts, fn($value) => (bool) $value));
                                        // loop $creditRawParts array
                                        foreach ($creditRawParts as $value) {
                                            // check if there is any text after the anchor tag
                                            $attribute = '';
                                            if (($posAttribute = strripos($value, ">")) !== false) {
                                                $valueExtention = trim(substr($value, $posAttribute + 1), ' ()[]"');
                                                if ($valueExtention !== '') {
                                                    $attribute = $valueExtention;
                                                }
                                            }
                                            // get anchor links
                                            libxml_use_internal_errors(true);
                                            $doc = new \DOMDocument();
                                            $doc->loadHTML('<?xml encoding="UTF-8">' . $value);
                                            $anchors = $doc->getElementsByTagName('a');
                                            // check if $anchors contains any <a> records
                                            if ($anchors->length > 0) {
                                                $anchorItem = $anchors->item(0);
                                                $hrefAttr = $anchorItem?->attributes?->getNamedItem('href');
                                                $href = $hrefAttr?->nodeValue;
                                                $nameId = is_string($href) ? (string) preg_replace('/[^0-9]+/', '', $href) : '';
                                                $nameNodeValue = $anchorItem?->nodeValue;
                                                $name = is_string($nameNodeValue) ? trim($nameNodeValue) : '';
                                            } else {
                                                // no anchor, text only, check if id is present in text form
                                                $nameId = '';
                                                $name = trim($value, "[] ");
                                                if (preg_match('/(nm?\d+)/', $value, $match) === 1) {
                                                    $nameId = preg_replace('/[^0-9]+/', '', $match[0]);
                                                    $name = '';
                                                }
                                            }
                                            $crediters[] = array(
                                                'creditType' => $creditType,
                                                'name' => $name,
                                                'nameId' => $nameId,
                                                'attribute' => $attribute
                                            );
                                        }
                                    }
                                } else {
                                    // no by, treat as comment in plain text
                                    $creditComments[] = trim(strip_tags($comment));
                                }
                            } else {
                                // no arrangement with, treat as comment in plain text
                                $creditComments[] = trim(strip_tags($comment));
                            }
                            // add data to $credits as plain text
                            $credits[] = trim(strip_tags($comment));
                        }
                    }
                    $this->soundtracks[] = array(
                        'soundtrack' => $title,
                        'credits' => $credits,
                        'creditSplit' => array('creditors' => $crediters, 'comment' => $creditComments)
                    );
                }
            }
        }
        return $this->soundtracks;
    }

    /**
     * Get the Alternate Versions for a given movie
     *
     * @return string[]
     * @see IMDB page /alternateversions
     */
    public function alternateVersion(): array
    {
        if ($this->alternateversions === []) {
            $query = TitleQueries::FRAGMENT_ALTERNATE_VERSIONS;
            $data = $this->graphQlGetAll("AlternateVersions", "alternateVersions", $query);
            if (count($data) > 0) {
                foreach ($data as $edge) {
                    if (isset($edge->node->text->plainText) && $edge->node->text->plainText !== '') {
                        $this->alternateversions[] = $edge->node->text->plainText;
                    }
                }
            }
        }
        return $this->alternateversions;
    }
}
