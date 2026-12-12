<?php

declare(strict_types=1);

namespace App\Presentation\Shared;

use Symfony\Component\RateLimiter\RateLimit;

use function ceil;
use function max;
use function sprintf;
use function time;

final class TooManyRequestsMessage
{
    /**
     * Builds a message like: Too many grabs. Try again in 15 minutes.
     */
    public static function for(string $what, RateLimit $limit): string
    {
        // the limiter rounds the wait up to a whole second, which must not add a minute
        $minutes = max(1, (int) ceil(($limit->getRetryAfter()->getTimestamp() - time() - 1) / 60));

        return sprintf('Too many %s. Try again in %d minute%s.', $what, $minutes, $minutes === 1 ? '' : 's');
    }

    /**
     * Seconds for the Retry-After header.
     */
    public static function retryAfter(RateLimit $limit): int
    {
        return max(1, $limit->getRetryAfter()->getTimestamp() - time());
    }
}
