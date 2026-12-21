<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\SendContactMessageHandler;
use Symfony\Component\Uid\Uuid;

/** @see SendContactMessageHandler */
final readonly class SendContactMessageCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public string $message,
        public string $captchaToken,
        public ?string $ip,
        public ?string $telegramUsername = null,
        public ?Uuid $userId = null,
    ) {
    }
}
