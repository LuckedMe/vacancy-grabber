<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

class CmsLocaleCest
{
    public function pageAndMenuComeInTheLanguageOfTheAddress(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'text/html');
        $I->haveHttpHeader('Content-Type', 'text/html');

        // the address names the language, see LocalizedPagesCest
        foreach (['uk_UA' => ['-uk_UA', '/uk-ua'], 'ru_UA' => ['-ru_UA', '/ru-ua'], 'en_GB' => ['', '']] as $locale => [$suffix, $prefix]) {
            $I->haveHttpHeader('Accept-Language', $locale);
            $I->sendGet($prefix . '/contact-us');

            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContains("<title>Contact us{$suffix}</title>");
            // the menu of the site
            $I->seeResponseContains("More{$suffix}");
        }
    }
}
