<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\User\Message\Command\LinkTelegramUserCommand;
use App\Application\User\MessageHandler\Command\LinkTelegramUserHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\User\TelegramChatResolver;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\Uid\Uuid;

final class LinkTelegramUserHandlerTest extends Unit
{
    public function testTelegramFailureDoesNotFailTheSaveThatAskedForTheLink(): void
    {
        $user = new User();
        $user->changeTelegramUsername('ann_lee');

        $repository = $this->createMock(UserRepository::class);
        $repository->method('findOneById')->willReturn($user);
        $repository->expects(self::never())->method('save');

        $resolver = $this->createStub(TelegramChatResolver::class);
        $resolver->method('resolveChatId')->willThrowException(new RuntimeException('409 Conflict: webhook is active'));

        $handler = new LinkTelegramUserHandler($repository, $resolver, new NullLogger());
        $handler(new LinkTelegramUserCommand(Uuid::v4()));

        self::assertNull($user->getTelegramChatId());
    }
}
