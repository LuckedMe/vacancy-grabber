<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use App\Domain\User\Entity\User;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\EventSubscriber\RootLanguageSubscriber;
use Codeception\Test\Unit;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * `/` is the one address that adapts: a visitor who chose a language is sent to the home of it. Every other address
 * is literal.
 */
final class RootLanguageSubscriberTest extends Unit
{
    public function testACookieSendsTheVisitorToTheHomeOfTheLanguage(): void
    {
        $this->assertRedirect('/uk-ua', $this->handle($this->root(cookie: 'uk_UA')));
        $this->assertRedirect('/ru-ua', $this->handle($this->root(cookie: 'ru_UA')));
    }

    public function testTheBrowsersLanguageDecidesWhenThereIsNoChoice(): void
    {
        $this->assertRedirect('/uk-ua', $this->handle($this->root(languages: 'uk-UA,uk;q=0.9,en;q=0.8')));
    }

    public function testTheDefaultLanguageStaysOnTheRoot(): void
    {
        $this->assertNull($this->handle($this->root(cookie: 'en_GB')));
        $this->assertNull($this->handle($this->root()));
        $this->assertNull($this->handle($this->root(languages: 'de-DE,en;q=0.8')));
        // the cookie is a choice, it beats the browser
        $this->assertNull($this->handle($this->root(cookie: 'en_GB', languages: 'uk')));
    }

    public function testTheSavedLanguageOfASignedInUserBeatsTheCookie(): void
    {
        $this->assertRedirect('/ru-ua', $this->handle($this->root(cookie: 'uk_UA'), 'ru_UA'));
        $this->assertNull($this->handle($this->root(cookie: 'uk_UA'), 'en_GB'));
    }

    public function testOnlyTheRootAdapts(): void
    {
        $vacancies = $this->root(cookie: 'uk_UA');
        $vacancies->attributes->set('_route', 'web.vacancy');
        $home = $this->root(cookie: 'ru_UA');
        $home->attributes->set('_locale', 'uk_UA');

        $this->assertNull($this->handle($vacancies));
        $this->assertNull($this->handle($home));
        $this->assertNull($this->handle(Request::create('/api/profile')));
    }

    public function testAMalformedCookieIsNoChoice(): void
    {
        $request = $this->root();
        $request->cookies->set('locale', ['x']);

        $this->assertNull($this->handle($request));
    }

    private function root(?string $cookie = null, ?string $languages = null): Request
    {
        $request = Request::create('/', cookies: $cookie === null ? [] : ['locale' => $cookie], server: $languages === null ? [] : ['HTTP_ACCEPT_LANGUAGE' => $languages]);
        $request->attributes->set('_route', 'web.homepage');
        $request->attributes->set('_locale', 'en_GB');

        return $request;
    }

    private function handle(Request $request, ?string $savedLocale = null): ?RedirectResponse
    {
        $locales  = new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB');
        $prefixes = new LocalePathPrefix($locales);

        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturnCallback(static fn (string $name, array $parameters): string => $prefixes->forLocale($parameters['_locale']) ?: '/');

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($this->user($savedLocale));

        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new RootLanguageSubscriber($locales, $router, $security))->onUserKnown($event);

        $response = $event->getResponse();
        $this->assertTrue($response === null || $response instanceof RedirectResponse);

        return $response;
    }

    private function user(?string $locale): ?SecurityUser
    {
        if ($locale === null) {
            return null;
        }

        $user = new User();
        $user->changeLocale($locale);

        return new SecurityUser($user);
    }

    private function assertRedirect(string $expected, ?RedirectResponse $response): void
    {
        $this->assertNotNull($response, 'no redirect');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame($expected, $response->getTargetUrl());
    }
}
