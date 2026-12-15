<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\RegisterUserHandler;
use SensitiveParameter;

/** @see RegisterUserHandler */
final readonly class RegisterUserCommand
{
    public function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $password,
        public ?string $firstName,
        public ?string $lastName,
        public string $captchaToken,
        public ?string $ip,
        public ?string $locale = null,
    ) {
    }
}
