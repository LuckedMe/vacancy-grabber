<?php

declare(strict_types=1);

namespace App\Application\Security;

/**
 * Port: checks that a form was sent by a human.
 */
interface CaptchaVerifier
{
    /**
     * @return bool false also when the check cannot be performed
     */
    public function verify(string $token, ?string $ip): bool;
}
