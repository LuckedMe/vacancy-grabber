<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use Codeception\Test\Unit;
use Symfony\Component\Yaml\Yaml;

use function array_diff;
use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function basename;
use function count;
use function dirname;
use function explode;
use function file_get_contents;
use function glob;
use function is_array;
use function json_decode;
use function preg_match;
use function preg_match_all;
use function sort;

use const JSON_THROW_ON_ERROR;

/**
 * Every language has the same files, keys and placeholders as the default one, and the plural forms of its grammar
 * (Ukrainian and Russian have three: 1 день, 2 дні, 5 днів), so a text is never missing or broken in one language.
 */
final class TranslationFilesTest extends Unit
{
    private const DEFAULT_LOCALE = 'en_GB';

    public function testEveryLanguageHasTheFilesOfTheDefaultLanguage(): void
    {
        foreach ($this->locales() as $locale) {
            $this->assertSame($this->domains(self::DEFAULT_LOCALE), $this->domains($locale), $locale . ': the set of translation files differs from ' . self::DEFAULT_LOCALE);
        }
    }

    public function testEveryLanguageHasTheKeysOfTheDefaultLanguage(): void
    {
        foreach ($this->locales() as $locale) {
            foreach ($this->domains(self::DEFAULT_LOCALE) as $domain) {
                $expected = array_keys($this->load($domain, self::DEFAULT_LOCALE));
                $actual   = array_keys($this->load($domain, $locale));

                $this->assertSame([], array_values(array_diff($expected, $actual)), "$domain.$locale: keys missing");
                $this->assertSame([], array_values(array_diff($actual, $expected)), "$domain.$locale: keys that the default language does not have");
            }
        }
    }

    public function testEveryLanguageKeepsThePlaceholders(): void
    {
        foreach ($this->locales() as $locale) {
            foreach ($this->domains(self::DEFAULT_LOCALE) as $domain) {
                $default = $this->load($domain, self::DEFAULT_LOCALE);
                $other   = $this->load($domain, $locale);

                foreach ($default as $key => $text) {
                    if (!isset($other[$key])) {
                        continue;
                    }

                    $expected = $this->placeholders($text);

                    foreach ($this->forms($domain, $other[$key]) as $form) {
                        $this->assertSame($expected, $this->placeholders($form), "$domain.$locale $key: placeholders differ from " . self::DEFAULT_LOCALE);
                    }
                }
            }
        }
    }

    public function testPluralTextsHaveTheThreeSlavicForms(): void
    {
        $checked = 0;

        foreach ($this->locales() as $locale) {
            foreach ($this->domains(self::DEFAULT_LOCALE) as $domain) {
                $default = $this->load($domain, self::DEFAULT_LOCALE);
                $other   = $this->load($domain, $locale);

                foreach ($default as $key => $text) {
                    $isPlural = count($this->forms($domain, $text)) > 1;

                    if (!$isPlural || !isset($other[$key])) {
                        continue;
                    }

                    $checked++;
                    $this->assertCount(3, $this->forms($domain, $other[$key]), "$domain.$locale $key: needs three plural forms");
                    $this->assertDoesNotMatchRegularExpression('~\{\d|\]~', $other[$key], "$domain.$locale $key: write the forms without intervals, the language picks them");
                }
            }
        }

        $this->assertGreaterThan(0, $checked, 'no plural text found: the check does not run');
    }

    /**
     * @return list<string>
     */
    private function locales(): array
    {
        preg_match('~^LOCALES=(.+)$~m', (string) file_get_contents($this->root() . '/.env'), $match);
        $all = (array) json_decode(trim($match[1], '\'"'), true, 512, JSON_THROW_ON_ERROR);

        return array_values(array_diff($all, [self::DEFAULT_LOCALE]));
    }

    /**
     * @return list<string>
     */
    private function domains(string $locale): array
    {
        $domains = array_map(
            static fn (string $file): string => explode('.', basename($file))[0],
            glob($this->root() . "/translations/*.$locale.yaml") ?: [],
        );
        sort($domains);

        return $domains;
    }

    /**
     * @return array<string, string>
     */
    private function load(string $domain, string $locale): array
    {
        return $this->flatten(Yaml::parseFile($this->root() . "/translations/$domain.$locale.yaml"));
    }

    /**
     * web is vue-i18n: forms are separated by " | "; the others are Symfony: by "|".
     *
     * @return list<string>
     */
    private function forms(string $domain, string $text): array
    {
        return $domain === 'web' ? explode(' | ', $text) : explode('|', $text);
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('~%[A-Za-z_]+%|\{[A-Za-z_]+\}~', $text, $matches);
        $found = array_values(array_unique($matches[0]));
        sort($found);

        return $found;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, string>
     */
    private function flatten(array $node, string $prefix = ''): array
    {
        $flat = [];

        foreach ($node as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $flat += $this->flatten($value, $path);
            } else {
                $flat[$path] = (string) $value;
            }
        }

        return $flat;
    }

    private function root(): string
    {
        return dirname(__DIR__, 4);
    }
}
