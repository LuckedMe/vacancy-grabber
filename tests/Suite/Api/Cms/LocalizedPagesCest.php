<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function array_combine;
use function html_entity_decode;
use function json_decode;
use function preg_match;

/**
 * CMS pages at the address of their language, with the fake CMS (the web suite uses the real one, which throttles).
 * The address decides: the browser's language does not change it.
 */
class LocalizedPagesCest
{
    public function _before(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'text/html');
        $I->haveHttpHeader('Content-Type', 'text/html');
        $I->stopFollowingRedirects();
    }

    public function theDefaultLanguageHasNoPrefix(ApiTester $I): void
    {
        $I->sendGet('/contact-us');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('<title>Contact us</title>');
        $I->seeResponseContains('lang="en_GB"');
    }

    public function aPrefixShowsThePageInThatLanguage(ApiTester $I): void
    {
        foreach (['uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'] as $locale => $prefix) {
            $I->sendGet($prefix . '/contact-us');

            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContains("<title>Contact us-{$locale}</title>");
            $I->seeResponseContains("lang=\"{$locale}\"");
        }
    }

    public function theAddressWinsOverTheBrowserAndTheCookie(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept-Language', 'uk_UA');
        $I->haveCookie('locale', 'ru_UA');
        $I->sendGet('/contact-us');

        $I->seeResponseContains('<title>Contact us</title>');
        $I->seeResponseContains('lang="en_GB"');

        $I->haveHttpHeader('Accept-Language', 'en_GB');
        $I->sendGet('/uk-ua/contact-us');

        $I->seeResponseContains('<title>Contact us-uk_UA</title>');
    }

    public function theHomeOfALanguageIsItsPrefix(ApiTester $I): void
    {
        foreach (['uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'] as $locale => $prefix) {
            $I->sendGet($prefix);

            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContains("lang=\"{$locale}\"");
        }
    }

    public function theRootSendsAVisitorWhoChoseALanguageToItsHome(ApiTester $I): void
    {
        $I->haveCookie('locale', 'uk_UA');
        $I->sendGet('/');
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', '/uk-ua');
    }

    public function theCookieIsAChoiceThatBeatsTheBrowser(ApiTester $I): void
    {
        $I->haveCookie('locale', 'en_GB');
        $I->haveHttpHeader('Accept-Language', 'ru');
        $I->sendGet('/');

        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function withoutAChoiceTheBrowserDecidesTheRoot(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept-Language', 'ru');
        $I->sendGet('/');
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', '/ru-ua');

        $I->forgetCookies();
        $I->haveHttpHeader('Accept-Language', 'de');
        $I->sendGet('/');
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function theRootOfALanguageDoesNotRedirectAgain(ApiTester $I): void
    {
        $I->haveCookie('locale', 'uk_UA');
        $I->sendGet('/ru-ua');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('lang="ru_UA"');
    }

    public function aPageRemembersItsLanguageInTheCookie(ApiTester $I): void
    {
        $I->sendGet('/uk-ua/contact-us');
        $I->assertCount(1, $I->grabSetCookies('locale'));
        $I->assertStringContainsString('locale=uk_UA', $I->grabSetCookies('locale')[0]);

        // the browser keeps it now: nothing to set again
        $I->sendGet('/uk-ua/contact-us');
        $I->assertSame([], $I->grabSetCookies('locale'));

        $I->sendGet('/contact-us');
        $I->assertStringContainsString('locale=en_GB', $I->grabSetCookies('locale')[0]);
    }

    public function thePageCarriesTheLanguagePrefixesForTheLanguageMenu(ApiTester $I): void
    {
        $I->sendGet('/uk-ua/auth/login');

        preg_match('~<html[^>]*\bdata-locale-prefixes="([^"]*)"~', $I->grabResponse(), $match);

        $I->assertEqualsCanonicalizing(
            ['en_GB' => '', 'uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'],
            json_decode(html_entity_decode($match[1] ?? 'null'), true),
        );
    }

    public function everyLocalizedPageLinksItsOtherLanguagesAndItself(ApiTester $I): void
    {
        $expected = [
            'en-GB'     => 'http://localhost/contact-us',
            'uk-UA'     => 'http://localhost/uk-ua/contact-us',
            'ru-UA'     => 'http://localhost/ru-ua/contact-us',
            'x-default' => 'http://localhost/contact-us',
        ];

        foreach (['/contact-us' => 'http://localhost/contact-us', '/uk-ua/contact-us' => 'http://localhost/uk-ua/contact-us'] as $path => $own) {
            $I->sendGet($path);
            $html = $I->grabResponse();

            preg_match_all('~<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">~', $html, $links);
            // the order of the languages is the order of LOCALES: it does not matter here
            $I->assertEqualsCanonicalizing($expected, array_combine($links[1], $links[2]), $path);

            preg_match_all('~<link rel="canonical" href="([^"]+)">~', $html, $canonical);
            $I->assertSame([$own], $canonical[1], $path);
        }
    }

    public function theLanguageHomeAndTheAppPagesAreLinkedToo(ApiTester $I): void
    {
        $I->sendGet('/ru-ua');
        $I->seeResponseContains('<link rel="alternate" hreflang="uk-UA" href="http://localhost/uk-ua">');
        $I->seeResponseContains('<link rel="canonical" href="http://localhost/ru-ua">');

        $I->sendGet('/uk-ua/auth/login');
        $I->seeResponseContains('<link rel="alternate" hreflang="en-GB" href="http://localhost/auth/login">');
    }

    public function addressesWithoutALanguageHaveNoAlternates(ApiTester $I): void
    {
        $I->sendGet('/admin/login');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->dontSeeResponseContains('hreflang');
        $I->dontSeeResponseContains('rel="canonical"');

        $I->sendGet('/auth/logout');
        $I->dontSeeResponseContains('hreflang');
    }
}
