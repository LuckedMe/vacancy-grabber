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
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function preg_replace;
use function rtrim;
use function sprintf;

/**
 * The message is saved first, then sent while the visitor waits, so they learn when it reached nobody.
 * A delivered message is then posted to the CMS by the worker.
 *
 * A failed delivery is returned, not thrown: the command bus rolls a thrown handler back, and the saved message
 * must stay for the admins. A refused captcha or limit throws, as nothing is saved yet.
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
        private UserConversationRepository $userConversationRepository,
        #[Autowire('%env(DEFAULT_URI)%')]
        private string $defaultUri,
    ) {
    }

    /**
     * @return bool whether at least one admin or supervisor got the message
     */
    public function __invoke(SendContactMessageCommand $command): bool
    {
        if (!$this->captchaVerifier->verify($command->captchaToken, $command->ip)) {
            $this->fail('CONTACT.CAPTCHA_FAILED');
        }

        if (!$this->contactUsLimiter->create($command->ip ?? 'unknown')->consume()->isAccepted()) {
            $this->fail('CONTACT.TOO_MANY');
        }

        $user         = $command->userId !== null ? $this->userRepository->findOneById($command->userId) : null;
        $conversation = $user !== null ? $this->userConversationRepository->findOneByUserId($command->userId) : null;
        $conversation ??= UserConversation::open($user, $command->name, $command->email, $command->telegramUsername);
        $message = $conversation->receive($command->message, $command->name, $command->email, $command->telegramUsername, new DateTimeImmutable());
        $this->userConversationRepository->save($conversation);

        if (!$this->send($command, $this->conversationLink($conversation))) {
            return false;
        }

        $message->markDelivered();
        $this->userConversationRepository->save($conversation);

        $this->messageBus->handleCommand(
            new PostContactCommand($command->name, $command->email, $command->message, $command->telegramUsername),
            dispatchAfterCurrentBus: true,
        );

        return true;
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
    /**
     * Where an admin reads the whole conversation and answers; the id exists once the conversation is saved.
     */
    private function conversationLink(UserConversation $conversation): string
    {
        return sprintf('%s/admin/user-conversation/%s/show', rtrim($this->defaultUri, '/'), $conversation->getId());
    }

    private function send(SendContactMessageCommand $command, string $link): bool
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
                    '%link%'     => $link,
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
