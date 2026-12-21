<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Entity;

use App\Domain\Shared\AbstractEntity;
use App\Domain\User\Entity\User;

use function mb_strimwidth;

/**
 * One message of a conversation: from the user, or an answer of an admin to the user.
 * Created through UserConversation::receive(), answer() and failAnswer().
 */
class UserMessage extends AbstractEntity
{
    public function __construct(
        private UserConversation $conversation,
        private UserMessageDirection $direction,
        private string $text,
        private UserMessageStatus $status,
        private ?User $admin = null,
        private ?UserMessage $replyTo = null,
        private ?string $error = null,
    ) {
    }

    public function __toString(): string
    {
        return $this->getId() ? mb_strimwidth($this->text, 0, 40, '...') : 'New Entity';
    }

    public function getConversation(): UserConversation
    {
        return $this->conversation;
    }

    public function getDirection(): UserMessageDirection
    {
        return $this->direction;
    }

    public function isFromUser(): bool
    {
        return $this->direction === UserMessageDirection::FromUser;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getStatus(): UserMessageStatus
    {
        return $this->status;
    }

    public function getAdmin(): ?User
    {
        return $this->admin;
    }

    public function getReplyTo(): ?UserMessage
    {
        return $this->replyTo;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    /**
     * An incoming message that reached at least one admin.
     */
    public function markDelivered(): void
    {
        $this->status = UserMessageStatus::Delivered;
    }
}
