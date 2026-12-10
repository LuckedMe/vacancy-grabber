<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\SendPasswordResetLinkCommand;
use App\Domain\User\Repository\UserRepository;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

use function rtrim;
use function sprintf;

final readonly class SendPasswordResetLinkHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private LoggerInterface $logger,
        #[Autowire(service: 'limiter.password_reset_link')]
        private RateLimiterFactoryInterface $linkLimiter,
        #[Autowire('%env(DEFAULT_URI)%')]
        private string $defaultUri,
    ) {
    }

    public function __invoke(SendPasswordResetLinkCommand $command): void
    {
        $user = $this->userRepository->findOneByIdentifier($command->email);

        if ($user === null || !$user->canResetPasswordByTelegram() || !$this->telegramSender->isEnabled()) {
            return;
        }

        // keeps a stranger from flooding somebody's chat
        if (!$this->linkLimiter->create((string) $user->getEmail())->consume()->isAccepted()) {
            return;
        }

        $token = $user->issuePasswordResetToken(new DateTimeImmutable());
        $this->userRepository->save($user);

        $text = sprintf(
            "Set a new password:\n%s/auth/reset-password#%s\n\nThe link works once, for 30 minutes. If you did not ask for it, ignore this message.",
            rtrim($this->defaultUri, '/'),
            $token,
        );

        try {
            $this->telegramSender->send((string) $user->getTelegramChatId(), $text);
        } catch (RuntimeException $e) {
            $this->logger->warning('Could not send a password reset link', ['exception' => $e]);
        }
    }
}
