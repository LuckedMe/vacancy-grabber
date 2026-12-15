<?php

declare(strict_types=1);

namespace App\Application\Shared\Locale;

use function array_find_key;
use function in_array;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;

/**
 * The part of a web address that names the language: none for the default language, `/uk-ua` for `uk_UA`.
 * The one rule of the address of a language: `config/routes_web.php` builds the route prefixes with it (through
 * LocalizedRoutePrefixes), and code that may not use the router (messages, the language switch) uses it directly.
 */
final readonly class LocalePathPrefix
{
    public function __construct(
        private SupportedLocales $locales,
    ) {
    }

    public function forLocale(string $locale): string
    {
        if ($locale === $this->locales->default() || !in_array($locale, $this->locales->all(), true)) {
            return '';
        }

        return '/' . strtolower(str_replace('_', '-', $locale));
    }

    /**
     * @return array<string, string> language => prefix
     */
    public function all(): array
    {
        $all = [];

        foreach ($this->locales->all() as $locale) {
            $all[$locale] = $this->forLocale($locale);
        }

        return $all;
    }

    /** The language a path is in: the one whose prefix it starts with, else the default language. */
    public function localeOf(string $path): string
    {
        $locale = array_find_key(
            $this->all(),
            static fn (string $prefix): bool => $prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix . '/')),
        );

        return $locale ?? $this->locales->default();
    }

    /** The address in the default language: `/uk-ua/vacancies` is `/vacancies`, `/uk-ua` is `/`; any other address stays. */
    public function withoutPrefix(string $path): string
    {
        $prefix = $this->forLocale($this->localeOf($path));

        return $prefix === '' ? $path : (substr($path, strlen($prefix)) ?: '/');
    }
}
