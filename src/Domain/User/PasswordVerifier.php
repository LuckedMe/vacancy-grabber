<?php

declare(strict_types=1);

namespace App\Domain\User;

interface PasswordVerifier
{
    public function verify(string $hashedPassword, string $plainPassword): bool;
}
