<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\NotifyAdminsOfSignUpCommand;
use App\Application\User\MessageHandler\Command\NotifyAdminsOfSignUpHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;
use RuntimeException;

final class NotifyAdminsOfSignUpHandlerTest extends Unit
{
    use TranslatorTrait;

    public function testOneFailingChatDoesNotStopTheOthersOrTheSignUp(): void
    {
        $first = new User();
        $first->changeTelegramChatId('1');
        $second = new User();
        $second->changeTelegramChatId('2');

        $repository = $this->createStub(UserRepository::class);
        $repository->method('findAllAdminsWithTelegramChat')->willReturn([$first, $second]);

        $sent   = [];
        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn(true);
        $sender->method('send')->willReturnCallback(static function (string $chatId, string $text) use (&$sent): void {
            if ($chatId === '1') {
                throw new RuntimeException('chat not found');
            }

            $sent[$chatId] = $text;
        });

        (new NotifyAdminsOfSignUpHandler($repository, $sender, new NullLogger(), 'https://example.com/', $this->translator()))(new NotifyAdminsOfSignUpCommand('new+tag@example.com'));

        self::assertStringContainsString('new+tag@example.com', $sent['2']);
        self::assertStringContainsString(
            'https://example.com/admin/user-regular/list?filter%5Bemail%5D%5Bvalue%5D=new%2Btag%40example.com',
            $sent['2'],
        );
    }
}
