<?php

declare(strict_types=1);

namespace App\Presentation\Shared\EventSubscriber;

use App\Application\Shared\Locale\SupportedLocales;
use App\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function in_array;
use function is_string;

/**
 * The address names the language, so `/` is English. It is the one address that adapts: a visitor who chose another
 * language (the saved language of a signed-in user, else the cookie, else the browser) is sent to the home of it.
 * Every other address is literal.
 */
final readonly class RootLanguageSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SupportedLocales $supportedLocales,
        private UrlGeneratorInterface $router,
        private Security $security,
    ) {
    }

    public function onUserKnown(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (
            !$event->isMainRequest()
            || $request->attributes->get('_route') !== 'web.homepage'
            || $request->attributes->get('_locale') !== $this->supportedLocales->default()
        ) {
            return;
        }

        $user   = $this->security->getUser();
        $cookie = $request->cookies->all()['locale'] ?? null;

        $locale = $this->supportedLocales->resolve(
            $user instanceof SecurityUser ? $user->getUser()->getLocale() : null,
            is_string($cookie) && in_array($cookie, $this->supportedLocales->all(), true) ? $cookie : null,
            ...$request->getLanguages(),
        );

        if ($locale !== $this->supportedLocales->default()) {
            $event->setResponse(new RedirectResponse($this->router->generate('web.homepage', ['_locale' => $locale])));
        }
    }

    public static function getSubscribedEvents(): array
    {
        // below the firewall (8), which knows the user, and the router (32), which knows the route
        return [KernelEvents::REQUEST => ['onUserKnown', 6]];
    }
}
