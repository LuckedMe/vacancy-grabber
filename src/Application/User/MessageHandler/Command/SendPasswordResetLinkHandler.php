<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\SendPasswordResetLinkCommand;
use App\Domain\User\Repository\UserRepository;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class SendPasswordResetLinkHandler implements CommandHandlerInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private LoggerInterface $logger,
        #[Autowire(service: 'limiter.password_reset_link')]
        private RateLimiterFactoryInterface $linkLimiter,
        private LocalizedSiteUrl $siteUrl,
        private TranslatorInterface $translator,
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

        $link = $this->siteUrl->to('/auth/reset-password#' . $token, $user->getLocale());
        $text = $this->translator->trans(id: 'PASSWORD_RESET', parameters: ['%link%' => $link], domain: 'telegram', locale: $user->getLocale());

        try {
            $this->telegramSender->send((string) $user->getTelegramChatId(), $text);
        } catch (RuntimeException $e) {
            $this->logger->warning('Could not send a password reset link', ['exception' => $e]);
        }
    }
}
