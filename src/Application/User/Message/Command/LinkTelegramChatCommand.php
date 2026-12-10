<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\LinkTelegramChatHandler;

/** @see LinkTelegramChatHandler */
final readonly class LinkTelegramChatCommand
{
    public function __construct(
        public string $code,
        public string $chatId,
    ) {
    }
}
