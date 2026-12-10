<?php

declare(strict_types=1);

namespace App\Tests\Support\Fake;

use App\Application\Security\CaptchaVerifier;

use function in_array;

final class FakeCaptchaVerifier implements CaptchaVerifier
{
    public function verify(string $token, ?string $ip): bool
    {
        // the second one is what the widget produces with Cloudflare's test keys in browser tests
        return in_array($token, ['valid-token', 'XXXX.DUMMY.TOKEN.XXXX'], true);
    }
}
