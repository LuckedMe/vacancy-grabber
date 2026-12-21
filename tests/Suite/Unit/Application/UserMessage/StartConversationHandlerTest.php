<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\UserMessage;

use App\Application\Exception\Validation\ValidationFailedException;
use App\Application\UserMessage\Message\Command\StartConversationCommand;
use App\Application\UserMessage\MessageHandler\Command\StartConversationHandler;
use App\Domain\Shared\AbstractEntity;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use ReflectionProperty;
use Symfony\Component\Uid\Uuid;

use function str_repeat;

final class StartConversationHandlerTest extends Unit
{
    use TranslatorTrait;

    /** @var list<UserConversation> */
    private array $saved = [];

    public function testOpensAnEmptyConversationWithTheUser(): void
    {
        $user = User::register('ann@example.com', 'Ann', 'Lee');
        $user->changeTelegramChatId('42');
        $user->changeTelegramUsername('ann_lee');

        $id = $this->handle($user);

        self::assertCount(1, $this->saved);
        $conversation = $this->saved[0];
        self::assertSame($id, $conversation->getId());
        self::assertSame($user, $conversation->getUser());
        self::assertSame('Ann Lee', $conversation->getName());
        self::assertSame('ann@example.com', $conversation->getEmail());
        self::assertSame('ann_lee', $conversation->getTelegramUsername());
        self::assertSame([], $conversation->getMessages());
        self::assertTrue($conversation->canBeAnswered());
    }

    public function testTheEmailIsTheNameOfAUserWithoutOne(): void
    {
        $user = User::register('ann@example.com');
        $user->changeTelegramChatId('42');

        $this->handle($user);

        self::assertSame('ann@example.com', $this->saved[0]->getName());
    }

    public function testALongNameIsShortenedToTheColumn(): void
    {
        $user = User::register('ann@example.com', str_repeat('A', 200), str_repeat('B', 200));
        $user->changeTelegramChatId('42');

        $this->handle($user);

        self::assertSame(100, mb_strlen($this->saved[0]->getName()));
    }

    public function testAnExistingConversationIsReusedNotDuplicated(): void
    {
        $user = User::register('ann@example.com');
        $user->changeTelegramChatId('42');
        $existing = UserConversation::open($user, 'Ann', 'ann@example.com', null);
        $this->persisted($existing);

        $id = $this->handle($user, $existing);

        self::assertSame($existing->getId(), $id);
        self::assertSame([], $this->saved);
    }

    public function testAUserWithoutALinkedChatIsRefused(): void
    {
        $this->expectException(ValidationFailedException::class);

        $this->handle(User::register('ann@example.com'));
    }

    public function testAnUnknownUserIsRefused(): void
    {
        $this->expectException(ValidationFailedException::class);

        $this->handle(null);
    }

    private function handle(?User $user, ?UserConversation $existing = null): Uuid
    {
        $users = $this->createStub(UserRepository::class);
        $users->method('findOneById')->willReturn($user);

        $conversations = $this->createStub(UserConversationRepository::class);
        $conversations->method('findOneByUserId')->willReturn($existing);
        $conversations->method('save')->willReturnCallback(function (UserConversation $conversation): void {
            $this->persisted($conversation);
            $this->saved[] = $conversation;
        });

        return (new StartConversationHandler($users, $conversations, $this->translator()))(new StartConversationCommand(Uuid::v7()));
    }

    private function persisted(UserConversation $conversation): void
    {
        if ($conversation->getId() === null) {
            (new ReflectionProperty(AbstractEntity::class, 'id'))->setValue($conversation, Uuid::v7());
        }
    }
}
