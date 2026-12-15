<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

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

        $I->assertSame(
            ['en_GB' => '', 'uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'],
            json_decode(html_entity_decode($match[1] ?? 'null'), true),
        );
    }
}
