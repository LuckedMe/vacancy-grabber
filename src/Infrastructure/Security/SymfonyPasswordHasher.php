<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\PasswordHasher;
use App\Domain\User\PasswordVerifier;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class SymfonyPasswordHasher implements PasswordHasher, PasswordVerifier
{
    public function __construct(
        private PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
    }

    public function hash(string $plainPassword): string
    {
        return $this->passwordHasherFactory->getPasswordHasher(SecurityUser::class)->hash($plainPassword);
    }

    public function verify(string $hashedPassword, string $plainPassword): bool
    {
        return $this->passwordHasherFactory->getPasswordHasher(SecurityUser::class)->verify($hashedPassword, $plainPassword);
    }
}
