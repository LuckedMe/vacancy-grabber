<?php

declare(strict_types=1);

namespace App\Application\Source\MessageHandler\Command;

use App\Application\Exception\Security\AccessDeniedException;
use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Security\Voter\SourceVoter;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Source\DTO\GrabSourceResultDTO;
use App\Application\Source\Message\Command\GrabSourceAsyncCommand;
use App\Application\Source\Message\Command\GrabSourceCommand;
use App\Application\Source\Message\Command\ReportFailedGrabCommand;
use App\Application\Telegram\Message\Command\SendTelegramNotificationAsyncCommand;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Exception\SourceRefusedException;
use App\Domain\Source\Grabber\GrabberProvider;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\Source\Service\VacancyImporter;
use App\Domain\Source\Service\VacancySynchronizer;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

final readonly class GrabSourceHandler implements CommandHandlerInterface
{
    public function __construct(
        private Security $security,
        private TranslatorInterface $translator,
        private SourceRepository $sourceRepository,
        private UserRepository $userRepository,
        private GrabberProvider $grabberProvider,
        private VacancyImporter $vacancyImporter,
        private VacancySynchronizer $vacancySynchronizer,
        private MessageBus $messageBus,
        private LocalizedSiteUrl $siteUrl,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(GrabSourceCommand|GrabSourceAsyncCommand $command): GrabSourceResultDTO
    {
        if (!($source = $this->sourceRepository->findOneById($command->sourceId))) {
            throw new EntityNotFoundException(
                $this->translator->trans(id: 'SOURCE.NOT_FOUND', domain: 'validators')
            );
        }

        if (!($owner = $this->userRepository->findOneById($command->userId))) {
            throw new EntityNotFoundException(
                $this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators')
            );
        }

        if (!$this->security->isGranted(SourceVoter::GRAB, [$command->userId, $source])) {
            throw new AccessDeniedException($this->translator->trans(id: 'SECURITY.ACCESS_DENIED', domain: 'security'));
        }

        if (!$source->isGrabbable()) {
            [$path, $id] = $source->getGrabber() === null ? ['grabber', 'SOURCE.NO_GRABBER'] : ['url', 'SOURCE.NO_URL'];
            $message     = $this->translator->trans(id: $id, domain: 'validators');

            throw ValidationFailedException::fromArray([['message' => $message, 'path' => $path]], $message);
        }

        // update the vacancies changed on the source before the new ones are imported
        try {
            $grabber = $this->grabberProvider->forSource($source)->grab((string) $source->getUrl());
        } catch (SourceRefusedException $e) {
            if (!$command instanceof GrabSourceAsyncCommand) {
                throw $e;
            }

            // not retried: the site would refuse again
            $this->logger->warning('The site refused the grab of a source', [
                'source'    => (string) $command->sourceId,
                'exception' => $e,
            ]);
            $this->messageBus->handleCommand(
                new ReportFailedGrabCommand($command->userId, $command->sourceId, refused: true),
                dispatchAfterCurrentBus: true,
            );

            return new GrabSourceResultDTO(vacanciesCreated: 0, vacanciesUpdated: 0);
        }

        $synced   = $this->vacancySynchronizer->sync($source, $grabber, $command->userId);
        $imported = $this->vacancyImporter->import($owner, $source, $grabber, $synced->vacanciesUpdated);

        $result = new GrabSourceResultDTO(
            vacanciesCreated: $imported->vacanciesCreated,
            vacanciesUpdated: $synced->vacanciesUpdated,
        );

        // the async grab (e.g. started from the telegram bot) has no caller waiting for the result, so it is reported
        if ($command instanceof GrabSourceAsyncCommand) {
            $this->notifyOwner($owner, $source, $result);
        }

        return $result;
    }

    private function notifyOwner(User $owner, Source $source, GrabSourceResultDTO $result): void
    {
        $chatId = $owner->getTelegramChatId();

        if ($chatId === null) {
            return;
        }

        try {
            $params = [
                '%source%'  => (string) $source->getName(),
                '%created%' => $result->vacanciesCreated,
                '%updated%' => $result->vacanciesUpdated,
                '%link%'    => $this->siteUrl->to('/vacancies?not-viewed', $owner->getLocale()),
            ];

            $message = ($result->vacanciesCreated > 0 || $result->vacanciesUpdated > 0)
                ? $this->translator->trans(id: 'GRAB_REPORT.DONE', parameters: $params, domain: 'telegram', locale: $owner->getLocale())
                : $this->translator->trans(id: 'GRAB_REPORT.NO_UPDATES', parameters: $params, domain: 'telegram', locale: $owner->getLocale());

            // sent by the worker after the current (transactional) bus has finished and the grab is saved
            $this->messageBus->handleCommand(
                new SendTelegramNotificationAsyncCommand($chatId, $message),
                dispatchAfterCurrentBus: true,
            );
        } catch (Throwable) {
            // a failed notification must not fail (and retry) the grab that has already been saved
        }
    }
}
