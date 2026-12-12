<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig\Navigation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use Twig\TwigFunction;

class BreadcrumbsExtension extends AbstractNavigationExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('getBreadcrumbs', [$this, 'getBreadcrumbs']),
        ];
    }

    /**
     * @return list<array{title: ?string, href: ?string, disabled: bool}>
     */
    public function getBreadcrumbs(array $items = []): array
    {
        return $this->resolveBreadcrumbs($items);
    }

    /**
     * The path from the top of the navigation to its active item, in the format of v-breadcrumbs items;
     * empty when no item is active. The current page (the last item) is not a link.
     *
     * @param array<int, NavigationDTO> $items
     *
     * @return list<array{title: ?string, href: ?string, disabled: bool}>
     */
    protected function resolveBreadcrumbs(array $items): array
    {
        foreach ($items as $item) {
            if ($item->active) {
                return [['title' => $item->title, 'href' => null, 'disabled' => true]];
            }

            $trail = $this->resolveBreadcrumbs($item->items ?? []);

            if ($trail) {
                return [['title' => $item->title, 'href' => $item->url, 'disabled' => false], ...$trail];
            }
        }

        return [];
    }
}
