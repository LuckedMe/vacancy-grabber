<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\Message\Command\ResetPasswordCommand;
use App\Domain\User\Entity\User;
use App\Domain\User\PasswordHasher;
use App\Domain\User\RefreshTokenRevoker;
use App\Domain\User\Repository\UserRepository;
use DateTimeImmutable;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class ResetPasswordHandler implements CommandHandlerInterface
{
    public function __construct(
        private TranslatorInterface $translator,
        private UserRepository $userRepository,
        private PasswordHasher $passwordHasher,
        private RefreshTokenRevoker $refreshTokenRevoker,
    ) {
    }

    public function __invoke(ResetPasswordCommand $command): void
    {
        $user = $this->userRepository->findOneByPasswordResetTokenHash(User::hashPasswordResetToken($command->token));

        if (!$user?->resetPassword($command->token, $command->password, $this->passwordHasher, new DateTimeImmutable())) {
            throw ValidationFailedException::fromArray(
                [['path' => 'token', 'message' => $this->translator->trans(id: 'PASSWORD_RESET.INVALID_LINK', domain: 'validators')]],
                $this->translator->trans(id: 'GENERAL.VALIDATION_FAILED', domain: 'validators'),
            );
        }

        $this->userRepository->save($user);
        $this->refreshTokenRevoker->revokeAll((string) $user->getEmail());
    }
}
