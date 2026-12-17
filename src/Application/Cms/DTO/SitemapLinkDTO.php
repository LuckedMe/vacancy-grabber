<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class SitemapLinkDTO
{
    /**
     * @param list<SitemapLinkDTO> $children
     */
    public function __construct(
        public string $title,
        public string $href,
        public array $children = [],
    ) {
    }
}
