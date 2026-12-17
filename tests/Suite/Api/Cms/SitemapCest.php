<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

class SitemapCest
{
    public function _before(ApiTester $I): void
    {
        // the public API is limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function aGuestGetsTheTreeOfThePages(ApiTester $I): void
    {
        $I->sendGet('/api/cms/sitemap');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['items' => [
            ['title' => 'About us', 'href' => '/about-us', 'children' => [
                ['title' => 'Contact us', 'href' => '/contact-us', 'children' => []],
            ]],
        ]]);
        $I->dontSeeResponseContains('Secret');
    }

    public function theSitemapComesInTheLanguageOfThePage(ApiTester $I): void
    {
        $I->haveHttpHeader('X-Locale', 'uk_UA');
        $I->sendGet('/api/cms/sitemap');

        $I->seeResponseContainsJson(['title' => 'About us-uk_UA', 'href' => '/uk-ua/about-us']);
    }
}
