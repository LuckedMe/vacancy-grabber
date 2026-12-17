<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Application\Cms\DTO\SitemapEntryDTO;
use App\Application\Exception\CommunicationException;
use App\Infrastructure\Cms\CmsSitemapProvider;
use Codeception\Test\Unit;
use LuckedMe\CmsClientBundle\DTOFactory\Data\LinkDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\NavigationDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\ArticleInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageDetailsDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\Page\PageInfoDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SiteDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\SitemapItemDTOFactory;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\PageService;
use LuckedMe\CmsClientBundle\Service\SiteService;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function parse_str;
use function parse_url;

use const PHP_URL_QUERY;

class CmsSitemapProviderTest extends Unit
{
    public function testTheSitemapComesAsATreeOfEntries(): void
    {
        $provider = $this->provider(static fn (): JsonMockResponse => new JsonMockResponse(['items' => [
            ['id' => '1', 'slug' => 'a', 'is_homepage' => true, 'children' => [['id' => '2', 'slug' => 'b', 'indexed' => false]]],
        ]]));

        $this->assertEquals(
            [new SitemapEntryDTO('a', true, true, [new SitemapEntryDTO('b', false, false)])],
            $provider->entries(),
        );
    }

    public function testTitlesAreCollectedFromEveryPageOfTheList(): void
    {
        $provider = $this->provider(static fn (int $page): JsonMockResponse => self::pageList($page === 1 ? 'a' : 'b', 2));

        $this->assertSame(['a' => 'Title a', 'b' => 'Title b'], $provider->titles());
    }

    public function testARepeatedPageOfTheListEndsTheReading(): void
    {
        $requests = 0;
        $provider = $this->provider(static function () use (&$requests): JsonMockResponse {
            $requests++;

            return self::pageList('a', 500);
        });

        $this->assertSame(['a' => 'Title a'], $provider->titles());
        $this->assertSame(2, $requests);
    }

    public function testAFailureOfTheCmsIsACommunicationException(): void
    {
        $provider = $this->provider(static fn (): JsonMockResponse => new JsonMockResponse([], ['http_code' => 500]));

        $this->expectException(CommunicationException::class);

        $provider->entries();
    }

    private static function pageList(string $slug, int $total): JsonMockResponse
    {
        return new JsonMockResponse([
            'items' => [['id' => $slug, 'slug' => $slug, 'type' => 'page', 'title' => "Title {$slug}"]],
            'meta'  => ['paginator' => ['page' => 1, 'per_page' => 1, 'total' => $total]],
        ]);
    }

    /**
     * @param callable(int): JsonMockResponse $content answers a request of the CMS, given the asked page of a list
     */
    private function provider(callable $content): CmsSitemapProvider
    {
        $login = static fn (): JsonMockResponse => new JsonMockResponse(['token' => 't', 'refresh_token' => 'r', 'refresh_token_expiration' => 2000000000]);
        $auth  = new AuthService(new MockHttpClient($login, 'https://cms.test/'), 'user', 'secret', new TokenDTOFactory());
        $http  = new MockHttpClient(static function (string $method, string $url) use ($content): JsonMockResponse {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return $content((int) ($query['page'] ?? 1));
        }, 'https://cms.test/');
        $cache    = new ArrayAdapter();
        $locale   = new ConfiguredLocaleProvider('en_GB');
        $articles = new ArticleInfoDTOFactory();

        return new CmsSitemapProvider(
            new SiteService(
                $auth,
                new SiteDTOFactory(new NavigationDTOFactory(new LinkDTOFactory($this->createStub(UrlGeneratorInterface::class)))),
                new SitemapItemDTOFactory(),
                true,
                $cache,
                $http,
                $locale,
            ),
            new PageService(
                $auth,
                new PageInfoDTOFactory(),
                new PageDetailsDTOFactory($articles),
                $articles,
                new ArticleDetailsDTOFactory($articles),
                true,
                $cache,
                $http,
                $locale,
            ),
            $this->createStub(TranslatorInterface::class),
        );
    }
}
