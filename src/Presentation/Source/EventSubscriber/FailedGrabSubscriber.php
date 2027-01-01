<?php

declare(strict_types=1);

namespace App\Presentation\Source\EventSubscriber;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Source\Message\Command\GrabSourceAsyncCommand;
use App\Application\Source\Message\Command\ReportFailedGrabCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Throwable;

/**
 * Reports a grab of the worker that has failed for good. The retry listener of Messenger runs first and says
 * whether another try follows.
 */
final readonly class FailedGrabSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private MessageBus $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [WorkerMessageFailedEvent::class => 'onMessageFailed'];
    }

    public function onMessageFailed(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();

        if (!$message instanceof GrabSourceAsyncCommand || $event->willRetry()) {
            return;
        }

        try {
            $this->messageBus->handleCommand(new ReportFailedGrabCommand($message->userId, $message->sourceId));
        } catch (Throwable $e) {
            // the worker must go on to store the failed message
            $this->logger->error('The failed grab could not be reported', ['exception' => $e]);
        }
    }
}
