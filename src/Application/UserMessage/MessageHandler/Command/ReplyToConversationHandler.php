<?php

declare(strict_types=1);

namespace App\Application\UserMessage\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Telegram\TelegramSender;
use App\Application\UserMessage\Message\Command\ReplyToConversationCommand;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Domain\UserMessage\Repository\UserMessageRepository;
use DateTimeImmutable;
use RuntimeException;
use Symfony\Contracts\Translation\TranslatorInterface;

use function explode;
use function mb_strimwidth;
use function mb_strlen;
use function trim;

/**
 * An admin answers a user through the bot. The user's "notifications" setting is ignored: they wrote to us first.
 *
 * A refused answer throws before anything is stored. A failed send is returned, not thrown: the command bus rolls a
 * thrown handler back, and the failed message must stay in the conversation.
 */
final readonly class ReplyToConversationHandler implements CommandHandlerInterface
{
    public const int MAX_TEXT_LENGTH = 3500;

    private const int QUOTE_LENGTH = 200;

    public function __construct(
        private UserConversationRepository $userConversationRepository,
        private UserMessageRepository $userMessageRepository,
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return string|null the reason it could not be delivered (a failed message is stored), null when it was sent
     *
     * @throws ValidationFailedException when nothing was sent and nothing is stored
     */
    public function __invoke(ReplyToConversationCommand $command): ?string
    {
        $text         = trim($command->text);
        $conversation = $this->userConversationRepository->findOneById($command->conversationId);

        if ($conversation === null) {
            $this->fail('USER_MESSAGE.NOT_FOUND');
        }

        if ($text === '' || mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            $this->fail('USER_MESSAGE.TEXT_INVALID');
        }

        if (!$conversation->canBeAnswered() || !$this->telegramSender->isEnabled()) {
            $this->fail('USER_MESSAGE.NOT_ANSWERABLE');
        }

        $user      = $conversation->getUser();
        $admin     = $command->adminId !== null ? $this->userRepository->findOneById($command->adminId) : null;
        $inReplyTo = $this->resolveInReplyTo($command, $conversation);
        $now       = new DateTimeImmutable();

        try {
            $this->telegramSender->send(
                (string) $user?->getTelegramChatId(),
                $this->compose($inReplyTo, $text, (string) $user?->getLocale()),
            );
        } catch (RuntimeException $e) {
            $conversation->failAnswer($admin, $text, $inReplyTo, $e->getMessage(), $now);
            $this->userConversationRepository->save($conversation);

            return $e->getMessage();
        }

        $conversation->answer($admin, $text, $inReplyTo, $now);
        $this->userConversationRepository->save($conversation);

        return null;
    }

    /**
     * The message the admin chose in "About the message", when it is an incoming message of this conversation.
     * Nothing else counts as a choice: without one the answer is about nothing in particular.
     */
    private function resolveInReplyTo(ReplyToConversationCommand $command, UserConversation $conversation): ?UserMessage
    {
        if ($command->inReplyToMessageId === null) {
            return null;
        }

        $chosen = $this->userMessageRepository->findOneById($command->inReplyToMessageId);

        return $chosen !== null && $chosen->getConversation() === $conversation && $chosen->isFromUser() ? $chosen : null;
    }

    /**
     * The first line of the chosen message is quoted; without a chosen message the text has no quote at all.
     */
    private function compose(?UserMessage $inReplyTo, string $reply, string $locale): string
    {
        if ($inReplyTo === null) {
            return $this->translator->trans(
                id: 'USER_MESSAGE.REPLY_GENERAL',
                parameters: ['%reply%' => $reply],
                domain: 'telegram',
                locale: $locale,
            );
        }

        return $this->translator->trans(
            id: 'USER_MESSAGE.REPLY',
            parameters: ['%reply%' => $reply, '%original%' => mb_strimwidth(explode("\n", $inReplyTo->getText())[0], 0, self::QUOTE_LENGTH, '...')],
            domain: 'telegram',
            locale: $locale,
        );
    }

    private function fail(string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => 'text', 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
