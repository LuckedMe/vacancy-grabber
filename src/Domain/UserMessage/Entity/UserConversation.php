<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Entity;

use App\Domain\Shared\AbstractEntity;
use App\Domain\User\Entity\User;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

use function array_filter;
use function array_values;
use function count;

/**
 * Everything one user wrote to us through Contact Us and everything the admins answered. A logged-in user has one
 * conversation; a visitor without an account cannot be recognised, so each of their messages opens its own.
 */
class UserConversation extends AbstractEntity
{
    private ?User $user = null;

    private string $name = '';

    private string $email = '';

    private ?string $telegramUsername = null;

    private ?DateTimeImmutable $lastMessageAt = null;

    /** @var Collection<int, UserMessage> */
    private Collection $messages;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
    }

    public static function open(?User $user, string $name, string $email, ?string $telegramUsername): self
    {
        $conversation                   = new self();
        $conversation->user             = $user;
        $conversation->name             = $name;
        $conversation->email            = $email;
        $conversation->telegramUsername = $telegramUsername;

        return $conversation;
    }

    public function __toString(): string
    {
        return $this->getId() ? $this->name . ' <' . $this->email . '>' : 'New Entity';
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getTelegramUsername(): ?string
    {
        return $this->telegramUsername;
    }

    public function getLastMessageAt(): ?DateTimeImmutable
    {
        return $this->lastMessageAt;
    }

    /**
     * @return list<UserMessage>
     */
    public function getMessages(): array
    {
        return array_values($this->messages->toArray());
    }

    public function countIncoming(): int
    {
        return count(array_filter($this->getMessages(), static fn (UserMessage $message): bool => $message->isFromUser()));
    }

    public function countOutgoing(): int
    {
        return count($this->messages) - $this->countIncoming();
    }

    public function getLastIncoming(): ?UserMessage
    {
        $incoming = array_filter($this->getMessages(), static fn (UserMessage $message): bool => $message->isFromUser());

        return $incoming === [] ? null : array_values($incoming)[count($incoming) - 1];
    }

    public function getLastMessage(): ?UserMessage
    {
        $messages = $this->getMessages();

        return $messages === [] ? null : $messages[count($messages) - 1];
    }

    /**
     * The bot can write only to a chat that is linked to the user's account.
     */
    public function canBeAnswered(): bool
    {
        return $this->user?->getTelegramChatId() !== null;
    }

    /**
     * A new message of the user. Name, email and Telegram username are the latest the user typed.
     */
    public function receive(string $text, string $name, string $email, ?string $telegramUsername, DateTimeImmutable $now): UserMessage
    {
        $this->name             = $name;
        $this->email            = $email;
        $this->telegramUsername = $telegramUsername;

        return $this->add(new UserMessage($this, UserMessageDirection::FromUser, $text, UserMessageStatus::Saved), $now);
    }

    public function answer(?User $admin, string $text, ?UserMessage $inReplyTo, DateTimeImmutable $now): UserMessage
    {
        return $this->add(new UserMessage($this, UserMessageDirection::ToUser, $text, UserMessageStatus::Sent, $admin, $inReplyTo), $now);
    }

    public function failAnswer(?User $admin, string $text, ?UserMessage $inReplyTo, string $error, DateTimeImmutable $now): UserMessage
    {
        return $this->add(new UserMessage($this, UserMessageDirection::ToUser, $text, UserMessageStatus::Failed, $admin, $inReplyTo, $error), $now);
    }

    /**
     * An admin deleted a message of the thread: the last message time goes back to the newest message that is left.
     */
    public function forget(UserMessage $message): void
    {
        $this->messages->removeElement($message);
        $this->lastMessageAt = $this->getLastMessage()?->getCreatedAt()?->toDateTimeImmutable();
    }

    private function add(UserMessage $message, DateTimeImmutable $now): UserMessage
    {
        $this->messages->add($message);
        $this->lastMessageAt = $now;

        return $message;
    }
}
