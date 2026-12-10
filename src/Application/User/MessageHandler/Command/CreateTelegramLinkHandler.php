<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\DTO\TelegramLinkDTO;
use App\Application\User\Message\Command\CreateTelegramLinkCommand;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\TelegramBotLink;
use DateTimeImmutable;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class CreateTelegramLinkHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private TelegramBotLink $telegramBotLink,
    ) {
    }

    public function __invoke(CreateTelegramLinkCommand $command): TelegramLinkDTO
    {
        if (!$user = $this->userRepository->findOneById($command->userId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators'));
        }

        $code = $user->issueTelegramLinkCode(new DateTimeImmutable());

        if (!$url = $this->telegramBotLink->forCode($code)) {
            $message = $this->translator->trans(id: 'PROFILE.TELEGRAM_UNAVAILABLE', domain: 'validators');

            throw ValidationFailedException::fromArray([], $message);
        }

        $this->userRepository->save($user);

        return new TelegramLinkDTO($url);
    }
}
