<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
    }

    /**
     * Runs only after the password (or token) is verified, so strangers cannot learn which accounts are inactive.
     * New sign-ups are inactive until an admin approves them. The message is a key of translations/security.<locale>.yaml,
     * translated by the failure handler.
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof SecurityUser && !$user->getUser()->isActive()) {
            throw new CustomUserMessageAccountStatusException('SECURITY.ACCOUNT_NOT_ACTIVE');
        }
    }
}
