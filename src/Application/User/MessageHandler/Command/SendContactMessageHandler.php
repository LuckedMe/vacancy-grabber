<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Security\CaptchaVerifier;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\PostContactCommand;
use App\Application\User\Message\Command\SendContactMessageCommand;
use App\Domain\User\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function preg_replace;

/**
 * The message is sent while the visitor waits, so they learn when it reached nobody.
 * A delivered message is then posted to the CMS by the worker.
 */
final readonly class SendContactMessageHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private CaptchaVerifier $captchaVerifier,
        private UserRepository $userRepository,
        private TelegramSender $telegramSender,
        private LoggerInterface $logger,
        #[Autowire(service: 'limiter.contact_us')]
        private RateLimiterFactoryInterface $contactUsLimiter,
        private MessageBus $messageBus,
    ) {
    }

    public function __invoke(SendContactMessageCommand $command): void
    {
        if (!$this->captchaVerifier->verify($command->captchaToken, $command->ip)) {
            $this->fail('CONTACT.CAPTCHA_FAILED');
        }

        if (!$this->contactUsLimiter->create($command->ip ?? 'unknown')->consume()->isAccepted()) {
            $this->fail('CONTACT.TOO_MANY');
        }

        if (!$this->send($command)) {
            $this->fail('CONTACT.NOT_SENT');
        }

        $this->messageBus->handleCommand(
            new PostContactCommand($command->name, $command->email, $command->message, $command->telegramUsername),
            dispatchAfterCurrentBus: true,
        );
    }

    /**
     * "@name" is clickable in Telegram, whatever form it was typed in.
     */
    private function telegramLine(?string $username, string $locale): string
    {
        if ($username === null) {
            return '';
        }

        $username = (string) preg_replace('~^(@|(https?://)?(t|telegram)\.me/)~i', '', $username);

        return $this->translator->trans(id: 'CONTACT_US.TELEGRAM_LINE', parameters: ['%username%' => $username], domain: 'telegram', locale: $locale);
    }

    /**
     * @return bool whether at least one admin or supervisor got the message
     */
    private function send(SendContactMessageCommand $command): bool
    {
        if (!$this->telegramSender->isEnabled()) {
            $this->logger->warning('A contact message was not sent: the Telegram bot is not configured');

            return false;
        }

        $delivered = false;

        foreach ($this->userRepository->findAllAdminsWithTelegramChat() as $admin) {
            $locale = $admin->getLocale();
            $text   = $this->translator->trans(
                id: 'CONTACT_US.MESSAGE',
                parameters: [
                    '%name%'     => $command->name,
                    '%email%'    => $command->email,
                    '%telegram%' => $this->telegramLine($command->telegramUsername, $locale),
                    '%message%'  => $command->message,
                ],
                domain: 'telegram',
                locale: $locale,
            );

            try {
                $this->telegramSender->send((string) $admin->getTelegramChatId(), $text);
                $delivered = true;
            } catch (RuntimeException $e) {
                $this->logger->warning('Could not send a contact message to an admin', ['exception' => $e]);
            }
        }

        return $delivered;
    }

    private function fail(string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => 'captcha_token', 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
