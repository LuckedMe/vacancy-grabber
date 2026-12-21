<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Security\CaptchaVerifier;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\PostContactCommand;
use App\Application\User\Message\Command\SendContactMessageCommand;
use App\Application\User\MessageHandler\Command\SendContactMessageHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

use function in_array;
use function random_int;

final class SendContactMessageHandlerTest extends Unit
{
    use TranslatorTrait;

    /** @var array<string, string> */
    private array $sent = [];

    /** @var list<object> */
    private array $queued = [];

    public function testEveryRecipientGetsTheMessageAsTyped(): void
    {
        $this->handle(['1', '2']);

        $text = "Contact us message\nFrom: Ann Lee <ann@example.com>\n\nHello <b>there</b>\nSecond line";
        self::assertSame(['1' => $text, '2' => $text], $this->sent);
    }

    public function testTheContactIsQueuedForTheCms(): void
    {
        $this->handle(['1'], telegramUsername: 'ann_lee');

        self::assertEquals(
            [new PostContactCommand('Ann Lee', 'ann@example.com', "Hello <b>there</b>\nSecond line", 'ann_lee')],
            $this->queued,
        );
    }

    public function testTelegramUsernameIsShownAsAMention(): void
    {
        foreach (['ann_lee', '@ann_lee', 'https://t.me/ann_lee', 't.me/ann_lee', 'https://telegram.me/ann_lee'] as $typed) {
            $this->handle(['1'], telegramUsername: $typed);

            self::assertStringContainsString("From: Ann Lee <ann@example.com>\nTelegram: @ann_lee\n\nHello", $this->sent['1'], $typed);
        }
    }

    public function testOneFailingChatStillSucceeds(): void
    {
        $this->handle(['1', '2'], failing: ['1']);

        self::assertSame(['2'], array_map('strval', array_keys($this->sent)));
    }

    public function testNobodyReachedFails(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->handle(['1', '2'], failing: ['1', '2']);
    }

    public function testBotOffFails(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->handle(['1'], enabled: false);
    }

    public function testNoRecipientsFails(): void
    {
        $this->expectException(ValidationFailedException::class);
        $this->handle([]);
    }

    public function testCaptchaFailureSendsNothing(): void
    {
        try {
            $this->handle(['1'], captchaOk: false);
            self::fail('The captcha was not checked');
        } catch (ValidationFailedException) {
            self::assertSame([], $this->sent);
            self::assertSame([], $this->queued);
        }
    }

    private function handle(array $chatIds, array $failing = [], bool $enabled = true, bool $captchaOk = true, ?string $telegramUsername = null): void
    {
        $admins = array_map(static function (string $chatId): User {
            $user = new User();
            $user->changeTelegramChatId($chatId);

            return $user;
        }, $chatIds);

        $repository = $this->createStub(UserRepository::class);
        $repository->method('findAllAdminsWithTelegramChat')->willReturn($admins);

        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn($enabled);
        $sender->method('send')->willReturnCallback(function (string $chatId, string $text) use ($failing): void {
            if (in_array($chatId, $failing, true)) {
                throw new RuntimeException('chat not found');
            }

            $this->sent[$chatId] = $text;
        });

        $captcha = $this->createStub(CaptchaVerifier::class);
        $captcha->method('verify')->willReturn($captchaOk);

        $limiter = new RateLimiterFactory(['id' => 'contact_us', 'policy' => 'fixed_window', 'limit' => 5, 'interval' => '1 hour'], new InMemoryStorage());

        $messageBus = $this->createStub(MessageBus::class);
        $messageBus->method('handleCommand')->willReturnCallback(function (object $message): null {
            $this->queued[] = $message;

            return null;
        });

        $handler = new SendContactMessageHandler(
            $this->translator(),
            $captcha,
            $repository,
            $sender,
            new NullLogger(),
            $limiter,
            $messageBus,
        );

        $handler(new SendContactMessageCommand('Ann Lee', 'ann@example.com', "Hello <b>there</b>\nSecond line", 'token', '203.0.113.' . random_int(1, 254), $telegramUsername));
    }
}
