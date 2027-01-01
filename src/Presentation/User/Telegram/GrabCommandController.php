<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Source\Message\Command\GrabSourceAsyncCommand;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Repository\UserRepository;
use App\Presentation\Shared\TooManyRequestsMessage;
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
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

use function array_filter;
use function count;

/**
 * "/grab" (the "Get Updates" button): grabs vacancies from the active sources of the user linked to the chat.
 * Available to registered users only.
 */
final class GrabCommandController extends TelegramCommand
{
    use TranslatesBotTexts;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly MessageBus $messageBus,
        private readonly BotApi $botApi,
        private readonly LocalizedSiteUrl $siteUrl,
        #[Autowire(service: 'limiter.grab')]
        private readonly RateLimiterFactoryInterface $grabLimiter,
        private readonly TranslatorInterface $translator,
        private readonly SupportedLocales $supportedLocales,
    ) {
    }

    #[OnCommand(command: '/grab', description: 'COMMAND.GRAB', publish: false)]
    public function __invoke(Type\Message $message): Method
    {
        return $this->grab($message);
    }

    #[OnEvent(Event\Message::class)]
    public function pressed(Type\Message $message): Method|EventCallbackReturn
    {
        if (!$this->isButton(StartCommandController::BUTTON_GRAB, $message->text)) {
            return $this->continue();
        }

        return $this->grab($message);
    }

    private function grab(Type\Message $message): Method
    {
        // the pressed button text / typed "/grab" is only a command to the bot, so it is removed from the chat
        $this->deleteMessage($message);

        $user = $this->userRepository->findOneByTelegramChatId((string) $message->chat->id);
        $this->speak($user);

        if ($user === null) {
            return $this->reply($this->text('GRAB.NOT_LINKED'));
        }

        $sources = array_filter(
            $this->sourceRepository->findAllSortByName($user->getId()),
            static fn (Source $source): bool => $source->isActive() && $source->isGrabbable(),
        );

        if ($sources === []) {
            $link = $this->siteUrl->to('/sources', $user->getLocale());

            return $this->reply($this->text('GRAB.NO_ACTIVE_SOURCES', ['%link%' => $link]));
        }

        $limit = $this->grabLimiter->create((string) $user->getId())->consume();

        if (!$limit->isAccepted()) {
            return $this->reply(TooManyRequestsMessage::for($this->translator, 'GRABS', $limit, $this->locale));
        }

        $queued = [];
        $failed = 0;

        foreach ($sources as $source) {
            try {
                // async: the result is not returned, the grab runs in a worker
                $this->messageBus->handleCommand(
                    new GrabSourceAsyncCommand(userId: $user->getId(), sourceId: $source->getId())
                );

                $queued[] = '🟢 ' . $source->getName();
            } catch (Throwable) {
                $failed++;
            }
        }

        if ($failed > 0) {
            return $this->reply($this->text('GRAB.PARTLY_STARTED', ['%queued%' => count($queued), '%failed%' => $failed]));
        }

        $link = $this->siteUrl->to('/sources', $user->getLocale());

        return $this->reply($this->text('GRAB.STARTED') . "\n\n" . $this->sourceLines($queued, $link));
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
