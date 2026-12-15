<?php

declare(strict_types=1);

namespace App\Application\Shared\Locale;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function array_find;
use function str_replace;
use function strcasecmp;
use function strtok;
use function strtolower;

/**
 * The languages the application is translated into (env LOCALES, DEFAULT_LOCALE).
 */
final readonly class SupportedLocales
{
    /**
     * @param list<string> $locales
     */
    public function __construct(
        #[Autowire(param: 'locales')]
        private array $locales,
        #[Autowire(param: 'default_locale')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return $this->locales;
    }

    public function default(): string
    {
        return $this->defaultLocale;
    }

    /**
     * The first candidate that is supported, either exactly or by its language ("uk", "uk-UA" give "uk_UA"),
     * else the default locale. Candidates are free text from clients.
     */
    public function resolve(?string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            if ($candidate !== null && $locale = $this->match(str_replace('-', '_', $candidate))) {
                return $locale;
            }
        }

        return $this->defaultLocale;
    }

    /** Whether the text names one of the languages (`uk_UA`, `uk-ua` and `uk` do; `de_DE` and `*` do not). */
    public function supports(?string $candidate): bool
    {
        return $candidate !== null && $this->match(str_replace('-', '_', $candidate)) !== null;
    }

    private function match(string $candidate): ?string
    {
        $language = static fn (string $locale): string => strtolower((string) strtok($locale, '_'));

        return array_find($this->locales, static fn (string $locale): bool => strcasecmp($locale, $candidate) === 0)
            ?? array_find($this->locales, static fn (string $locale): bool => $candidate !== '' && $language($locale) === $language($candidate));
    }
}
