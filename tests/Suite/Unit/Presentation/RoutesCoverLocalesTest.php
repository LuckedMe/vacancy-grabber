<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use Codeception\Test\Unit;
use Symfony\Component\Yaml\Yaml;

use function dirname;
use function file_get_contents;
use function json_decode;
use function ltrim;
use function preg_match;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * The prefixes in `config/routes.yaml` and `config/packages/security.yaml` are written out by hand: they must name
 * every language of LOCALES the way LocalePathPrefix does, or a language has pages that are not found or not public.
 */
final class RoutesCoverLocalesTest extends Unit
{
    public function testTheRoutesFileHasThePrefixOfEveryLanguage(): void
    {
        $routes = Yaml::parseFile($this->root() . '/config/routes.yaml');

        $this->assertSame($this->prefixes()->all(), $routes['web_controllers']['prefix'], 'config/routes.yaml web_controllers prefix');
        $this->assertSame($this->prefixes()->all(), $routes['cms_routes']['prefix'], 'config/routes.yaml cms_routes prefix');
    }

    public function testTheAccessRulesKnowThePrefixOfEveryLanguage(): void
    {
        $security = file_get_contents($this->root() . '/config/packages/security.yaml');

        foreach ($this->prefixes()->all() as $locale => $prefix) {
            if ($prefix !== '') {
                $this->assertStringContainsString(ltrim($prefix, '/'), $security, 'config/packages/security.yaml has no rule for ' . $locale);
            }
        }
    }

    private function prefixes(): LocalePathPrefix
    {
        preg_match('~^LOCALES=(.+)$~m', (string) file_get_contents($this->root() . '/.env'), $locales);
        preg_match('~^DEFAULT_LOCALE=(.+)$~m', (string) file_get_contents($this->root() . '/.env'), $default);

        return new LocalePathPrefix(new SupportedLocales(
            (array) json_decode(trim($locales[1], '\'"'), true, 512, JSON_THROW_ON_ERROR),
            trim($default[1], '\'"'),
        ));
    }

    private function root(): string
    {
        return dirname(__DIR__, 4);
    }
}
