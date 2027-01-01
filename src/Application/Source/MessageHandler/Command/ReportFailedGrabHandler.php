<?php

declare(strict_types=1);

namespace App\Application\Source\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Source\Message\Command\ReportFailedGrabCommand;
use App\Application\Telegram\Message\Command\SendTelegramNotificationAsyncCommand;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class ReportFailedGrabHandler implements CommandHandlerInterface
{
    public function __construct(
        private SourceRepository $sourceRepository,
        private UserRepository $userRepository,
        private TranslatorInterface $translator,
        private MessageBus $messageBus,
    ) {
    }

    public function __invoke(ReportFailedGrabCommand $command): void
    {
        $source = $this->sourceRepository->findOneById($command->sourceId);
        $owner  = $this->userRepository->findOneById($command->userId);
        $chatId = $owner?->getTelegramChatId();

        // the source or the account may be gone by the time the grab gives up
        if ($source === null || $chatId === null) {
            return;
        }

        $message = $this->translator->trans(
            id: $command->refused ? 'GRAB_REPORT.REFUSED' : 'GRAB_REPORT.FAILED',
            parameters: ['%source%' => (string) $source->getName()],
            domain: 'telegram',
            locale: $owner->getLocale(),
        );

        $this->messageBus->handleCommand(
            new SendTelegramNotificationAsyncCommand($chatId, $message),
            dispatchAfterCurrentBus: true,
        );
    }
}
