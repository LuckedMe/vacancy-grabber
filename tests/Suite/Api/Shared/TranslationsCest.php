<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Shared;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

class TranslationsCest
{
    public function theTextsOfTheWebAppArePublic(ApiTester $I): void
    {
        $I->sendGet('/api/translations/en_GB');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['locale' => 'en_GB', 'messages' => ['LOCALE' => ['LABEL' => 'Language']]]);
        $I->seeHttpHeader('Cache-Control');
        $I->assertStringContainsString('public', (string) $I->grabHttpHeader('Cache-Control'));
        $I->assertStringContainsString('max-age=', (string) $I->grabHttpHeader('Cache-Control'));
    }

    public function everyConfiguredLanguageIsServed(ApiTester $I): void
    {
        foreach (['uk_UA', 'ru_UA'] as $locale) {
            $I->sendGet("/api/translations/{$locale}");

            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContainsJson(['locale' => $locale]);
            // a text that is not translated yet still comes, in the default language
            $I->seeResponseJsonMatchesJsonPath('$.messages.LOCALE.LABEL');
        }
    }

    public function theTextsComeInTheLanguageOfTheRequest(ApiTester $I): void
    {
        $I->sendGet('/api/translations/uk_UA');
        $I->seeResponseContainsJson(['messages' => ['LOCALE' => ['LABEL' => 'Мова']]]);

        $I->sendGet('/api/translations/ru_UA');
        $I->seeResponseContainsJson(['messages' => ['LOCALE' => ['LABEL' => 'Язык']]]);
    }

    public function otherLanguagesAreNotFound(ApiTester $I): void
    {
        foreach (['de_DE', 'uk', 'xx'] as $locale) {
            $I->sendGet("/api/translations/{$locale}");

            $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        }
    }
}
