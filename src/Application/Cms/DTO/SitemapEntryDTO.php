<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class SitemapEntryDTO
{
    /**
     * @param list<SitemapEntryDTO> $children
     */
    public function __construct(
        public ?string $slug,
        public bool $isHomepage,
        public bool $indexed,
        public array $children = [],
    ) {
    }
}
