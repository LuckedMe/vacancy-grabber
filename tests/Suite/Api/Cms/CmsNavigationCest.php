<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function array_map;
use function html_entity_decode;
use function json_decode;
use function preg_match_all;

use const ENT_HTML5;
use const ENT_QUOTES;
use const JSON_THROW_ON_ERROR;

/**
 * The header bar of a CMS page renders the CMS main navigation (see FakeCmsHttpClient::MAIN_NAVIGATION).
 */
class CmsNavigationCest
{
    public function headerBarRendersTheCmsMainNavigation(ApiTester $I): void
    {
        $I->sendGet('/contact-us');
        $I->seeResponseCodeIs(HttpCode::OK);

        $items = $this->menuItems($I->grabResponse());
        $I->assertCount(2, $items);

        // a page link; it is the current page, so it is active
        $I->assertSame(
            ['key' => 'contact-us', 'route' => null, 'url' => '/contact-us', 'title' => 'Contact us', 'active' => true, 'prependIcon' => null, 'items' => []],
            $items[0],
        );

        // a group without a link, with a page and an external link
        $I->assertNull($items[1]['url']);
        $I->assertFalse($items[1]['active']);
        $I->assertSame(
            [['About us', '/about-us', false], ['Djinni', 'https://djinni.co/jobs/', false]],
            array_map(static fn (array $item): array => [$item['title'], $item['url'], $item['active']], $items[1]['items']),
        );
    }

    /**
     * @return list<array<string, mixed>> the ":item" props of the top-level <app-recursive-menu-item> tags
     */
    private function menuItems(string $html): array
    {
        preg_match_all('#<app-recursive-menu-item\s+:item="([^"]*)"#', $html, $matches);

        return array_map(
            static fn (string $json): array => json_decode(html_entity_decode($json, ENT_QUOTES | ENT_HTML5), true, flags: JSON_THROW_ON_ERROR),
            $matches[1],
        );
    }
}
