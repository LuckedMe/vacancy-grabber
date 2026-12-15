<?php

declare(strict_types=1);

namespace App\Tests\Suite\Web;

use App\Tests\Support\WebTester;

use function json_decode;
use function preg_match;

use const JSON_THROW_ON_ERROR;

/**
 * The texts of the current language are in the page itself, so the screens never show keys when the
 * request for the translations fails or an old copy is cached.
 */
class InlineTranslationsCest
{
    public function thePageCarriesItsTextsInTheLanguageOfTheCookie(WebTester $I): void
    {
        $I->setCookie('locale', 'uk_UA');
        $I->amOnPage('/auth/login');

        $this->assertInline($I, 'uk_UA', 'Мова');
    }

    public function theDefaultLanguageIsInlinedWithoutACookie(WebTester $I): void
    {
        $I->amOnPage('/auth/login');

        $this->assertInline($I, 'en_GB', 'Language');
    }

    public function aMalformedLocaleCookieFallsBackToTheDefault(WebTester $I): void
    {
        $I->setCookie('locale[]', 'x');
        $I->amOnPage('/auth/login');

        $I->seeResponseCodeIs(200);
    }

    private function assertInline(WebTester $I, string $locale, string $label): void
    {
        $html  = $I->grabPageSource();
        $found = preg_match('~<script type="application/json" id="web-translations">(.*?)</script>~s', $html, $match);

        $I->assertSame(1, $found, 'no inline translations in the page');

        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $I->assertSame($locale, $data['locale']);
        $I->assertSame($label, $data['messages']['LOCALE']['LABEL']);
    }
}
