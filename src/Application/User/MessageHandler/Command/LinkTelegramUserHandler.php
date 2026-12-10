<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\Message\Command\LinkTelegramUserCommand;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\TelegramChatResolver;
use Psr\Log\LoggerInterface;
use RuntimeException;

final readonly class LinkTelegramUserHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private TelegramChatResolver $telegramChatResolver,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(LinkTelegramUserCommand $command): void
    {
        if (!$user = $this->userRepository->findOneById($command->userId)) {
            return;
        }

        // nothing to do: the chat is already known, the username is unproven or there is none to look for
        if ($user->getTelegramChatId()
            || $user->isTelegramUsernameSelfEntered()
            || !($username = $user->resolveTelegramUsername())
        ) {
            return;
        }

        try {
            $chatId = $this->telegramChatResolver->resolveChatId($username);
        } catch (RuntimeException $e) {
            // the user is already saved, so linking must not turn that save into an error
            $this->logger->warning('Could not ask Telegram for the chat ID', ['exception' => $e]);

            return;
        }

        // null: the user has not pressed Start in the bot yet; app:telegram:link-users tries again later
        if (!$chatId) {
            return;
        }

        $user->changeTelegramChatId($chatId);
        $this->userRepository->save($user);
    }
}
