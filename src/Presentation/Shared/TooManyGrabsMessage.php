<?php

declare(strict_types=1);

namespace App\Presentation\Shared;

use Symfony\Component\RateLimiter\RateLimit;

final class TooManyGrabsMessage
{
    public static function for(RateLimit $limit): string
    {
        return TooManyRequestsMessage::for('grabs', $limit);
    }
}
