<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\Message\Command\LinkTelegramChatCommand;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use DateTimeImmutable;

final readonly class LinkTelegramChatHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    /**
     * @return bool false when the code is unknown, expired or already used
     */
    public function __invoke(LinkTelegramChatCommand $command): bool
    {
        $user = $this->userRepository->findOneByTelegramLinkCodeHash(User::hashTelegramLinkCode($command->code));

        if ($user === null) {
            return false;
        }

        // the bot's long polling process keeps its entities between updates: the code was issued by the web app in
        // another process, so the loaded user may still hold an older (empty or expired) code
        $this->userRepository->refresh($user);

        $previousOwners = $this->userRepository->findAllByTelegramChatId($command->chatId);

        if (!$user->linkTelegramByCode($command->code, $command->chatId, new DateTimeImmutable())) {
            return false;
        }

        // one chat belongs to one account
        foreach ($previousOwners as $other) {
            if ($other !== $user) {
                $other->changeTelegramChatId(null);
                $this->userRepository->save($other);
            }
        }

        $this->userRepository->save($user);

        return true;
    }
}
