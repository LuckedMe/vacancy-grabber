<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Application\Cms\DTO\MenuItemDTO;
use App\Infrastructure\Cms\CmsSiteProvider;
use Codeception\Test\Unit;
use LuckedMe\CmsClientBundle\DTOFactory\Data\LinkDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\NavigationDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\SiteService;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class CmsSiteProviderTest extends Unit
{
    public function testTheMainNavigationComesAsMenuItems(): void
    {
        $provider = $this->provider(new JsonMockResponse(['domain' => 'cms.test', 'main_navigation' => [
            ['title' => 'More', 'link' => ['type' => 'none'], 'children' => [
                ['title' => 'Djinni', 'link' => ['type' => 'link', 'url' => 'https://djinni.co/', 'target' => '_blank']],
            ]],
        ]]));

        $this->assertEquals(
            [new MenuItemDTO('More', null, null, null, [
                new MenuItemDTO('Djinni', 'https://djinni.co/', null, '_blank'),
            ])],
            $provider->mainNavigation(),
        );
    }

    /** The menu is on every page: a CMS that does not answer must not take the page down. */
    public function testACmsThatDoesNotAnswerGivesNoMenu(): void
    {
        $this->assertSame([], $this->provider(new JsonMockResponse([], ['http_code' => 500]))->mainNavigation());
    }

    private function provider(JsonMockResponse $site): CmsSiteProvider
    {
        $login = new JsonMockResponse(['token' => 't', 'refresh_token' => 'r', 'refresh_token_expiration' => 2000000000]);
        $auth  = new AuthService(new MockHttpClient($login, 'https://cms.test/'), 'user', 'secret', new TokenDTOFactory());
        $links = new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class));

        return new CmsSiteProvider(new SiteService(
            $auth,
            new SiteDTOFactory(new NavigationDTOFactory($links)),
            new SitemapItemDTOFactory(),
            true,
            new ArrayAdapter(),
            new MockHttpClient($site, 'https://cms.test/'),
            new ConfiguredLocaleProvider('en_GB'),
        ));
    }
}
