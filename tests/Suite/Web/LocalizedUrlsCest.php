<?php

declare(strict_types=1);

namespace App\Tests\Suite\Web;

use App\Tests\Support\WebTester;

use function preg_match;

/**
 * Pages that do not need the CMS: the web suite uses the real one, which throttles. The CMS pages are in
 * Api/Cms/LocalizedPagesCest.
 *
 * The address names the language: no prefix for the default one, `/uk-ua` and `/ru-ua` for the others, and the
 * address wins over a cookie, a saved language or the browser.
 */
class LocalizedUrlsCest
{
    public function theDefaultLanguageHasNoPrefix(WebTester $I): void
    {
        $I->amOnPage('/auth/login');

        $I->seeResponseCodeIs(200);
        $this->seeLanguage($I, 'en_GB');
    }

    public function aLanguagePrefixShowsThePageInThatLanguage(WebTester $I): void
    {
        $I->amOnPage('/uk-ua/auth/login');
        $I->seeResponseCodeIs(200);
        $this->seeLanguage($I, 'uk_UA');

        $I->amOnPage('/ru-ua/auth/register');
        $I->seeResponseCodeIs(200);
        $this->seeLanguage($I, 'ru_UA');
    }

    public function theAddressWinsOverTheCookie(WebTester $I): void
    {
        $I->setCookie('locale', 'uk_UA');
        $I->amOnPage('/auth/login');

        $this->seeLanguage($I, 'en_GB');

        $I->setCookie('locale', 'en_GB');
        $I->amOnPage('/uk-ua/auth/login');

        $this->seeLanguage($I, 'uk_UA');
    }

    public function anUnknownPrefixIsNotFound(WebTester $I): void
    {
        foreach (['/de-de/about-us', '/uk-UA/about-us', '/uk-ua/about-us/extra'] as $path) {
            $I->amOnPage($path);
            $I->seeResponseCodeIs(404);
        }
    }

    public function aGuestOnAnAddressThatIsNotPublicGoesToTheLoginOfThatLanguage(WebTester $I): void
    {
        $I->amOnPage('/uk-ua/vacancies');
        $I->seeCurrentUrlEquals('/uk-ua/auth/login');
        $this->seeLanguage($I, 'uk_UA');

        $I->amOnPage('/vacancies');
        $I->seeCurrentUrlEquals('/auth/login');
        $this->seeLanguage($I, 'en_GB');

        // a language with no page of that name is still only a slug: the same answer as for any unknown slug
        $I->amOnPage('/de-de');
        $I->seeCurrentUrlEquals('/auth/login');
    }

    public function logoutStaysOneAddress(WebTester $I): void
    {
        $I->amOnPage('/uk-ua/auth/logout');

        $I->seeResponseCodeIs(404);
    }

    private function seeLanguage(WebTester $I, string $locale): void
    {
        preg_match('~<html[^>]*\blang="([^"]*)"~', $I->grabPageSource(), $match);

        $I->assertSame($locale, $match[1] ?? null, 'the language of the page');
    }
}
