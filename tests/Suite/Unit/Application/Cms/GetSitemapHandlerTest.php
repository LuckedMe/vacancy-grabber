<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Cms;

use App\Application\Cms\DTO\SitemapEntryDTO;
use App\Application\Cms\DTO\SitemapLinkDTO;
use App\Application\Cms\Message\Query\GetSitemapQuery;
use App\Application\Cms\MessageHandler\Query\GetSitemapHandler;
use App\Application\Cms\SitemapProvider;
use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use Codeception\Test\Unit;

class GetSitemapHandlerTest extends Unit
{
    private const array TITLES = [
        'about-us'             => 'About us',
        'auth-login'           => 'Log in',
        'auth-forgot-password' => 'Forgot password',
        'start'                => 'Home',
        'child'                => 'Child',
        'other'                => 'Other',
        'hidden'               => 'Hidden',
    ];

    public function testLinksFollowTheAddressesOfTheApp(): void
    {
        $this->assertEquals([
            new SitemapLinkDTO('Home', '/'),
            new SitemapLinkDTO('About us', '/about-us'),
            new SitemapLinkDTO('Log in', '/auth/login'),
            new SitemapLinkDTO('Forgot password', '/auth/forgot-password'),
        ], $this->sitemap('en_GB', [
            new SitemapEntryDTO('start', true, true),
            new SitemapEntryDTO('about-us', false, true),
            new SitemapEntryDTO('auth-login', false, true),
            new SitemapEntryDTO('auth-forgot-password', false, true),
        ]));
    }

    public function testLinksCarryTheLanguage(): void
    {
        $this->assertEquals([
            new SitemapLinkDTO('Home', '/uk-ua'),
            new SitemapLinkDTO('About us', '/uk-ua/about-us', [new SitemapLinkDTO('Child', '/uk-ua/child')]),
        ], $this->sitemap('uk_UA', [
            new SitemapEntryDTO('start', true, true),
            new SitemapEntryDTO('about-us', false, true, [new SitemapEntryDTO('child', false, true)]),
        ]));
    }

    public function testHiddenAndUntitledEntriesPassTheirChildrenUp(): void
    {
        $this->assertEquals([
            new SitemapLinkDTO('Child', '/child'),
            new SitemapLinkDTO('Other', '/other'),
        ], $this->sitemap('en_GB', [
            new SitemapEntryDTO('hidden', false, false, [new SitemapEntryDTO('child', false, true)]),
            new SitemapEntryDTO('no-title', false, true, [new SitemapEntryDTO('other', false, true)]),
            new SitemapEntryDTO(null, false, true),
        ]));
    }

    /**
     * @param list<SitemapEntryDTO> $entries
     *
     * @return list<SitemapLinkDTO>
     */
    private function sitemap(string $locale, array $entries): array
    {
        $provider = $this->createStub(SitemapProvider::class);
        $provider->method('entries')->willReturn($entries);
        $provider->method('titles')->willReturn(self::TITLES);

        $handler = new GetSitemapHandler($provider, new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA'], 'en_GB')));

        return $handler(new GetSitemapQuery($locale))->items;
    }
}
