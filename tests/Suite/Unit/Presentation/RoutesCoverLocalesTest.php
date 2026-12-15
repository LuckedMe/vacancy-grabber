<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use App\Presentation\Shared\Routing\LocalizedRoutePrefixes;
use Codeception\Test\Unit;

use function dirname;
use function explode;
use function file_get_contents;
use function implode;
use function json_decode;
use function preg_match;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * The web routes take their languages from the env LOCALES (config/routes_web.php), the `access_control` rules of
 * `config/packages/security.yaml` take any prefix of the shape of ours: every language of LOCALES has to be of it, or a
 * language has pages that are not found or not public.
 */
final class RoutesCoverLocalesTest extends Unit
{
    /** The optional language prefix in the `access_control` rules. */
    private const string ACCESS_PREFIX = '^(/[a-z]{2}-[a-z]{2})?';

    public function testNoLanguageIsWrittenOutInTheRoutesFiles(): void
    {
        // the languages are the env LOCALES only (config/routes_web.php), not a list in the YAML or the PHP
        $routes = $this->code('/config/routes.yaml');
        $php    = $this->code('/config/routes_web.php');

        foreach ([$routes, $php] as $code) {
            $this->assertDoesNotMatchRegularExpression('~uk[-_](ua|UA)|ru[-_](ua|UA)|en[-_](gb|GB)~', $code);
        }

        $this->assertStringNotContainsString('prefix:', $routes);
        $this->assertStringContainsString('routes_web.php', $routes);
        $this->assertStringContainsString('LocalizedRoutePrefixes::fromEnvironment()', $php);
    }

    public function testTheRoutesFileUsesTheRuleOfLocalePathPrefix(): void
    {
        $this->assertSame($this->prefixes()->all(), LocalizedRoutePrefixes::fromValues($this->envValue('LOCALES'), $this->envValue('DEFAULT_LOCALE')));
    }

    public function testTheAccessRulesTakeAnyPrefixOfTheShapeOfOurs(): void
    {
        $security = file_get_contents($this->root() . '/config/packages/security.yaml');

        // the rules use one pattern for the language of an address, not a list of the languages
        $this->assertStringContainsString(self::ACCESS_PREFIX . '/auth/profile', $security);
        $this->assertStringNotContainsString('(/uk-ua|/ru-ua)', $security);

        // so every prefix of LOCALES has to be of its shape: two letters, '-', two letters
        foreach ($this->prefixes()->all() as $locale => $prefix) {
            if ($prefix !== '') {
                $this->assertSame(1, preg_match('~^/[a-z]{2}-[a-z]{2}$~', $prefix), "the prefix of {$locale} does not fit the access rules of config/packages/security.yaml");
            }
        }
    }

    private function prefixes(): LocalePathPrefix
    {
        return new LocalePathPrefix(new SupportedLocales(
            (array) json_decode($this->envValue('LOCALES'), true, 512, JSON_THROW_ON_ERROR),
            $this->envValue('DEFAULT_LOCALE'),
        ));
    }

    private function envValue(string $name): string
    {
        preg_match('~^' . $name . '=(.+)$~m', (string) file_get_contents($this->root() . '/.env'), $match);

        return trim($match[1], '\'"');
    }

    /** A file of the project without its comments. */
    private function code(string $file): string
    {
        $lines = [];

        foreach (explode("\n", (string) file_get_contents($this->root() . $file)) as $line) {
            $line = (string) preg_replace('~\s+(//|#)\s.*$~', '', $line);

            if (!preg_match('~^\s*(#|//|/\*|\*)~', $line)) {
                $lines[] = $line;
            }
        }

        return implode("\n", $lines);
    }

    private function root(): string
    {
        return dirname(__DIR__, 4);
    }
}
