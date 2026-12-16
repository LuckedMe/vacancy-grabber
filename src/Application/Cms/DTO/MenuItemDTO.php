<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class MenuItemDTO
{
    /**
     * @param list<MenuItemDTO> $children
     */
    public function __construct(
        public ?string $title,
        /** the address as the editors gave it, in no particular language; null for a group without a link */
        public ?string $href,
        /** the CMS page the link leads to */
        public ?string $slug,
        public ?string $target,
        public array $children = [],
    ) {
    }
}
