<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\User\Message\Command\LinkTelegramChatCommand;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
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
use Symfony\Contracts\Translation\TranslatorInterface;

use function array_filter;
use function array_find;
use function array_values;
use function count;
use function implode;
use function mb_strlen;

/**
 * "/start <code>" (the "Connect Telegram" link of the profile page) links the chat to the account that issued the code,
 * so notifications reach it. A plain "/start" only shows the menu.
 */
final class StartCommandController extends TelegramCommand
{
    use TranslatesBotTexts;

    // translation keys of the button labels
    private const string BUTTON_START                 = 'BUTTON.START';
    private const string BUTTON_STATUS                = 'BUTTON.STATUS';
    private const string BUTTON_CANCEL                = 'BUTTON.CANCEL';
    private const string BUTTON_ENABLE_NOTIFICATIONS  = 'BUTTON.ENABLE_NOTIFICATIONS';
    private const string BUTTON_DISABLE_NOTIFICATIONS = 'BUTTON.DISABLE_NOTIFICATIONS';
    public const string BUTTON_GRAB                   = 'BUTTON.GET_UPDATES';
    public const string BUTTON_CONTACT_US             = 'BUTTON.CONTACT_US';
    private const string BUTTON_OPEN_PROFILE          = 'BUTTON.OPEN_PROFILE';

    // the buttons under the status message: label key => page. Short labels, the three share one row
    private const array STATUS_LINKS = [
        'BUTTON.VACANCIES' => '/vacancies',
        'BUTTON.SOURCES'   => '/sources',
        'BUTTON.DASHBOARD' => '/dashboard',
    ];

    // Telegram rejects a message over 4096 characters; the rest is left for the lines around the list
    private const int SOURCES_MAX_LENGTH = 3500;

    private const array BUTTONS = [
        self::BUTTON_START,
        self::BUTTON_STATUS,
        self::BUTTON_ENABLE_NOTIFICATIONS,
        self::BUTTON_DISABLE_NOTIFICATIONS,
        self::BUTTON_CANCEL,
    ];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly BotApi $botApi,
        private readonly MessageBus $messageBus,
        private readonly LocalizedSiteUrl $siteUrl,
        private readonly TranslatorInterface $translator,
        private readonly SupportedLocales $supportedLocales,
        private readonly SourceRepository $sourceRepository,
    ) {
    }

    #[OnCommand(command: '/start', description: 'COMMAND.START', publish: true)]
    public function __invoke(Type\Message $message, string $code = ''): Method
    {
        $chatId = (string) $message->chat->id;
        $linked = null;

        // a group must not receive the notifications of one person
        if ($code !== '' && $message->chat->type === 'private') {
            $linked = $this->messageBus->handleCommand(new LinkTelegramChatCommand($code, $chatId));
        }

        $user = $this->userRepository->findOneByTelegramChatId($chatId);
        $this->speak($user);

        $text = $this->text('COMMON.MENU');

        if ($linked !== null) {
            $text = $linked
                ? $this->text('START.CONNECTED') . "\n\n" . $text
                : $this->text('START.LINK_EXPIRED', ['%link%' => $this->profileUrl()]);
        }

        $markup = $this->buildKeyboard($user);

        if ($code === '' && $user === null) {
            $text = $this->text('START.HOW_TO_CONNECT', ['%link%' => $this->profileUrl()]);
        }

        // an expired link or a chat that is not linked: a button opens the profile page, where "Connect Telegram" is.
        // A message has one keyboard, so the inline button replaces the menu here (/start shows it again once linked).
        if ($linked === false || ($code === '' && $user === null)) {
            $markup = $this->profileButton();
        }

        return $this->reply($text, replyMarkup: $markup);
    }

    /**
     * The keyboard under the input field; the notifications button depends on the user's current setting.
     * Public because other bot controllers show the same menu (e.g. after the phone number is shared).
     */
    public function buildKeyboard(?User $user): Type\ReplyKeyboardMarkup
    {
        $this->speak($user);

        $buttonStart   = new Type\KeyboardButton(text: $this->text(self::BUTTON_START));
        $buttonStatus  = new Type\KeyboardButton(text: $this->text(self::BUTTON_STATUS));
        $buttonCancel  = new Type\KeyboardButton(text: $this->text(self::BUTTON_CANCEL));
        $buttonEnable  = new Type\KeyboardButton(text: $this->text(self::BUTTON_ENABLE_NOTIFICATIONS));
        $buttonDisable = new Type\KeyboardButton(text: $this->text(self::BUTTON_DISABLE_NOTIFICATIONS));
        $buttonGrab    = new Type\KeyboardButton(text: $this->text(self::BUTTON_GRAB));
        $buttonContact = new Type\KeyboardButton(text: $this->text(self::BUTTON_CONTACT_US));

        $keyboard = [];

        if ($user !== null) {
            // a request_contact button: one tap shares the phone number (or a new one), see SharePhoneCommandController
            $buttonContactShare = new Type\KeyboardButton(
                text: $this->text($user->getTelegramPhone() === null
                          ? SharePhoneCommandController::BUTTON_SHARE
                          : SharePhoneCommandController::BUTTON_SHARE_NEW),
                requestContact: true,
            );

            $keyboard[] = [$buttonGrab, $buttonStatus];
            $keyboard[] = $user->isTelegramNotificationsEnabled()
                ? [$buttonDisable, $buttonContactShare]
                : [$buttonEnable, $buttonContactShare];
        }

        $keyboard[] = [$buttonContact, $buttonCancel];

        return new Type\ReplyKeyboardMarkup(
            keyboard: $keyboard,
            // false: the keyboard can be hidden and opened again with the keyboard icon
            isPersistent: false,
            // fit the keyboard height to the number of rows
            resizeKeyboard: true,
        );
    }

    /**
     * The account settings and the sources "/grab" would take; the addresses must not turn into a preview card.
     */
    private function status(User $user): Method|EventCallbackReturn
    {
        if ($this->chatId === null) {
            return $this->stop();
        }

        return new Method\SendMessage(
            chatId: $this->chatId,
            text: $this->text('STATUS.SUMMARY', [
                '%account%'       => (string) $user,
                '%profile%'       => $this->profileUrl(),
                '%notifications%' => $this->text($user->isTelegramNotificationsEnabled() ? 'STATUS.ENABLED' : 'STATUS.DISABLED'),
                '%phone%'         => $user->getTelegramPhone() ?? $this->text('STATUS.PHONE_NOT_SHARED'),
                '%sources%'       => $this->sourceList($user),
            ]),
            linkPreviewOptions: new Type\LinkPreviewOptions(isDisabled: true),
            replyMarkup: $this->statusButtons(),
        );
    }

    private function profileUrl(): string
    {
        return $this->siteUrl->to('/auth/profile', $this->locale ?? $this->supportedLocales->default());
    }

    private function profileButton(): Type\InlineKeyboardMarkup
    {
        return new Type\InlineKeyboardMarkup(inlineKeyboard: [[
            new Type\InlineKeyboardButton(text: $this->text(self::BUTTON_OPEN_PROFILE), url: $this->profileUrl()),
        ]]);
    }

    private function statusButtons(): Type\InlineKeyboardMarkup
    {
        $buttons = [];

        foreach (self::STATUS_LINKS as $label => $path) {
            $url       = $this->siteUrl->to($path, $this->locale ?? $this->supportedLocales->default());
            $buttons[] = new Type\InlineKeyboardButton(text: $this->text($label), url: $url);
        }

        // one row: the buttons are shown side by side
        return new Type\InlineKeyboardMarkup(inlineKeyboard: [$buttons]);
    }

    private function sourceList(User $user): string
    {
        $link    = $this->siteUrl->to('/sources', $this->locale ?? $this->supportedLocales->default());
        $sources = $this->sourceRepository->findAllSortByName($user->getId());

        if ($sources === []) {
            return $this->text('STATUS.NO_SOURCES', ['%link%' => $link]);
        }

        // the same sources as "/grab" takes
        $sources = array_values(array_filter(
            $sources,
            static fn (Source $source): bool => $source->isActive() && $source->isGrabbable(),
        ));

        if ($sources === []) {
            return $this->text('GRAB.NO_ACTIVE_SOURCES', ['%link%' => $link]);
        }

        $lines  = [];
        $length = 0;

        foreach ($sources as $source) {
            $line = $this->sourceLine($source);
            $length += mb_strlen($line) + 1;

            if ($length > self::SOURCES_MAX_LENGTH) {
                $lines[] = $this->text('STATUS.SOURCES_MORE', ['%count%' => count($sources) - count($lines), '%link%' => $link]);

                break;
            }

            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    private function sourceLine(Source $source): string
    {
        return '🟢 ' . $source->getName() . "\n" . $source->getUrl();
    }

    private function deleteMessage(Type\Message $message): void
    {
        try {
            $this->botApi->call(new Method\DeleteMessage(chatId: $message->chat->id, messageId: $message->messageId));
        } catch (TelegramApiException|TelegramApiServerException) {
            // the message is already deleted, too old (48 hours) or the bot has no right to delete it
        }
    }

    #[OnEvent(Event\Message::class)]
    public function pressed(Type\Message $message): Method|EventCallbackReturn
    {
        // the key of the pressed button, recognised by its label
        $button = array_find(self::BUTTONS, fn (string $key): bool => $this->isButton($key, $message->text));

        if ($button === null) {
            return $this->continue();
        }

        // the text of a pressed button is only a command to the bot, so it is removed from the chat
        $this->deleteMessage($message);

        $chatId = (string) $message->chat->id;
        $user   = $this->userRepository->findOneByTelegramChatId($chatId);
        $this->speak($user);

        if ($button === self::BUTTON_ENABLE_NOTIFICATIONS
            || $button === self::BUTTON_DISABLE_NOTIFICATIONS
        ) {
            if ($user === null) {
                return $this->reply($this->text('COMMON.NOT_LINKED'));
            }

            $enabled = $button === self::BUTTON_ENABLE_NOTIFICATIONS;

            $user->changeTelegramNotificationsEnabled($enabled);
            $this->userRepository->save($user);
            $this->userRepository->refresh($user);

            // the keyboard is sent again so that it shows the opposite button
            return $this->reply(
                $this->text($enabled ? 'NOTIFICATIONS.ENABLED' : 'NOTIFICATIONS.DISABLED'),
                replyMarkup: $this->buildKeyboard($user),
            );
        }

        // the same as the /start command
        if ($button === self::BUTTON_START) {
            return $this->__invoke($message);
        }

        if ($button === self::BUTTON_STATUS) {
            if ($user === null) {
                return $this->reply($this->text('COMMON.NOT_LINKED'));
            }

            return $this->status($user);
        }

        if ($button === self::BUTTON_CANCEL) {
            // the menu shrinks to the "Start" button, which opens it again
            return $this->reply(
                $this->text('START.MENU_CLOSED'),
                replyMarkup: new Type\ReplyKeyboardMarkup(
                    keyboard: [[new Type\KeyboardButton(text: $this->text(self::BUTTON_START))]],
                    resizeKeyboard: true,
                ),
            );
        }

        return $this->continue();
    }
}
