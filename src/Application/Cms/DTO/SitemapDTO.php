<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class SitemapDTO
{
    /**
     * @param list<SitemapLinkDTO> $items
     */
    public function __construct(
        public array $items,
    ) {
    }
}
