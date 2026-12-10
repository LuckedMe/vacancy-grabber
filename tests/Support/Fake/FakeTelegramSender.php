<?php

declare(strict_types=1);

namespace App\Tests\Support\Fake;

use App\Application\Telegram\TelegramSender;
use RuntimeException;

/**
 * Keeps the messages instead of sending them. Static, because the kernel is rebooted between requests.
 */
final class FakeTelegramSender implements TelegramSender
{
    /** @var list<array{chatId: string, text: string}> */
    public static array $sent = [];

    public static bool $down = false;

    public static function reset(): void
    {
        self::$sent = [];
        self::$down = false;
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function send(string $chatId, string $text): void
    {
        if (self::$down) {
            throw new RuntimeException('Telegram can not be reached');
        }

        self::$sent[] = ['chatId' => $chatId, 'text' => $text];
    }
}
