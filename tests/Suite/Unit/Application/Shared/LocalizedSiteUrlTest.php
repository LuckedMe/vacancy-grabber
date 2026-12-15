<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Shared;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use Codeception\Test\Unit;

final class LocalizedSiteUrlTest extends Unit
{
    public function testTheAddressOfAPageInTheLanguageOfTheRecipient(): void
    {
        $url = $this->url('https://example.test/');

        $this->assertSame('https://example.test/auth/reset-password#abc', $url->to('/auth/reset-password#abc', 'en_GB'));
        $this->assertSame('https://example.test/uk-ua/vacancies?not-viewed', $url->to('/vacancies?not-viewed', 'uk_UA'));
        $this->assertSame('https://example.test/ru-ua/sources', $url->to('/sources', 'ru_UA'));
    }

    public function testAnUnknownLanguageGetsTheDefaultAddress(): void
    {
        $this->assertSame('https://example.test/sources', $this->url('https://example.test')->to('/sources', 'de_DE'));
    }

    public function testTheHomeOfALanguageIsItsPrefix(): void
    {
        $this->assertSame('https://example.test/uk-ua', $this->url('https://example.test/')->to('/', 'uk_UA'));
        $this->assertSame('https://example.test', $this->url('https://example.test/')->to('/', 'en_GB'));
    }

    private function url(string $defaultUri): LocalizedSiteUrl
    {
        return new LocalizedSiteUrl($defaultUri, new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB')));
    }
}
