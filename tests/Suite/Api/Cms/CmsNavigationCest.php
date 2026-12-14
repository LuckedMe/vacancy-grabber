<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Cms;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function array_map;
use function html_entity_decode;
use function json_decode;
use function preg_match;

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

        // a page link; it is the current page, so it is active; known URLs get an icon
        $I->assertSame(
            ['key' => 'contact-us', 'route' => null, 'url' => '/contact-us', 'title' => 'Contact us', 'active' => true, 'prependIcon' => 'mdi-email-plus-outline', 'target' => null, 'items' => []],
            $items[0],
        );

        // a group without a link, with a page and an external link
        $I->assertNull($items[1]['url']);
        $I->assertFalse($items[1]['active']);
        $I->assertNull($items[1]['prependIcon']);
        $I->assertSame(
            [
                ['About us', '/about-us', false, 'mdi-book-open-page-variant-Outline'],
                ['Djinni', 'https://djinni.co/jobs/', false, null],
            ],
            array_map(static fn (array $item): array => [$item['title'], $item['url'], $item['active'], $item['prependIcon']], $items[1]['items']),
        );
    }

    /**
     * @return list<array<string, mixed>> the ":items" prop of the <app-recursive-menu> tag
     */
    private function menuItems(string $html): array
    {
        preg_match('#<app-recursive-menu\s+:items="([^"]*)"#', $html, $matches);

        return json_decode(html_entity_decode($matches[1] ?? '[]', ENT_QUOTES | ENT_HTML5), true, flags: JSON_THROW_ON_ERROR);
    }
}
