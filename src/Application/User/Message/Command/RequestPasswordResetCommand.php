<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\RequestPasswordResetHandler;

/** @see RequestPasswordResetHandler */
final readonly class RequestPasswordResetCommand
{
    public function __construct(
        public string $email,
        public string $captchaToken,
        public ?string $ip,
    ) {
    }
}
