<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\NotifyAdminsOfSignUpCommand;
use App\Domain\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;

use function http_build_query;
use function rtrim;
use function sprintf;

final readonly class NotifyAdminsOfSignUpHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private LoggerInterface $logger,
        #[Autowire('%env(DEFAULT_URI)%')]
        private string $defaultUri,
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(NotifyAdminsOfSignUpCommand $command): void
    {
        if (!$this->telegramSender->isEnabled()) {
            return;
        }

        $link = sprintf(
            '%s/admin/user-regular/list?%s',
            rtrim($this->defaultUri, '/'),
            http_build_query(['filter' => ['email' => ['value' => $command->email]]]),
        );

        foreach ($this->userRepository->findAllAdminsWithTelegramChat() as $admin) {
            $text = $this->translator->trans(
                id: 'SIGN_UP',
                parameters: ['%email%' => $command->email, '%link%' => $link],
                domain: 'telegram',
                locale: $admin->getLocale(),
            );

            try {
                $this->telegramSender->send((string) $admin->getTelegramChatId(), $text);
            } catch (RuntimeException $e) {
                $this->logger->warning('Could not tell an admin about a sign-up', ['exception' => $e]);
            }
        }
    }
}
