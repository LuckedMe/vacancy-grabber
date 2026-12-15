<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\User\DTO\ProfileDTO;
use App\Application\User\DTOFactory\ProfileDTOFactory;
use App\Application\User\Message\Command\UpdateProfileCommand;
use App\Domain\Shared\Exception\EntityNotFoundException;
use App\Domain\User\Entity\User;
use App\Domain\User\PasswordVerifier;
use App\Domain\User\RefreshTokenRevoker;
use App\Domain\User\Repository\UserRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function in_array;

final readonly class UpdateProfileHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private PasswordVerifier $passwordVerifier,
        private ProfileDTOFactory $profileDTOFactory,
        private RefreshTokenRevoker $refreshTokenRevoker,
        #[Autowire(service: 'limiter.profile_password_check')]
        private RateLimiterFactoryInterface $passwordCheckLimiter,
        private SupportedLocales $supportedLocales,
    ) {
    }

    public function __invoke(UpdateProfileCommand $command): ProfileDTO
    {
        if (!$user = $this->userRepository->findOneById($command->userId)) {
            throw new EntityNotFoundException($this->translator->trans(id: 'USER.NOT_FOUND', domain: 'validators'));
        }

        // every check runs before the first change, so a rejected request saves nothing
        $previousEmail = (string) $user->getEmail();
        $emailChanged  = $command->email !== $previousEmail;

        if ($emailChanged) {
            $this->assertEmailCanBeChanged($user, $command);
        }

        if ($command->locale !== null && !in_array($command->locale, $this->supportedLocales->all(), true)) {
            $this->fail('locale', 'PROFILE.LOCALE_UNSUPPORTED');
        }

        $previousUsername = $user->resolveTelegramUsername();
        $newUsername      = $this->resolveUsername($command->telegramUsername);
        $usernameChanged  = $newUsername !== $previousUsername;

        if ($usernameChanged && $newUsername !== null) {
            $this->assertTelegramUsernameIsFree($user, $newUsername);
        }

        $user->rename($command->firstName ?: null, $command->lastName ?: null);
        $user->changeEmail($command->email);
        $user->enterOwnTelegramUsername($command->telegramUsername);
        $user->changeTelegramNotificationsEnabled($command->telegramNotificationsEnabled);
        $user->changeLocale($command->locale ?? $user->getLocale());

        // the linked chat belongs to the previous Telegram account
        if ($usernameChanged) {
            $user->changeTelegramChatId(null);
        }

        $this->userRepository->save($user);

        // tokens name the user by email: left alive, they would log in whoever takes the old address next
        if ($emailChanged) {
            $this->refreshTokenRevoker->revokeAll($previousEmail);
        }

        return $this->profileDTOFactory->fromEntity($user);
    }

    private function assertEmailCanBeChanged(User $user, UpdateProfileCommand $command): void
    {
        $this->assertCurrentPassword($user, $command->currentPassword);

        $owner = $this->userRepository->findOneByIdentifier($command->email);

        if ($owner !== null && !$owner->getId()->equals($user->getId())) {
            $this->fail('email', 'PROFILE.EMAIL_TAKEN');
        }
    }

    /**
     * Wrong passwords are counted, so a stolen token cannot be used to guess the password.
     */
    private function assertCurrentPassword(User $user, ?string $password): void
    {
        if ($password === null) {
            $this->fail('current_password', 'PROFILE.CURRENT_PASSWORD_INVALID');
        }

        $limiter = $this->passwordCheckLimiter->create((string) $user->getId());

        if ($limiter->consume(0)->getRemainingTokens() < 1) {
            $this->fail('current_password', 'PROFILE.TOO_MANY_PASSWORD_ATTEMPTS');
        }

        if (!$this->passwordVerifier->verify((string) $user->getPassword(), $password)) {
            $limiter->consume();
            $this->fail('current_password', 'PROFILE.CURRENT_PASSWORD_INVALID');
        }

        $limiter->reset();
    }

    /**
     * The same account can be written as "name", "@Name" or a t.me link.
     */
    private function resolveUsername(?string $telegramUsername): ?string
    {
        $probe = new User();
        $probe->changeTelegramUsername($telegramUsername);

        return $probe->resolveTelegramUsername();
    }

    private function assertTelegramUsernameIsFree(User $user, string $username): void
    {
        foreach ($this->userRepository->findAllWithTelegramUsername() as $other) {
            if (!$other->getId()->equals($user->getId()) && $other->resolveTelegramUsername() === $username) {
                $this->fail('telegram_username', 'PROFILE.TELEGRAM_USERNAME_TAKEN');
            }
        }
    }

    private function fail(string $path, string $message): never
    {
        throw ValidationFailedException::fromArray(
            [['path' => $path, 'message' => $this->translator->trans(id: $message, domain: 'validators')]],
            $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
        );
    }
}
