<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Security\CaptchaVerifier;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\User\Message\Command\NotifyAdminsOfSignUpCommand;
use App\Application\User\Message\Command\RegisterUserCommand;
use App\Domain\User\Entity\User;
use App\Domain\User\PasswordHasher;
use App\Domain\User\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class RegisterUserHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private CaptchaVerifier $captchaVerifier,
        private UserRepository $userRepository,
        private PasswordHasher $passwordHasher,
        private MessageBus $messageBus,
        private SupportedLocales $supportedLocales,
        #[Autowire(service: 'limiter.register')]
        private RateLimiterFactoryInterface $registerLimiter,
    ) {
    }

    public function __invoke(RegisterUserCommand $command): void
    {
        // first: without it the form must not reveal anything, such as which emails are taken
        if (!$this->captchaVerifier->verify($command->captchaToken, $command->ip)) {
            $this->fail('captcha_token', 'REGISTER.CAPTCHA_FAILED');
        }

        if (!$this->registerLimiter->create($command->ip ?? 'unknown')->consume()->isAccepted()) {
            $this->fail('captcha_token', 'REGISTER.TOO_MANY');
        }

        if ($this->userRepository->findOneByIdentifier($command->email) !== null) {
            $this->fail('email', 'REGISTER.EMAIL_TAKEN');
        }

        $user = User::signUp($command->email, $command->firstName, $command->lastName);
        $user->changePassword($command->password, $this->passwordHasher);
        $user->changeLocale($this->supportedLocales->resolve($command->locale));
        $this->userRepository->save($user);

        $this->messageBus->handleCommand(new NotifyAdminsOfSignUpCommand($command->email), dispatchAfterCurrentBus: true);
    }

    private function fail(string $path, string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => $path, 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
