<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use Luzrain\TelegramBotApi\Event;
use Luzrain\TelegramBotApi\EventCallbackReturn;
use Luzrain\TelegramBotApi\Method;
use Luzrain\TelegramBotApi\Type;
use Luzrain\TelegramBotBundle\Attribute\OnCommand;
use Luzrain\TelegramBotBundle\Attribute\OnEvent;
use Luzrain\TelegramBotBundle\TelegramCommand;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * "/contact" asks the user to share their phone number with the "Share my phone" button
 * and saves the number on the user linked to the chat (see StartCommandController).
 */
final class ContactCommandController extends TelegramCommand
{
    use TranslatesBotTexts;

    // translation keys of the button labels
    public const string BUTTON_SHARE     = 'BUTTON.SHARE_PHONE';
    public const string BUTTON_SHARE_NEW = 'BUTTON.UPDATE_PHONE';

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly StartCommandController $startCommand,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[OnCommand(command: '/contact', description: 'COMMAND.CONTACT', publish: true)]
    public function request(Type\Message $message): Method
    {
        if ($message->chat->type !== 'private') {
            return $this->reply($this->text('CONTACT.PRIVATE_CHAT_ONLY'));
        }

        $user = $this->userRepository->findOneByTelegramChatId((string) $message->chat->id);

        if ($user === null) {
            return $this->reply($this->text('COMMON.NOT_LINKED'));
        }

        $phone = $user->getTelegramPhone();

        return $this->reply(
            $phone === null
                ? $this->text('CONTACT.ASK')
                : $this->text('CONTACT.ASK_AGAIN', ['%phone%' => $phone]),
            replyMarkup: new Type\ReplyKeyboardMarkup(
                keyboard: [[new Type\KeyboardButton(
                    text: $this->text($phone === null ? self::BUTTON_SHARE : self::BUTTON_SHARE_NEW),
                    requestContact: true,
                )]],
                resizeKeyboard: true,
                oneTimeKeyboard: true,
            ),
        );
    }

    #[OnEvent(Event\Message::class)]
    public function receive(Type\Message $message): Method|EventCallbackReturn
    {
        $contact = $message->contact;

        if ($contact === null) {
            return $this->continue();
        }

        // only the user's own contact is accepted, not a forwarded one
        if ($contact->userId === null || $contact->userId !== $message->from?->id) {
            return $this->reply($this->text('CONTACT.NOT_OWN_NUMBER'), replyMarkup: new Type\ReplyKeyboardRemove());
        }

        $user = $this->userRepository->findOneByTelegramChatId((string) $message->chat->id);

        if ($user === null) {
            return $this->reply($this->text('COMMON.NOT_LINKED'), replyMarkup: new Type\ReplyKeyboardRemove());
        }

        $previous = $user->getTelegramPhone();

        $user->changeTelegramPhone($contact->phoneNumber);

        // the name of the Telegram contact fills only the name fields that are empty, an entered name is kept
        $nameFilled = $this->fillEmptyName($user, $contact);

        $this->userRepository->save($user);

        $text = match (true) {
            $previous === null                      => $this->text('CONTACT.SAVED', ['%phone%' => $contact->phoneNumber]),
            $previous === $user->getTelegramPhone() => $this->text('CONTACT.UNCHANGED', ['%phone%' => $contact->phoneNumber]),
            default                                 => $this->text('CONTACT.UPDATED', ['%phone%' => $contact->phoneNumber, '%previous%' => $previous]),
        };

        if ($nameFilled) {
            $text .= "\n" . $this->text('CONTACT.NAME_FILLED', ['%name%' => (string) $user->getFullName()]);
        }

        return $this->reply(
            $text . "\n\n" . $this->text('COMMON.MENU'),
            // the "Share my phone" keyboard is replaced by the /start menu
            replyMarkup: $this->startCommand->buildKeyboard($user),
        );
    }

    /**
     * @return bool whether the first or the last name was empty and has been filled in
     */
    private function fillEmptyName(User $user, Type\Contact $contact): bool
    {
        $firstName = trim($user->getFirstName() ?? '');
        $lastName  = trim($user->getLastName() ?? '');
        $newFirst  = $firstName === '' ? trim($contact->firstName) : $firstName;
        $newLast   = $lastName === '' ? trim($contact->lastName ?? '') : $lastName;

        if ($newFirst === $firstName && $newLast === $lastName) {
            return false;
        }

        $user->rename($newFirst !== '' ? $newFirst : null, $newLast !== '' ? $newLast : null);

        return true;
    }
}
