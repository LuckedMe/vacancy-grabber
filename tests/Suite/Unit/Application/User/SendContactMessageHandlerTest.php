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
use App\Domain\Shared\AbstractEntity;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use DateTimeImmutable;
use Psr\Log\NullLogger;
use ReflectionProperty;
use RuntimeException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Uid\Uuid;

use function in_array;
use function random_int;

final class SendContactMessageHandlerTest extends Unit
{
    use TranslatorTrait;

    /** @var array<string, string> */
    private array $sent = [];

    /** @var list<object> */
    private array $queued = [];

    /** @var list<UserConversation> */
    private array $saved = [];

    /** @var list<string> */
    private array $events = [];

    public function testEveryRecipientGetsTheMessageAsTyped(): void
    {
        $this->handle(['1', '2']);

        $text = "Contact us message\nFrom: Ann Lee <ann@example.com>\nConversation: " . $this->link($this->saved[0]) . "\n\nHello <b>there</b>\nSecond line";
        self::assertSame(['1' => $text, '2' => $text], $this->sent);
    }

    public function testTheLinkOpensTheConversationInTheAdmin(): void
    {
        $this->handle(['1']);

        self::assertSame('https://example.test/admin/user-conversation/' . $this->saved[0]->getId() . '/show', $this->link($this->saved[0]));
        self::assertStringContainsString('Conversation: https://example.test/admin/user-conversation/', $this->sent['1']);
        self::assertStringNotContainsString('test//admin', $this->sent['1']);
    }

    public function testAReturningUserGetsTheLinkOfTheSameConversation(): void
    {
        $user     = new User();
        $existing = UserConversation::open($user, 'Ann', 'old@example.com', null);
        $existing->receive('Earlier', 'Ann', 'old@example.com', null, new DateTimeImmutable('2026-12-20 10:00:00'));
        $this->persisted($existing);

        $this->handle(['1'], sender: $user, existing: $existing);

        self::assertStringContainsString($this->link($existing), $this->sent['1']);
        self::assertSame($existing, $this->saved[0]);
    }

    public function testEveryMessageOfAVisitorLinksItsOwnConversation(): void
    {
        $this->handle(['1']);
        $first = $this->link($this->saved[0]);

        $this->handle(['1']);

        self::assertNotSame($first, $this->link($this->saved[0]));
        self::assertStringContainsString($this->link($this->saved[0]), $this->sent['1']);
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

            self::assertStringContainsString("From: Ann Lee <ann@example.com>\nTelegram: @ann_lee\nConversation: https://example.test/admin/user-conversation/", $this->sent['1'], $typed);
        }
    }

    public function testOneFailingChatStillSucceeds(): void
    {
        $this->handle(['1', '2'], failing: ['1']);

        self::assertSame(['2'], array_map('strval', array_keys($this->sent)));
    }

    public function testNobodyReachedReturnsFalseAndKeepsTheMessage(): void
    {
        self::assertFalse($this->handle(['1', '2'], failing: ['1', '2']));
        self::assertCount(1, $this->saved);
        self::assertSame(UserMessageStatus::Saved, $this->saved[0]->getLastIncoming()?->getStatus());
        self::assertSame([], $this->queued);
    }

    public function testBotOffReturnsFalseAndKeepsTheMessage(): void
    {
        self::assertFalse($this->handle(['1'], enabled: false));
        self::assertCount(1, $this->saved);
    }

    public function testNoRecipientsReturnsFalseAndKeepsTheMessage(): void
    {
        self::assertFalse($this->handle([]));
        self::assertCount(1, $this->saved);
    }

    public function testMessageIsStoredBeforeItIsSent(): void
    {
        $this->handle(['1']);

        self::assertSame(['saved-undelivered', 'sent', 'saved-delivered'], $this->events);
        $conversation = $this->saved[0];
        self::assertSame('Ann Lee', $conversation->getName());
        self::assertSame('ann@example.com', $conversation->getEmail());
        self::assertNull($conversation->getUser());
        self::assertCount(1, $conversation->getMessages());
        self::assertSame("Hello <b>there</b>\nSecond line", $conversation->getMessages()[0]->getText());
        self::assertSame(UserMessageStatus::Delivered, $conversation->getMessages()[0]->getStatus());
        self::assertNotNull($conversation->getLastMessageAt());
    }

    public function testConversationIsLinkedToTheUser(): void
    {
        $user = new User();

        $this->handle(['1'], sender: $user);

        self::assertSame($user, $this->saved[0]->getUser());
    }

    public function testAnEmailOfNoAccountStoresNullUser(): void
    {
        $this->handle(['1'], sender: null);

        self::assertNotEmpty($this->saved);
        self::assertNull($this->saved[0]->getUser());
    }

    public function testAnotherMessageOfTheSameUserJoinsTheirConversation(): void
    {
        $user     = new User();
        $existing = UserConversation::open($user, 'Ann', 'old@example.com', null);
        $existing->receive('Earlier', 'Ann', 'old@example.com', null, new DateTimeImmutable('2026-12-20 10:00:00'));

        $this->handle(['1'], sender: $user, existing: $existing);

        self::assertSame($existing, $this->saved[0]);
        self::assertCount(2, $existing->getMessages());
        self::assertSame("Hello <b>there</b>\nSecond line", $existing->getMessages()[1]->getText());
        // the contact data is the latest typed
        self::assertSame('ann@example.com', $existing->getEmail());
    }

    public function testEachMessageOfAVisitorOpensItsOwnConversation(): void
    {
        $this->handle(['1']);
        $first = $this->saved[0];

        $this->handle(['1']);

        self::assertNotSame($first, $this->saved[0]);
    }

    public function testCaptchaFailureSendsNothing(): void
    {
        try {
            $this->handle(['1'], captchaOk: false);
            self::fail('The captcha was not checked');
        } catch (ValidationFailedException) {
            self::assertSame([], $this->sent);
            self::assertSame([], $this->queued);
            self::assertSame([], $this->saved);
        }
    }

    public function testRateLimitStoresNothing(): void
    {
        $storage = new InMemoryStorage();
        $this->handle(['1'], limiterStorage: $storage, ip: '203.0.113.9');
        $this->saved = [];

        try {
            $this->handle(['1'], limit: 1, limiterStorage: $storage, ip: '203.0.113.9', reset: false);
            self::fail('The limit was not checked');
        } catch (ValidationFailedException) {
            self::assertSame([], $this->saved);
        }
    }

    private function handle(array $chatIds, array $failing = [], bool $enabled = true, bool $captchaOk = true, ?string $telegramUsername = null, ?User $sender = null, int $limit = 1, ?InMemoryStorage $limiterStorage = null, ?string $ip = null, bool $reset = true, ?UserConversation $existing = null): bool
    {
        if ($reset) {
            $this->saved  = [];
            $this->events = [];
            $this->sent   = [];
            $this->queued = [];
        }

        $admins = array_map(static function (string $chatId): User {
            $user = new User();
            $user->changeTelegramChatId($chatId);

            return $user;
        }, $chatIds);

        // a stored user has its id
        if ($sender !== null && $sender->getId() === null) {
            (new ReflectionProperty(AbstractEntity::class, 'id'))->setValue($sender, Uuid::v7());
        }

        $repository = $this->createStub(UserRepository::class);
        $repository->method('findAllAdminsWithTelegramChat')->willReturn($admins);
        $repository->method('findOneByIdentifier')->willReturnCallback(static fn (string $identifier): ?User => $identifier === 'ann@example.com' ? $sender : null);

        $conversations = $this->createStub(UserConversationRepository::class);
        $conversations->method('findOneByUserId')->willReturn($existing);
        $conversations->method('save')->willReturnCallback(function (UserConversation $conversation): void {
            // the database assigns the id on the first save
            $this->persisted($conversation);
            $this->saved[]  = $conversation;
            $this->events[] = $conversation->getLastIncoming()?->getStatus() === UserMessageStatus::Delivered ? 'saved-delivered' : 'saved-undelivered';
        });

        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn($enabled);
        $sender->method('send')->willReturnCallback(function (string $chatId, string $text) use ($failing): void {
            if (in_array($chatId, $failing, true)) {
                throw new RuntimeException('chat not found');
            }

            $this->sent[$chatId] = $text;
            $this->events[]      = 'sent';
        });

        $captcha = $this->createStub(CaptchaVerifier::class);
        $captcha->method('verify')->willReturn($captchaOk);

        $limiter = new RateLimiterFactory(['id' => 'contact_us', 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => '1 hour'], $limiterStorage ?? new InMemoryStorage());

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
            $conversations,
            'https://example.test/',
        );

        return $handler(new SendContactMessageCommand(
            'Ann Lee',
            'ann@example.com',
            "Hello <b>there</b>\nSecond line",
            'token',
            $ip ?? '203.0.113.' . random_int(1, 254),
            $telegramUsername,
        ));
    }

    private function persisted(UserConversation $conversation): void
    {
        if ($conversation->getId() === null) {
            (new ReflectionProperty(AbstractEntity::class, 'id'))->setValue($conversation, Uuid::v7());
        }
    }

    private function link(UserConversation $conversation): string
    {
        return 'https://example.test/admin/user-conversation/' . $conversation->getId() . '/show';
    }
}
