<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Title\Components;

use Imdb\Title;
use Imdb\Title\TitleHydrator;
use Imdb\Title\TitleQueries;

/**
 * Trivia, goofs, quotes, soundtracks, crazy credits, and alternate versions component for Title.
 *
 * @see \Imdb\Title
 * @phpstan-import-type GoofDef from Title
 * @phpstan-import-type QuoteDef from Title
 * @phpstan-import-type SoundtrackDef from Title
 * @phpstan-import-type TriviaArrayDef from Title
 */
final class TitleTrivia extends AbstractTitleComponent
{
    /**
     * Get the Crazy Credits
     *
     * @return string[]
     * @see IMDB page /crazycredits
     */
    public function crazyCredit(): array
    {
        $crazyCredits = [];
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
                        $crazyCredits[] = $cleaned;
                    }
                }
            }
        }
        return $crazyCredits;
    }

    /**
     * Get the goofs
     *
     * @param bool $spoil boolean if true spoilers are also included.
     * @phpstan-return GoofDef
     * @see IMDB page /goofs
     */
    public function goof(bool $spoil = false): array
    {
        $goofs = [];
        $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
        $query = TitleQueries::FRAGMENT_GOOFS;
        $data = $this->graphQlGetAll("Goofs", "goofs", $query, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $hydrated = TitleHydrator::hydrateGoofEdge($edge);
                $goofs[$hydrated['categoryId']][] = $hydrated['item'];
            }
        }
        return $goofs;
    }

    /**
     * Get the quotes for a given movie
     *
     * @phpstan-return QuoteDef
     * @see IMDB page /quotes
     */
    public function quote(): array
    {
        $quotes = [];
        $query = TitleQueries::FRAGMENT_QUOTES;
        $data = $this->graphQlGetAll("Quotes", "quotes", $query);
        if (count($data) > 0) {
            foreach ($data as $key => $edge) {
                $quoteLines = TitleHydrator::hydrateQuoteEdge($edge);
                if ($quoteLines !== null) {
                    $quotes[$key] = $quoteLines;
                }
            }
        }
        return $quotes;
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
        $trivias = [];
        $filter = $spoil === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
        $query = TitleQueries::FRAGMENT_TRIVIA;
        $data = $this->graphQlGetAll("Trivia", "trivia", $query, $filter);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $hydrated = TitleHydrator::hydrateTriviaEdge($edge);
                $trivias[$hydrated['categoryId']][] = $hydrated['item'];
            }
        }
        return $trivias;
    }

    /**
     * Get the soundtrack listing
     *
     * @phpstan-return SoundtrackDef
     * @see IMDB page /soundtrack
     */
    public function soundtrack(): array
    {
        $soundtracks = [];
        $query = TitleQueries::FRAGMENT_SOUNDTRACK;
        $data = $this->graphQlGetAll("Soundtrack", "soundtrack", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                $soundtracks[] = TitleHydrator::hydrateSoundtrackEdge($edge);
            }
        }
        return $soundtracks;
    }

    /**
     * Get the Alternate Versions for a given movie
     *
     * @return string[]
     * @see IMDB page /alternateversions
     */
    public function alternateVersion(): array
    {
        $alternateversions = [];
        $query = TitleQueries::FRAGMENT_ALTERNATE_VERSIONS;
        $data = $this->graphQlGetAll("AlternateVersions", "alternateVersions", $query);
        if (count($data) > 0) {
            foreach ($data as $edge) {
                if (isset($edge->node->text->plainText) && $edge->node->text->plainText !== '') {
                    $alternateversions[] = $edge->node->text->plainText;
                }
            }
        }
        return $alternateversions;
    }
}
