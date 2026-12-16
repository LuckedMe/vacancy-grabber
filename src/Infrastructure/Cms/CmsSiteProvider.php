<?php

declare(strict_types=1);

namespace App\Infrastructure\Cms;

use App\Application\Cms\DTO\MenuItemDTO;
use App\Application\Cms\SiteProvider;
use LuckedMe\CmsClientBundle\DTO\Data\NavigationDTO;
use LuckedMe\CmsClientBundle\Service\SiteService;

use function array_map;
use function array_values;

final readonly class CmsSiteProvider implements SiteProvider
{
    public function __construct(private SiteService $siteService)
    {
    }

    public function mainNavigation(): array
    {
        return $this->toMenuItems($this->siteService->getSite()?->mainNavigation ?? []);
    }

    /**
     * @param array<int, NavigationDTO> $items
     *
     * @return list<MenuItemDTO>
     */
    private function toMenuItems(array $items): array
    {
        return array_values(array_map(
            fn (NavigationDTO $item): MenuItemDTO => new MenuItemDTO(
                title: $item->title,
                href: $item->link?->href,
                slug: $item->link?->slug,
                target: $item->link?->target?->value,
                children: $this->toMenuItems($item->children),
            ),
            $items,
        ));
    }
}
