<?php

declare(strict_types=1);

namespace App\Infrastructure\Telegram;

use App\Domain\User\TelegramBotLink;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function sprintf;

final readonly class TelegramBotDeepLink implements TelegramBotLink
{
    public function __construct(
        private TelegramNotifier $telegramNotifier,
        private LoggerInterface $logger,
        #[Autowire('%env(string:TELEGRAM_BOT_USERNAME)%')]
        private string $botUsername,
    ) {
    }

    public function forCode(string $code): ?string
    {
        $username = $this->botUsername;

        if ($username === '' && $this->telegramNotifier->isEnabled()) {
            try {
                $username = (string) $this->telegramNotifier->getBotUsername();
            } catch (TelegramException $e) {
                $this->logger->warning('Could not ask Telegram for the bot name', ['exception' => $e]);
            }
        }

        return $username !== '' ? sprintf('https://telegram.me/%s?start=%s', $username, $code) : null;
    }
}
