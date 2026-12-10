<?php

declare(strict_types=1);

namespace App\Presentation\Shared;

use Symfony\Component\RateLimiter\RateLimit;

use function ceil;
use function max;
use function sprintf;
use function time;

final class TooManyGrabsMessage
{
    public static function for(RateLimit $limit): string
    {
        // the limiter rounds the wait up to a whole second, which must not add a minute
        $minutes = max(1, (int) ceil(($limit->getRetryAfter()->getTimestamp() - time() - 1) / 60));

        return sprintf('Too many grabs. Try again in %d minute%s.', $minutes, $minutes === 1 ? '' : 's');
    }
}
