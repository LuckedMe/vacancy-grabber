<?php

declare(strict_types=1);

namespace App\Presentation\Shared\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

use function is_string;
use function str_starts_with;

/**
 * (Symfony's matcher puts the plain name of a localized route, `web.vacancy`, into `_route`, and the language into
 * `_locale`: that is what is read here.).
 *
 * A web page remembers the language of its address in the cookie `locale` (the one the language menu writes), so that
 * `/`, the API and the next visit follow the language viewed last.
 */
final readonly class CurrentLocaleCookieSubscriber implements EventSubscriberInterface
{
    public function onResponse(ResponseEvent $event): void
    {
        $request  = $event->getRequest();
        $response = $event->getResponse();
        $locale   = $request->attributes->get('_locale');

        if (
            !$event->isMainRequest()
            || !is_string($locale)
            || !str_starts_with((string) $request->attributes->get('_route'), 'web.')
            || !$response->isSuccessful()
            || ($request->cookies->all()['locale'] ?? null) === $locale
        ) {
            return;
        }

        $response->headers->setCookie(Cookie::create('locale', $locale, strtotime('+1 year'), '/', null, null, false, false, Cookie::SAMESITE_LAX));
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onResponse'];
    }
}
