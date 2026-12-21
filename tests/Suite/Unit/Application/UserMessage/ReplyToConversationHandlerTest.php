<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\UserMessage;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\Telegram\TelegramSender;
use App\Application\UserMessage\Message\Command\ReplyToConversationCommand;
use App\Application\UserMessage\MessageHandler\Command\ReplyToConversationHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Entity\UserMessageDirection;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Domain\UserMessage\Repository\UserMessageRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use DateTimeImmutable;
use RuntimeException;
use Symfony\Component\Uid\Uuid;

use function array_keys;
use function array_map;

final class ReplyToConversationHandlerTest extends Unit
{
    use TranslatorTrait;

    /** @var array<string, string> */
    private array $sent = [];

    private int $saves = 0;

    private bool $telegramDown = false;

    private ?UserMessage $found = null;

    public function testSendsToTheLinkedChatAndStoresASentMessage(): void
    {
        $conversation = $this->conversation(chatId: '42');

        $this->handle($conversation, "Thanks\nWe will help");

        self::assertSame(['42'], array_map('strval', array_keys($this->sent)));
        self::assertStringContainsString("Thanks\nWe will help", $this->sent['42']);
        self::assertSame(1, $this->saves);
        $outgoing = $conversation->getMessages()[2];
        self::assertSame(UserMessageDirection::ToUser, $outgoing->getDirection());
        self::assertSame(UserMessageStatus::Sent, $outgoing->getStatus());
    }

    public function testWithoutAChosenMessageThereIsNoQuote(): void
    {
        $conversation = $this->conversation(chatId: '42');

        $this->handle($conversation, 'Thanks');

        self::assertSame("Message from support:\n\nThanks", $this->sent['42']);
        self::assertNull($conversation->getMessages()[2]->getReplyTo());
    }

    public function testQuotesTheChosenMessage(): void
    {
        $conversation = $this->conversation(chatId: '42');
        $this->found  = $conversation->getMessages()[0];

        $this->handle($conversation, 'Thanks', inReplyTo: Uuid::v7());

        self::assertSame("Reply to your message \"First question\":\n\nThanks", $this->sent['42']);
        self::assertSame($this->found, $conversation->getMessages()[2]->getReplyTo());
    }

    public function testMessageOfAnotherConversationGivesThePlainText(): void
    {
        $conversation = $this->conversation(chatId: '42');
        $other        = UserConversation::open(null, 'Bob', 'bob@example.com', null);
        $this->found  = $other->receive('Bob wrote', 'Bob', 'bob@example.com', null, new DateTimeImmutable());

        $this->handle($conversation, 'Thanks', inReplyTo: Uuid::v7());

        self::assertSame("Message from support:\n\nThanks", $this->sent['42']);
        self::assertNull($conversation->getMessages()[2]->getReplyTo());
    }

    public function testAnOutgoingMessageCannotBeChosen(): void
    {
        $conversation = $this->conversation(chatId: '42');
        $this->found  = $conversation->answer(null, 'Our earlier answer', null, new DateTimeImmutable('2026-12-21 11:30:00'));

        $this->handle($conversation, 'Thanks', inReplyTo: Uuid::v7());

        self::assertSame("Message from support:\n\nThanks", $this->sent['42']);
        self::assertNull($conversation->getMessages()[3]->getReplyTo());
    }

    public function testAnUnknownMessageIdGivesThePlainText(): void
    {
        $conversation = $this->conversation(chatId: '42');
        $this->found  = null;

        $this->handle($conversation, 'Thanks', inReplyTo: Uuid::v7());

        self::assertSame("Message from support:\n\nThanks", $this->sent['42']);
        self::assertNull($conversation->getMessages()[2]->getReplyTo());
    }

    public function testNotificationsSettingIsIgnored(): void
    {
        $this->handle($this->conversation(chatId: '42', notifications: false), 'Thanks');

        self::assertArrayHasKey('42', $this->sent);
    }

    public function testRefusesAConversationWithoutUser(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', null);
        $conversation->receive('Hi', 'Ann', 'ann@example.com', null, new DateTimeImmutable());

        $this->expectRefusal($conversation);
        self::assertCount(1, $conversation->getMessages());
    }

    public function testRefusesAUserWithoutChat(): void
    {
        $conversation = $this->conversation(chatId: null);

        $this->expectRefusal($conversation);
        self::assertCount(2, $conversation->getMessages());
    }

    public function testStoresAFailedMessageWhenTelegramThrows(): void
    {
        $conversation       = $this->conversation(chatId: '42');
        $this->telegramDown = true;

        $error = $this->handle($conversation, 'Thanks');

        self::assertSame('Telegram can not be reached', $error);
        self::assertSame([], $this->sent);
        self::assertSame(1, $this->saves);
        $failed = $conversation->getMessages()[2];
        self::assertSame(UserMessageStatus::Failed, $failed->getStatus());
        self::assertSame('Telegram can not be reached', $failed->getError());
    }

    public function testRejectsBlankText(): void
    {
        $this->expectException(ValidationFailedException::class);

        $this->handle($this->conversation(chatId: '42'), "  \n ");
    }

    public function testUnknownConversationIsRefused(): void
    {
        $this->expectException(ValidationFailedException::class);

        $this->handle(null, 'Thanks');
    }

    private function expectRefusal(UserConversation $conversation): void
    {
        try {
            $this->handle($conversation, 'Thanks');
            self::fail('The conversation was answered');
        } catch (ValidationFailedException) {
            self::assertSame([], $this->sent);
            self::assertSame(0, $this->saves);
        }
    }

    private function conversation(?string $chatId, bool $notifications = true): UserConversation
    {
        $user = new User();
        $user->changeTelegramChatId($chatId);
        $user->changeTelegramNotificationsEnabled($notifications);

        $conversation = UserConversation::open($user, 'Ann', 'ann@example.com', null);
        $conversation->receive('First question', 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 10:00:00'));
        $conversation->receive("Second question <b>now</b>\nmore", 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 11:00:00'));

        return $conversation;
    }

    private function handle(?UserConversation $conversation, string $text, ?Uuid $inReplyTo = null): ?string
    {
        $conversations = $this->createStub(UserConversationRepository::class);
        $conversations->method('findOneById')->willReturn($conversation);
        $conversations->method('save')->willReturnCallback(function (): void {
            $this->saves++;
        });

        $messages = $this->createStub(UserMessageRepository::class);
        $messages->method('findOneById')->willReturn($this->found);

        $users = $this->createStub(UserRepository::class);
        $users->method('findOneById')->willReturn(new User());

        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn(true);
        $sender->method('send')->willReturnCallback(function (string $chatId, string $text): void {
            if ($this->telegramDown) {
                throw new RuntimeException('Telegram can not be reached');
            }

            $this->sent[$chatId] = $text;
        });

        return (new ReplyToConversationHandler($conversations, $messages, $users, $sender, $this->translator()))(
            new ReplyToConversationCommand(Uuid::v7(), Uuid::v7(), $text, $inReplyTo),
        );
    }
}
