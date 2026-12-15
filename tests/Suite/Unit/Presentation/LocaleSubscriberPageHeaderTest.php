<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Locale\SupportedLocales;
use App\Presentation\Shared\EventSubscriber\LocaleSubscriber;
use Codeception\Test\Unit;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * The language the Vue app names in `X-Locale` is for its API calls: not for the pages (whose address names the
 * language) and not for the admin (which has its own switcher).
 */
final class LocaleSubscriberPageHeaderTest extends Unit
{
    public function testTheApiFollowsThePageLanguage(): void
    {
        $this->assertSame('uk_UA', $this->localeOf('/api/vacancies', 'uk_UA', 'en'));
    }

    public function testAnUnsupportedValueChangesNothing(): void
    {
        $this->assertSame('ru_UA', $this->localeOf('/api/vacancies', 'de_DE', 'ru'));
    }

    public function testPagesAndAdminIgnoreIt(): void
    {
        $this->assertSame('ru_UA', $this->localeOf('/vacancies', 'uk_UA', 'ru'));
        $this->assertSame('en_GB', $this->localeOf('/admin/user/list', 'uk_UA', 'en'));
        $this->assertSame('en_GB', $this->localeOf('/api/admin/users', 'uk_UA', 'en'));
        $this->assertSame('ru_UA', $this->localeOf('/apiary', 'uk_UA', 'ru'));
    }

    private function localeOf(string $path, string $pageLanguage, string $browser): string
    {
        $request = Request::create($path, server: ['HTTP_ACCEPT_LANGUAGE' => $browser, 'HTTP_X_LOCALE' => $pageLanguage]);

        $locales = new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB');
        (new LocaleSubscriber($locales, new LocaleSwitcher('en_GB', []), $this->createMock(Security::class)))
            ->onKernelRequest(new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        return $request->getLocale();
    }
}
