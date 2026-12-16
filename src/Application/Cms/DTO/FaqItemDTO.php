<?php

declare(strict_types=1);

namespace App\Application\Cms\DTO;

final readonly class FaqItemDTO
{
    public function __construct(
        public ?string $title,
        /** HTML written by the editors of the CMS */
        public ?string $content,
    ) {
    }
}
