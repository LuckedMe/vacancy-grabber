<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Routing;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use App\Presentation\Shared\Routing\LocalizedRoutesCheck;
use App\Tests\Support\ApiTester;
use Symfony\Component\Routing\RouterInterface;

use function array_slice;
use function count;

/**
 * The web addresses come from `LOCALES` (config/routes_web.php): the compiled routes have to be the ones of the
 * environment, or a language has pages that are not found.
 */
class LocalizedRoutesCest
{
    public function theRoutesAreTheOnesOfTheLanguagesOfTheEnvironment(ApiTester $I): void
    {
        $I->assertSame([], $I->grabService(LocalizedRoutesCheck::class)->problems());
        $I->assertSame('web.homepage', $I->grabService('router')->match('/')['_route']);
    }

    public function everyLanguageHasItsPrefixOnTheWebRoutes(ApiTester $I): void
    {
        /** @var RouterInterface $router */
        $router   = $I->grabService('router');
        $locales  = $I->grabService(SupportedLocales::class);
        $prefixes = $I->grabService(LocalePathPrefix::class);

        foreach ($locales->all() as $locale) {
            $home  = $router->getRouteCollection()->get('web.homepage.' . $locale);
            $about = $router->getRouteCollection()->get('web.cms.' . $locale);

            $I->assertNotNull($home, "web.homepage.{$locale}");
            $I->assertSame($prefixes->forLocale($locale) ?: '/', $home->getPath());
            $I->assertNotNull($about, "the CMS catch-all of {$locale}");
            $I->assertStringStartsWith($prefixes->forLocale($locale) . '/', $about->getPath());
        }
    }

    public function theCatchAllOfTheCmsStaysTheLastOfTheWebRoutes(ApiTester $I): void
    {
        $names = array_keys($I->grabService('router')->getRouteCollection()->all());
        $cms   = array_values(array_filter($names, static fn (string $name): bool => str_starts_with($name, 'web.cms.')));

        $I->assertNotEmpty($cms);
        $I->assertSame($cms, array_slice($names, -count($cms)), 'the CMS routes are the last ones');
    }
}
