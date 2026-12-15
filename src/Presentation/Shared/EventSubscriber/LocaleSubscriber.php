<?php

declare(strict_types=1);

namespace App\Presentation\Shared\EventSubscriber;

use App\Application\Shared\Locale\SupportedLocales;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

use function is_string;
use function preg_match;
use function str_starts_with;

/**
 * Chooses the language of a request: the route's `_locale`, the page language the web app names in `X-Locale` (API only), the signed-in user's saved one, the `locale` cookie
 * of the language menu, the browser's Accept-Language, DEFAULT_LOCALE.
 *
 * The admin interface is not translated: it keeps the default, or the locale of its content switcher.
 */
readonly class LocaleSubscriber implements EventSubscriberInterface
{
    public const string COOKIE = 'locale';

    /** The language of the page the Vue app runs in; it names the language of that app's API calls. */
    public const string PAGE_HEADER = 'X-Locale';

    public function __construct(
        private SupportedLocales $supportedLocales,
        private LocaleSwitcher $localeSwitcher,
        private Security $security,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route   = $request->attributes->get('_locale');
        $route   = is_string($route) ? $route : null;

        if ($this->isAdmin($request)) {
            // locale chosen with the admin global locale switcher, see sonata_translation.locale_switcher
            $session = $request->hasPreviousSession() ? $request->getSession()->get('_locale') : null;
            $this->apply($request, $this->supportedLocales->resolve($route, is_string($session) ? $session : null));

            return;
        }

        $this->apply($request, $this->supportedLocales->resolve(
            $route,
            $this->pageLanguage($request),
            // a cookie such as locale[]=x is an array: it is no language, and no reason to fail
            is_string($cookie = $request->cookies->all()[self::COOKIE] ?? null) ? $cookie : null,
            ...$request->getLanguages(),
        ));
    }

    /** After the firewall: the saved language of the signed-in user beats the browser's. */
    public function onUserKnown(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest() || $this->isAdmin($request) || is_string($request->attributes->get('_locale')) || $this->pageLanguage($request) !== null) {
            return;
        }

        $user = $this->security->getUser();

        if ($user instanceof SecurityUser) {
            $this->apply($request, $this->supportedLocales->resolve($user->getUser()->getLocale()));
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => [
                // must be registered before (i.e. with a higher priority than) the default Locale listener
                ['onKernelRequest', 20],
                // below the firewall (8)
                ['onUserKnown', 7],
            ],
        ];
    }

    /** The language an API call of the web app names, if it is one of ours; the address of a page names its own. */
    private function pageLanguage(Request $request): ?string
    {
        $language = $request->headers->get(self::PAGE_HEADER);

        return str_starts_with($request->getPathInfo(), '/api/') && $this->supportedLocales->supports($language) ? $language : null;
    }

    private function apply(Request $request, string $locale): void
    {
        $this->localeSwitcher->setLocale($locale);
        $request->setLocale($locale);
    }

    private function isAdmin(Request $request): bool
    {
        return preg_match('~^/(api/)?admin(/|$)~', $request->getPathInfo()) === 1;
    }
}
