<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\ResetPasswordHandler;
use SensitiveParameter;

/** @see ResetPasswordHandler */
final readonly class ResetPasswordCommand
{
    public function __construct(
        #[SensitiveParameter]
        public string $token,
        #[SensitiveParameter]
        public string $password,
    ) {
    }
}
