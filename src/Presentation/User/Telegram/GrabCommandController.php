<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Source\Message\Command\GrabSourceAsyncCommand;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use App\Presentation\Shared\TooManyGrabsMessage;
use Luzrain\TelegramBotApi\BotApi;
use Luzrain\TelegramBotApi\Event;
use Luzrain\TelegramBotApi\EventCallbackReturn;
use Luzrain\TelegramBotApi\Exception\TelegramApiException;
use Luzrain\TelegramBotApi\Exception\TelegramApiServerException;
use Luzrain\TelegramBotApi\Method;
use Luzrain\TelegramBotApi\Type;
use Luzrain\TelegramBotBundle\Attribute\OnCommand;
use Luzrain\TelegramBotBundle\Attribute\OnEvent;
use Luzrain\TelegramBotBundle\TelegramCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Throwable;

use function array_filter;
use function rtrim;
use function sprintf;

/**
 * "/grab" (the "Get Updates" button): grabs vacancies from the active sources of the user linked to the chat.
 * Available to registered users only.
 */
final class GrabCommandController extends TelegramCommand
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly MessageBus $messageBus,
        private readonly BotApi $botApi,
        #[Autowire('%env(DEFAULT_URI)%')]
        private readonly string $defaultUri,
        #[Autowire(service: 'limiter.grab')]
        private readonly RateLimiterFactoryInterface $grabLimiter,
    ) {
    }

    #[OnCommand(command: '/grab', description: 'Get Updates', publish: true)]
    public function __invoke(Type\Message $message): Method
    {
        return $this->grab($message);
    }

    #[OnEvent(Event\Message::class)]
    public function pressed(Type\Message $message): Method|EventCallbackReturn
    {
        if ($message->text !== StartCommandController::BUTTON_GRAB) {
            return $this->continue();
        }

        return $this->grab($message);
    }

    private function grab(Type\Message $message): Method
    {
        // the pressed button text / typed "/grab" is only a command to the bot, so it is removed from the chat
        $this->deleteMessage($message);

        $user = $this->userRepository->findOneByTelegramChatId((string) $message->chat->id);

        if ($user === null) {
            return $this->reply('This chat is not linked to an account yet. Send /start first.');
        }

        $sources = array_filter(
            $this->sourceRepository->findAllSortByName($user->getId()),
            static fn (Source $source): bool => $source->isActive() && $source->getUrl() !== null,
        );

        if ($sources === []) {
            $link = rtrim($this->defaultUri, '/') . '/sources';

            return $this->reply(sprintf(
                "You have no active sources to grab. \nAdd your own sources here: \n%s",
                $link,
            ));
        }

        $limit = $this->grabLimiter->create((string) $user->getId())->consume();

        if (!$limit->isAccepted()) {
            return $this->reply(TooManyGrabsMessage::for($limit));
        }

        $queued = $failed = 0;

        foreach ($sources as $source) {
            try {
                // async: the result is not returned, the grab runs in a worker
                $this->messageBus->handleCommand(
                    new GrabSourceAsyncCommand(userId: $user->getId(), sourceId: $source->getId())
                );

                $queued++;
            } catch (Throwable) {
                $failed++;
            }
        }

        return $this->reply(
            $failed > 0
                ? sprintf(
                    '%s Grabbing started for %d source(s), %d could not be queued. We will report when the grab process is finished.',
                    StartCommandController::ICO_GRAB,
                    $queued,
                    $failed,
                )
                : StartCommandController::ICO_GRAB . ' We will report when the grab process is finished.',
        );
    }

    private function deleteMessage(Type\Message $message): void
    {
        try {
            $this->botApi->call(new Method\DeleteMessage(chatId: $message->chat->id, messageId: $message->messageId));
        } catch (TelegramApiException|TelegramApiServerException) {
            // the message is already deleted, too old (48 hours) or the bot has no right to delete it
        }
    }
}
