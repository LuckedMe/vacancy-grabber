<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Port: the link that opens the bot and sends it "/start <code>".
 */
interface TelegramBotLink
{
    /**
     * @return string|null null when the Telegram bot is not configured or cannot be asked for its name
     */
    public function forCode(string $code): ?string;
}
