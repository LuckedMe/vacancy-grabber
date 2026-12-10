<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Domain;

use App\Domain\User\Entity\User;
use Codeception\Test\Unit;
use DateTimeImmutable;

final class UserTelegramLinkTest extends Unit
{
    public function testCodeLinksTheChatWithin15Minutes(): void
    {
        $user = new User();
        $now  = new DateTimeImmutable('2026-12-10 12:00:00');
        $code = $user->issueTelegramLinkCode($now);

        self::assertTrue($user->linkTelegramByCode($code, '42', $now->modify('+14 minutes')));
        self::assertSame('42', $user->getTelegramChatId());
    }

    public function testExpiredCodeIsRejected(): void
    {
        $user = new User();
        $now  = new DateTimeImmutable('2026-12-10 12:00:00');
        $code = $user->issueTelegramLinkCode($now);

        self::assertFalse($user->linkTelegramByCode($code, '42', $now->modify('+16 minutes')));
        self::assertNull($user->getTelegramChatId());
    }

    public function testAdminSaveWithTheSameUsernameKeepsItSelfEntered(): void
    {
        $user = new User();
        $user->enterOwnTelegramUsername('victim');
        $user->changeTelegramUsername('victim');

        self::assertTrue($user->isTelegramUsernameSelfEntered());
    }

    public function testAdminChangingTheUsernameMakesItTrusted(): void
    {
        $user = new User();
        $user->enterOwnTelegramUsername('victim');
        $user->changeTelegramUsername('checked_by_admin');

        self::assertFalse($user->isTelegramUsernameSelfEntered());
    }
}
