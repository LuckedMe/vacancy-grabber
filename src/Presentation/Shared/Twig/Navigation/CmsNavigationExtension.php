<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig\Navigation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use App\Application\Shared\Locale\LocalePathPrefix;
use LuckedMe\CmsClientBundle\DTO\Data\NavigationDTO as CmsNavigationDTO;
use LuckedMe\CmsClientBundle\Service\SiteService;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Twig\TwigFunction;

use function in_array;
use function str_starts_with;
use function strlen;
use function strtok;
use function substr;

class CmsNavigationExtension extends AbstractNavigationExtension
{
    public function __construct(
        private readonly SiteService $siteService,
        private readonly LocalePathPrefix $prefixes,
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
            // the menu is one list for every language: an address in a language (typed into the CMS or not) is looked up as the address of the default one
            $plain = $href === null ? null : $this->prefixes->withoutPrefix($href);

            // skip
            if (!$user && in_array($plain, ['/dashboard', '/sources', '/grab-logs'], true)) {
                continue;
            }

            // skip vacancies children
            if (!$user && $plain === '/vacancies') {
                $children = [];
            } else {
                $children = $this->convertCmsNavigation($cmsItem->children);
            }

            $url = $this->localize($href);

            $items[] = new NavigationDTO(
                key: $cmsItem->link?->slug ?? $href ?? 'cms-' . $index . '-' . $cmsItem->title,
                route: null,
                url: $url,
                title: $cmsItem->title,
                // internal links only: an external URL never matches the current path
                active: $url !== null && $currentPath !== null && $url === $currentPath,
                prependIcon: $prependIcons[$plain] ?? null,
                target: $cmsItem->link?->target->value ?? null,
                items: $children,
            );
        }

        return $items;
    }

    /**
     * A link typed into the CMS (`/vacancies`) is an address of the app: the address names the language, so it is
     * given the prefix of the language of the current page. An address that has no language (`/api/doc`, an external
     * URL), one that is not a page of the app and one that already has a prefix stay as they are.
     */
    private function localize(?string $href): ?string
    {
        if ($href === null || !str_starts_with($href, '/') || str_starts_with($href, '//')) {
            return $href;
        }

        $path = strtok($href, '?#') ?: '/';

        if ($this->prefixes->withoutPrefix($path) !== $path) {
            return $href;
        }

        try {
            $isPageOfTheApp = isset($this->router->match($path)['_locale']);
        } catch (ExceptionInterface) {
            return $href;
        }

        $prefix = $this->prefixes->forLocale($this->requestStack->getMainRequest()?->getLocale() ?? '');

        if (!$isPageOfTheApp) {
            return $href;
        }

        // the home of a language is its prefix alone, and the home of the default language is '/'
        $localized = $prefix . ($path === '/' ? '' : $path);

        return ($localized === '' ? '/' : $localized) . substr($href, strlen($path));
    }
}
