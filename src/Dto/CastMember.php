<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Dto;

/**
 * Immutable DTO representing a cast member entry on a title.
 *
 * @see \Imdb\Title::castDto()
 * @see \Imdb\Title\Components\TitleCredits::castDto()
 * @phpstan-import-type CastMemberDef from \Imdb\Title
 */
final class CastMember
{
    /**
     * @param string|null $imdb IMDb name ID without 'nm' prefix
     * @param string|null $name Actor name
     * @param string|null $alias Credited alias if any
     * @param bool $credited Whether the actor is credited
     * @param list<string> $character Character names
     * @param list<string> $comment Credit attributes/comments
     * @param string|null $thumb Thumbnail URL
     */
    public function __construct(
        public readonly ?string $imdb,
        public readonly ?string $name,
        public readonly ?string $alias,
        public readonly bool $credited,
        public readonly array $character,
        public readonly array $comment,
        public readonly ?string $thumb
    ) {
    }

    /**
     * Hydrate a CastMember DTO from an associative array.
     *
     * @param CastMemberDef $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['imdb'],
            $data['name'],
            $data['alias'],
            $data['credited'],
            $data['character'],
            $data['comment'],
            $data['thumb']
        );
    }

    /**
     * Convert this DTO back to the legacy associative array shape.
     *
     * @return CastMemberDef
     */
    public function toArray(): array
    {
        return [
            'imdb' => $this->imdb,
            'name' => $this->name,
            'alias' => $this->alias,
            'credited' => $this->credited,
            'character' => $this->character,
            'comment' => $this->comment,
            'thumb' => $this->thumb,
        ];
    }
}
