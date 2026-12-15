<?php

declare(strict_types=1);

namespace App\Presentation\Shared\EventSubscriber;

use App\Presentation\Shared\TooManyRequestsMessage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Counts every request to the contact form API per IP, also those that later fail the CAPTCHA or validation.
 * The controller cannot do it: its request object is validated while the arguments are resolved, before its body runs.
 * Messages that passed the CAPTCHA have their own, stricter limit (limiter "contact_us" in SendContactMessageHandler).
 */
readonly class ContactUsRequestLimiterSubscriber implements EventSubscriberInterface
{
    private const string ROUTE = 'api.cms.contact_us';

    public function __construct(
        private RateLimiterFactoryInterface $contactUsRequestLimiter,
        private TranslatorInterface $translator,
    ) {
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest() || $request->attributes->get('_route') !== self::ROUTE) {
            return;
        }

        $limit = $this->contactUsRequestLimiter->create($request->getClientIp() ?? 'unknown')->consume();

        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(TooManyRequestsMessage::retryAfter($limit), TooManyRequestsMessage::for($this->translator, 'MESSAGES', $limit));
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // after the router (32), which sets _route, and before the firewall (8)
            KernelEvents::REQUEST => ['onKernelRequest', 16],
        ];
    }
}
