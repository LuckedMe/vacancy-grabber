<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\NotifyAdminsOfSignUpCommand;
use App\Domain\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;

use function sprintf;

final readonly class NotifyAdminsOfSignUpHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(NotifyAdminsOfSignUpCommand $command): void
    {
        if (!$this->telegramSender->isEnabled()) {
            return;
        }

        $text = sprintf('New sign-up waiting for approval: %s', $command->email);

        foreach ($this->userRepository->findAllAdminsWithTelegramChat() as $admin) {
            try {
                $this->telegramSender->send((string) $admin->getTelegramChatId(), $text);
            } catch (RuntimeException $e) {
                $this->logger->warning('Could not tell an admin about a sign-up', ['exception' => $e]);
            }
        }
    }
}
