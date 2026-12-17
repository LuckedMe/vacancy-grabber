<?php

declare(strict_types=1);

namespace App\Application\Cms\MessageHandler\Query;

use App\Application\Cms\DTO\SitemapDTO;
use App\Application\Cms\DTO\SitemapEntryDTO;
use App\Application\Cms\DTO\SitemapLinkDTO;
use App\Application\Cms\Message\Query\GetSitemapQuery;
use App\Application\Cms\SitemapProvider;
use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Application\Shared\Locale\LocalePathPrefix;

use function str_starts_with;
use function strlen;
use function substr;

/**
 * The tree of links of the sitemap. A page that is hidden (not indexed) or has no title is left out, its children
 * take its place.
 */
final readonly class GetSitemapHandler implements QueryHandlerInterface
{
    private const string AUTH_SLUG = 'auth-';

    public function __construct(
        private SitemapProvider $sitemapProvider,
        private LocalePathPrefix $prefixes,
    ) {
    }

    public function __invoke(GetSitemapQuery $query): SitemapDTO
    {
        return new SitemapDTO($this->links(
            $this->sitemapProvider->entries(),
            $this->sitemapProvider->titles(),
            $this->prefixes->forLocale($query->locale),
        ));
    }

    /**
     * @param list<SitemapEntryDTO> $entries
     * @param array<string, string> $titles
     *
     * @return list<SitemapLinkDTO>
     */
    private function links(array $entries, array $titles, string $prefix): array
    {
        $links = [];

        foreach ($entries as $entry) {
            $children = $this->links($entry->children, $titles, $prefix);
            $title    = $titles[$entry->slug ?? ''] ?? '';

            if (!$entry->indexed || $entry->slug === null || $title === '') {
                $links = [...$links, ...$children];

                continue;
            }

            $links[] = new SitemapLinkDTO($title, $this->href($entry->slug, $entry->isHomepage, $prefix), $children);
        }

        return $links;
    }

    /** The address of the page in the app: the home and the account screens have their own. */
    private function href(string $slug, bool $isHomepage, string $prefix): string
    {
        if ($isHomepage || $slug === 'homepage') {
            return $prefix === '' ? '/' : $prefix;
        }

        if (str_starts_with($slug, self::AUTH_SLUG)) {
            return $prefix . '/auth/' . substr($slug, strlen(self::AUTH_SLUG));
        }

        return $prefix . '/' . $slug;
    }
}
