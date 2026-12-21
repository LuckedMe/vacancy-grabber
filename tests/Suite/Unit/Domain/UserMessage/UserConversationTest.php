<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Domain\UserMessage;

use App\Domain\User\Entity\User;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Entity\UserMessageDirection;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use Carbon\CarbonImmutable;
use Codeception\Test\Unit;
use DateTimeImmutable;
use ReflectionProperty;

final class UserConversationTest extends Unit
{
    public function testReceiveAddsAnIncomingSavedMessage(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', 'ann_tg');
        $message      = $conversation->receive('Hello', 'Ann', 'ann@example.com', 'ann_tg', new DateTimeImmutable('2026-12-21 10:00:00'));

        self::assertSame(UserMessageDirection::FromUser, $message->getDirection());
        self::assertSame(UserMessageStatus::Saved, $message->getStatus());
        self::assertSame('Hello', $message->getText());
        self::assertSame($conversation, $message->getConversation());
        self::assertSame([$message], $conversation->getMessages());
    }

    public function testReceiveRefreshesContactDataAndLastMessageTime(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'old@example.com', null);
        $conversation->receive('One', 'Ann', 'old@example.com', null, new DateTimeImmutable('2026-12-21 10:00:00'));
        $conversation->receive('Two', 'Ann Lee', 'new@example.com', 'ann_lee', new DateTimeImmutable('2026-12-21 11:00:00'));

        self::assertSame('Ann Lee', $conversation->getName());
        self::assertSame('new@example.com', $conversation->getEmail());
        self::assertSame('ann_lee', $conversation->getTelegramUsername());
        self::assertEquals(new DateTimeImmutable('2026-12-21 11:00:00'), $conversation->getLastMessageAt());
        self::assertCount(2, $conversation->getMessages());
        self::assertSame(2, $conversation->countIncoming());
        self::assertSame(0, $conversation->countOutgoing());
    }

    public function testDeliveredMessageChangesStatus(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', null);
        $message      = $conversation->receive('Hello', 'Ann', 'ann@example.com', null, new DateTimeImmutable());

        $message->markDelivered();

        self::assertSame(UserMessageStatus::Delivered, $message->getStatus());
    }

    public function testAnswerAndFailedAnswerAreOutgoingMessages(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', null);
        $incoming     = $conversation->receive('Help', 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 10:00:00'));

        $sent   = $conversation->answer(null, 'On it', $incoming, new DateTimeImmutable('2026-12-21 10:05:00'));
        $failed = $conversation->failAnswer(null, 'Again', null, 'Telegram can not be reached', new DateTimeImmutable('2026-12-21 10:06:00'));

        self::assertSame(UserMessageDirection::ToUser, $sent->getDirection());
        self::assertSame(UserMessageStatus::Sent, $sent->getStatus());
        self::assertSame($incoming, $sent->getReplyTo());
        self::assertSame(UserMessageStatus::Failed, $failed->getStatus());
        self::assertSame('Telegram can not be reached', $failed->getError());
        self::assertSame(2, $conversation->countOutgoing());
        self::assertSame(1, $conversation->countIncoming());
        self::assertSame($incoming, $conversation->getLastIncoming());
    }

    public function testCanBeAnsweredNeedsUserWithChat(): void
    {
        self::assertFalse(UserConversation::open(null, 'Ann', 'ann@example.com', null)->canBeAnswered());

        $user         = User::register('ann@example.com');
        $conversation = UserConversation::open($user, 'Ann', 'ann@example.com', null);

        self::assertFalse($conversation->canBeAnswered());

        $user->changeTelegramChatId('1');

        self::assertTrue($conversation->canBeAnswered());
    }

    public function testForgettingAMessageRemovesItAndMovesTheLastMessageTimeBack(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', null);
        $first        = $conversation->receive('One', 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 10:00:00'));
        $second       = $conversation->receive('Two', 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 11:00:00'));
        $this->stamp($first, '2026-12-21 10:00:00');
        $this->stamp($second, '2026-12-21 11:00:00');

        $conversation->forget($second);

        self::assertSame([$first], $conversation->getMessages());
        self::assertEquals(new DateTimeImmutable('2026-12-21 10:00:00'), $conversation->getLastMessageAt());
    }

    public function testForgettingTheOnlyMessageLeavesNoLastMessageTime(): void
    {
        $conversation = UserConversation::open(null, 'Ann', 'ann@example.com', null);
        $only         = $conversation->receive('One', 'Ann', 'ann@example.com', null, new DateTimeImmutable('2026-12-21 10:00:00'));

        $conversation->forget($only);

        self::assertSame([], $conversation->getMessages());
        self::assertNull($conversation->getLastMessageAt());
    }

    private function stamp(UserMessage $message, string $at): void
    {
        (new ReflectionProperty($message, 'createdAt'))->setValue($message, new CarbonImmutable($at));
    }
}
