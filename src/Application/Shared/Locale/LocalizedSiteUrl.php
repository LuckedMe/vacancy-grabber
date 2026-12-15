<?php

declare(strict_types=1);

namespace App\Application\Shared\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function rtrim;

/**
 * The address of a page of the site for a recipient outside the browser (a Telegram message): the address names the
 * language, so the page is the one in the language of that person.
 */
final readonly class LocalizedSiteUrl
{
    public function __construct(
        #[Autowire('%env(DEFAULT_URI)%')]
        private string $defaultUri,
        private LocalePathPrefix $prefixes,
    ) {
    }

    /** @param string $path starts with `/`, may carry a query and a fragment: `/vacancies?not-viewed` */
    public function to(string $path, string $locale): string
    {
        // the home of a language is its prefix alone
        return rtrim($this->defaultUri, '/') . $this->prefixes->forLocale($locale) . ($path === '/' ? '' : $path);
    }
}
