<?php

declare(strict_types=1);

namespace App\Application\Shared\DTO\Navigation;

readonly class NavigationDTO
{
    public function __construct(
        public ?string $key,
        public ?string $route,
        public ?string $url,
        public ?string $title,
        public ?bool $active = false,
        public ?string $prependIcon = null,
        public ?string $target = null,
        /** @var NavigationDTO[] $items */
        public ?array $items = [],
    ) {
    }
}
