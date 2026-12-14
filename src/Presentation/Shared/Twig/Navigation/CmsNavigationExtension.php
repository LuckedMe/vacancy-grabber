<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig\Navigation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use LuckedMe\CmsClientBundle\DTO\Data\NavigationDTO as CmsNavigationDTO;
use LuckedMe\CmsClientBundle\Service\SiteService;
use Twig\TwigFunction;

use function in_array;

class CmsNavigationExtension extends AbstractNavigationExtension
{
    public function __construct(
        private readonly SiteService $siteService,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('getCmsMainNavigation', [$this, 'getCmsMainNavigation']),
        ];
    }

    /**
     * @return array<int, NavigationDTO>
     */
    public function getCmsMainNavigation(): array
    {
        return $this->convertCmsNavigation($this->siteService->getSite()?->mainNavigation ?? []);
    }

    /**
     * Converts the CMS navigation tree into the project's navigation DTOs, so the CMS menu renders like the header navigation.
     *
     * @param array<int, CmsNavigationDTO> $cmsItems
     *
     * @return array<int, NavigationDTO>
     */
    private function convertCmsNavigation(array $cmsItems): array
    {
        $user        = $this->tokenStorage->getToken()?->getUser();
        $currentPath = $this->requestStack->getMainRequest()?->getPathInfo();
        $items       = [];

        /** @see assets/js/component/general/app-header/store.ts::iconsMap */
        $prependIcons = [
            '/'           => 'mdi-home-outline',
            '/about-us'   => 'mdi-book-open-page-variant-Outline',
            '/contact-us' => 'mdi-email-plus-outline',
            '/dashboard'  => 'mdi-monitor-dashboard',
            '/vacancies'  => 'mdi-source-pull',
            '/sources'    => 'mdi-play-list-edit',
            '/grab-logs'  => 'mdi-bookmark-outline',
        ];

        foreach ($cmsItems as $index => $cmsItem) {
            $href = $cmsItem->link?->href;

            // skip
            if (!$user && in_array($href, ['/dashboard', '/sources', '/grab-logs'], true)) {
                continue;
            }

            // skip vacancies children
            if (!$user && $href === '/vacancies') {
                $children = [];
            } else {
                $children = $this->convertCmsNavigation($cmsItem->children);
            }

            $items[] = new NavigationDTO(
                key: $cmsItem->link?->slug ?? $href ?? 'cms-' . $index . '-' . $cmsItem->title,
                route: null,
                url: $href,
                title: $cmsItem->title,
                // internal links only: an external URL never matches the current path
                active: $href !== null && $currentPath !== null && $href === $currentPath,
                prependIcon: $prependIcons[$href] ?? null,
                target: $cmsItem->link?->target->value ?? null,
                items: $children,
            );
        }

        return $items;
    }
}
