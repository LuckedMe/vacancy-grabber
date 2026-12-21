<?php

declare(strict_types=1);

namespace App\Application\UserMessage\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\UserMessage\Message\Command\StartConversationCommand;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

use function mb_substr;

/**
 * An admin starts the conversation with a user who has not written to us. A user has one conversation, so an
 * existing one is returned as it is. The bot can write only to a linked chat, so a user without one is refused.
 */
final readonly class StartConversationHandler implements CommandHandlerInterface
{
    private const int NAME_LENGTH = 100;

    public function __construct(
        private UserRepository $userRepository,
        private UserConversationRepository $userConversationRepository,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return Uuid the id of the conversation of the user
     *
     * @throws ValidationFailedException
     */
    public function __invoke(StartConversationCommand $command): Uuid
    {
        $user = $this->userRepository->findOneById($command->userId);

        if ($user === null) {
            $this->fail('USER_MESSAGE.USER_NOT_FOUND');
        }

        $existing = $this->userConversationRepository->findOneByUserId($command->userId);

        if ($existing !== null) {
            return $existing->getId();
        }

        if ($user->getTelegramChatId() === null) {
            $this->fail('USER_MESSAGE.NO_CHAT');
        }

        $conversation = UserConversation::open(
            $user,
            mb_substr($user->getFullName() ?? (string) $user->getEmail(), 0, self::NAME_LENGTH),
            (string) $user->getEmail(),
            $user->getTelegramUsername(),
        );
        $this->userConversationRepository->save($conversation);

        return $conversation->getId();
    }

    private function fail(string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => 'user_id', 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
