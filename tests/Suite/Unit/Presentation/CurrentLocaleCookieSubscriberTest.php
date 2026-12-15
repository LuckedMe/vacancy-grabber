<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Presentation\Shared\EventSubscriber\CurrentLocaleCookieSubscriber;
use Codeception\Test\Unit;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * A page remembers the language of its address, so that `/`, the API and the next visit follow the last one viewed.
 */
final class CurrentLocaleCookieSubscriberTest extends Unit
{
    public function testAWebPageSetsTheCookieOfItsLanguage(): void
    {
        $cookie = $this->cookieOf($this->handle($this->page('uk_UA')));

        $this->assertSame('uk_UA', $cookie?->getValue());
        $this->assertSame('/', $cookie->getPath());
        $this->assertFalse($cookie->isHttpOnly(), 'the Vue app reads and writes the same cookie');
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function testNothingIsSetWhenTheCookieIsRight(): void
    {
        $this->assertNull($this->cookieOf($this->handle($this->page('uk_UA', cookie: 'uk_UA'))));
    }

    public function testTheDefaultLanguageReplacesAnotherCookie(): void
    {
        $this->assertSame('en_GB', $this->cookieOf($this->handle($this->page('en_GB', cookie: 'uk_UA')))?->getValue());
    }

    public function testOnlySuccessfulWebPagesSetIt(): void
    {
        $this->assertNull($this->cookieOf($this->handle($this->page('uk_UA'), new Response('', 404))));
        $this->assertNull($this->cookieOf($this->handle($this->page('uk_UA'), new RedirectResponse('/uk-ua/auth/login'))));
        $this->assertNull($this->cookieOf($this->handle(Request::create('/api/profile'))));
    }

    private function page(string $locale, ?string $cookie = null): Request
    {
        $request = Request::create('/', cookies: $cookie === null ? [] : ['locale' => $cookie]);
        $request->attributes->set('_route', 'web.vacancy');
        $request->attributes->set('_locale', $locale);

        return $request;
    }

    private function handle(Request $request, ?Response $response = null): Response
    {
        $response ??= new Response('ok');
        (new CurrentLocaleCookieSubscriber())->onResponse(new ResponseEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response));

        return $response;
    }

    private function cookieOf(Response $response): ?\Symfony\Component\HttpFoundation\Cookie
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'locale') {
                return $cookie;
            }
        }

        return null;
    }
}
