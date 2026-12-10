<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Domain;

use App\Domain\User\Entity\User;
use App\Domain\User\PasswordHasher;
use Codeception\Test\Unit;
use DateTimeImmutable;

final class UserPasswordResetTest extends Unit
{
    private DateTimeImmutable $now;

    protected function _before(): void
    {
        $this->now = new DateTimeImmutable('2026-12-10 12:00:00');
    }

    public function testTokenSetsTheNewPasswordOnce(): void
    {
        $user  = $this->userWithChat();
        $token = $user->issuePasswordResetToken($this->now);

        self::assertTrue($user->resetPassword($token, 'new-password', $this->hasher(), $this->now->modify('+29 minutes')));
        self::assertSame('hashed:new-password', $user->getPassword());
        self::assertFalse($user->resetPassword($token, 'another-one', $this->hasher(), $this->now->modify('+29 minutes')));
    }

    public function testExpiredTokenIsRejected(): void
    {
        $user  = $this->userWithChat();
        $token = $user->issuePasswordResetToken($this->now);

        self::assertFalse($user->resetPassword($token, 'new-password', $this->hasher(), $this->now->modify('+31 minutes')));
        self::assertNull($user->getPassword());
    }

    public function testNewerTokenReplacesTheOlderOne(): void
    {
        $user  = $this->userWithChat();
        $older = $user->issuePasswordResetToken($this->now);
        $user->issuePasswordResetToken($this->now);

        self::assertFalse($user->resetPassword($older, 'new-password', $this->hasher(), $this->now));
    }

    public function testDeactivatedSinceTheLinkWasSentIsRejected(): void
    {
        $user  = $this->userWithChat();
        $token = $user->issuePasswordResetToken($this->now);
        $user->deactivate();

        self::assertFalse($user->resetPassword($token, 'new-password', $this->hasher(), $this->now));
    }

    public function testChangingThePasswordAnotherWayCancelsTheLink(): void
    {
        $user  = $this->userWithChat();
        $token = $user->issuePasswordResetToken($this->now);
        $user->changePassword('set-by-admin', $this->hasher());

        self::assertFalse($user->resetPassword($token, 'new-password', $this->hasher(), $this->now));
    }

    public function testOnlyActiveAccountsWithAChatCanResetByTelegram(): void
    {
        self::assertTrue($this->userWithChat()->canResetPasswordByTelegram());
        self::assertFalse((new User())->canResetPasswordByTelegram());

        $pending = User::signUp('new@example.com');
        $this->connect($pending, '1');
        self::assertFalse($pending->canResetPasswordByTelegram());
    }

    public function testChatSetByAnAdminOrMatchedByUsernameCannotReset(): void
    {
        $user = new User();
        $user->changeTelegramChatId('42');

        self::assertFalse($user->canResetPasswordByTelegram());
    }

    public function testReplacingTheConnectedChatCancelsTheSentLink(): void
    {
        $user  = $this->userWithChat();
        $token = $user->issuePasswordResetToken($this->now);
        $user->changeTelegramChatId('999');

        self::assertFalse($user->canResetPasswordByTelegram());
        self::assertFalse($user->resetPassword($token, 'new-password', $this->hasher(), $this->now));
    }

    public function testSavingTheSameChatAgainKeepsItConnected(): void
    {
        $user = $this->userWithChat();
        $user->changeTelegramChatId('42');

        self::assertTrue($user->canResetPasswordByTelegram());
    }

    private function userWithChat(): User
    {
        $user = new User();
        $this->connect($user, '42');

        return $user;
    }

    /**
     * The way a user does it: "Connect Telegram" on the profile page.
     */
    private function connect(User $user, string $chatId): void
    {
        self::assertTrue($user->linkTelegramByCode($user->issueTelegramLinkCode($this->now), $chatId, $this->now));
    }

    private function hasher(): PasswordHasher
    {
        return new class implements PasswordHasher {
            public function hash(string $plainPassword): string
            {
                return 'hashed:' . $plainPassword;
            }
        };
    }
}
