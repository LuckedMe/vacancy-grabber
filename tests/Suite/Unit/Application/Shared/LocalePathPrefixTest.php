<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Shared;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use Codeception\Test\Unit;

final class LocalePathPrefixTest extends Unit
{
    public function testTheDefaultLanguageHasNoPrefixAndTheOthersAreLowercaseWithDashes(): void
    {
        $prefix = $this->prefix();

        $this->assertSame('', $prefix->forLocale('en_GB'));
        $this->assertSame('/uk-ua', $prefix->forLocale('uk_UA'));
        $this->assertSame('/ru-ua', $prefix->forLocale('ru_UA'));
    }

    public function testAnUnsupportedLanguageFallsBackToTheDefaultPrefix(): void
    {
        $this->assertSame('', $this->prefix()->forLocale('xx_XX'));
    }

    public function testAllGivesEveryLanguageItsPrefix(): void
    {
        $this->assertSame(['en_GB' => '', 'uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'], $this->prefix()->all());
    }

    public function testThePrefixOfAPathNamesItsLanguage(): void
    {
        $prefix = $this->prefix();

        $this->assertSame('uk_UA', $prefix->localeOf('/uk-ua/about-us'));
        $this->assertSame('uk_UA', $prefix->localeOf('/uk-ua'));
        $this->assertSame('ru_UA', $prefix->localeOf('/ru-ua/vacancies'));
        $this->assertSame('en_GB', $prefix->localeOf('/about-us'));
        $this->assertSame('en_GB', $prefix->localeOf('/'));
        $this->assertSame('en_GB', $prefix->localeOf('/uk-uax'));
        $this->assertSame('en_GB', $prefix->localeOf('/uk-UA/about-us'));
    }

    private function prefix(): LocalePathPrefix
    {
        return new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB'));
    }

    public function testWithoutPrefixGivesTheAddressOfTheDefaultLanguage(): void
    {
        $prefixes = new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB'));

        $this->assertSame('/vacancies', $prefixes->withoutPrefix('/uk-ua/vacancies'));
        $this->assertSame('/auth/login', $prefixes->withoutPrefix('/ru-ua/auth/login'));
        $this->assertSame('/', $prefixes->withoutPrefix('/uk-ua'));
        $this->assertSame('/vacancies', $prefixes->withoutPrefix('/vacancies'));
        $this->assertSame('/', $prefixes->withoutPrefix('/'));
        $this->assertSame('/uk-uax', $prefixes->withoutPrefix('/uk-uax'));
        $this->assertSame('/uk-UA/about-us', $prefixes->withoutPrefix('/uk-UA/about-us'));
    }
}
