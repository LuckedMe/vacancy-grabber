<?php

declare(strict_types=1);

namespace App\Presentation\Shared;

use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Contracts\Translation\TranslatorInterface;

use function ceil;
use function max;
use function time;

final class TooManyRequestsMessage
{
    /**
     * Builds a message like: Too many grabs. Try again in 15 minutes.
     *
     * @param string $what a key of RATE_LIMIT in translations/validators.<locale>.yaml: GRABS, MESSAGES
     */
    public static function for(TranslatorInterface $translator, string $what, RateLimit $limit, ?string $locale = null): string
    {
        // the limiter rounds the wait up to a whole second, which must not add a minute
        $minutes = max(1, (int) ceil(($limit->getRetryAfter()->getTimestamp() - time() - 1) / 60));

        // %count% selects the plural form of the language
        return $translator->trans(id: 'RATE_LIMIT.' . $what, parameters: ['%count%' => $minutes], domain: 'validators', locale: $locale);
    }

    /**
     * Seconds for the Retry-After header.
     */
    public static function retryAfter(RateLimit $limit): int
    {
        return max(1, $limit->getRetryAfter()->getTimestamp() - time());
    }
}
