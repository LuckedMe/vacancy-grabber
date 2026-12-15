<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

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
        $I->haveHttpHeader('Cookie', 'locale=ru_UA');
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
}
