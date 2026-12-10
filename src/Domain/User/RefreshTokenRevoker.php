<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Port: ends the long-lived logins issued for a user identifier.
 */
interface RefreshTokenRevoker
{
    public function revokeAll(string $userIdentifier): void;
}
