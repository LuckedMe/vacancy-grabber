<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\User\Message\Command\LinkTelegramChatCommand;
use App\Application\User\MessageHandler\Command\LinkTelegramChatHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use Codeception\Test\Unit;
use DateTimeImmutable;

final class LinkTelegramChatHandlerTest extends Unit
{
    public function testLinksTheChatWithAValidCode(): void
    {
        $user = new User();
        $code = $user->issueTelegramLinkCode(new DateTimeImmutable());

        $repository = $this->createMock(UserRepository::class);
        $repository->method('findOneByTelegramLinkCodeHash')->willReturn($user);
        $repository->method('findAllByTelegramChatId')->willReturn([]);
        $repository->expects(self::once())->method('save')->with($user);

        self::assertTrue(new LinkTelegramChatHandler($repository)(new LinkTelegramChatCommand($code, '123')));
        self::assertSame('123', $user->getTelegramChatId());
    }

    /**
     * The long polling process keeps its entities between updates, while the code is issued by the web app in
     * another process: the user must be reloaded before its code is checked.
     */
    public function testTheUserIsRefreshedBeforeItsCodeIsChecked(): void
    {
        $user = new User();
        $code = $user->issueTelegramLinkCode(new DateTimeImmutable());

        $repository = $this->createMock(UserRepository::class);
        $repository->method('findOneByTelegramLinkCodeHash')->willReturn($user);
        $repository->method('findAllByTelegramChatId')->willReturn([]);
        $repository->expects(self::once())->method('refresh')->with($user);

        new LinkTelegramChatHandler($repository)(new LinkTelegramChatCommand($code, '123'));
    }

    public function testAnUnknownCodeLinksNothing(): void
    {
        $repository = $this->createMock(UserRepository::class);
        $repository->method('findOneByTelegramLinkCodeHash')->willReturn(null);
        $repository->expects(self::never())->method('refresh');
        $repository->expects(self::never())->method('save');

        self::assertFalse(new LinkTelegramChatHandler($repository)(new LinkTelegramChatCommand('nope', '123')));
    }
}
