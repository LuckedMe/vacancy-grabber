<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Security\CaptchaVerifier;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Bus\MessageBus;
use App\Application\User\Message\Command\RequestPasswordResetCommand;
use App\Application\User\Message\Command\SendPasswordResetLinkCommand;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class RequestPasswordResetHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private CaptchaVerifier $captchaVerifier,
        private MessageBus $messageBus,
        #[Autowire(service: 'limiter.password_reset_request')]
        private RateLimiterFactoryInterface $requestLimiter,
    ) {
    }

    public function __invoke(RequestPasswordResetCommand $command): void
    {
        if (!$this->captchaVerifier->verify($command->captchaToken, $command->ip)) {
            $this->fail('REGISTER.CAPTCHA_FAILED');
        }

        if (!$this->requestLimiter->create($command->ip ?? 'unknown')->consume()->isAccepted()) {
            $this->fail('PASSWORD_RESET.TOO_MANY');
        }

        // the account is looked up by the worker: neither the answer nor its timing tells whether it exists
        $this->messageBus->handleCommand(new SendPasswordResetLinkCommand($command->email), dispatchAfterCurrentBus: true);
    }

    private function fail(string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => 'captcha_token', 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
