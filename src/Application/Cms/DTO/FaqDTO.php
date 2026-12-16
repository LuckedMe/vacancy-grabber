<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class FaqDTO
{
    /**
     * @param list<FaqItemDTO> $items
     */
    public function __construct(
        public ?string $title,
        public array $items,
    ) {
    }
}
