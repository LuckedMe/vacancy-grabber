<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use App\Domain\User\Repository\UserRepository;
use Luzrain\TelegramBotApi\BotApi;
use Luzrain\TelegramBotApi\Event;
use Luzrain\TelegramBotApi\EventCallbackReturn;
use Luzrain\TelegramBotApi\Exception\TelegramApiException;
use Luzrain\TelegramBotApi\Exception\TelegramApiServerException;
use Luzrain\TelegramBotApi\Method;
use Luzrain\TelegramBotApi\Type;
use Luzrain\TelegramBotBundle\Attribute\OnEvent;
use Luzrain\TelegramBotBundle\TelegramCommand;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The "Contact Us" button of the /start keyboard: a reply keyboard button only sends its text as a message
 * (a bot cannot open a link from it), so the bot answers with the link to the "Contact us" page of the site,
 * in the language of the user the chat is linked to.
 */
final class ContactUsCommandController extends TelegramCommand
{
    use TranslatesBotTexts;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly BotApi $botApi,
        private readonly LocalizedSiteUrl $siteUrl,
        private readonly TranslatorInterface $translator,
        private readonly SupportedLocales $supportedLocales,
    ) {
    }

    #[OnEvent(Event\Message::class)]
    public function pressed(Type\Message $message): Method|EventCallbackReturn
    {
        if (!$this->isButton(StartCommandController::BUTTON_CONTACT_US, $message->text)) {
            return $this->continue();
        }

        // the pressed button text is only a command to the bot, so it is removed from the chat
        $this->deleteMessage($message);

        $user = $this->userRepository->findOneByTelegramChatId((string) $message->chat->id);
        $this->speak($user);

        return $this->reply($this->text('CONTACT_US.REPLY', ['%link%' => $this->siteUrl->to('/contact-us', $this->locale ?? $this->supportedLocales->default())]));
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
