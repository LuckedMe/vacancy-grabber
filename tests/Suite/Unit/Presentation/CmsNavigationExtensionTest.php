<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Cms\DTO\MenuItemDTO;
use App\Application\Cms\SiteProvider;
use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use App\Presentation\Shared\Twig\Navigation\CmsNavigationExtension;
use Codeception\Test\Unit;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_map;

class CmsNavigationExtensionTest extends Unit
{
    public function testAGuestDoesNotSeeThePagesOfAUser(): void
    {
        $items = $this->extension([
            new MenuItemDTO('Dashboard', '/dashboard', null, null),
            new MenuItemDTO('Vacancies', '/vacancies', null, null, [new MenuItemDTO('Notes', '/notes', null, null)]),
            new MenuItemDTO('About', '/about-us', 'about-us', '_blank'),
        ])->getCmsMainNavigation();

        $this->assertSame(['Vacancies', 'About'], array_map(static fn ($item) => $item->title, $items));
        $this->assertSame([], $items[0]->items);
        $this->assertSame('about-us', $items[1]->key);
        $this->assertSame('_blank', $items[1]->target);
        $this->assertTrue($items[1]->active);
    }

    public function testACmsWithoutAMenuGivesNone(): void
    {
        $this->assertSame([], $this->extension([])->getCmsMainNavigation());
    }

    /** @param list<MenuItemDTO> $menu */
    private function extension(array $menu): CmsNavigationExtension
    {
        $site = $this->createStub(SiteProvider::class);
        $site->method('mainNavigation')->willReturn($menu);

        $requests = new RequestStack();
        $requests->push(Request::create('/about-us'));

        $extension = new CmsNavigationExtension($site, new LocalePathPrefix(new SupportedLocales(['en_GB'], 'en_GB')));
        $extension->initRequired(
            $this->createStub(RouterInterface::class),
            $requests,
            $this->createStub(TranslatorInterface::class),
            $this->createStub(TokenStorageInterface::class),
        );

        return $extension;
    }
}
