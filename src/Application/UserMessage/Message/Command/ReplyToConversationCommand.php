<?php

declare(strict_types=1);

namespace App\Application\UserMessage\Message\Command;

use App\Application\UserMessage\MessageHandler\Command\ReplyToConversationHandler;
use Symfony\Component\Uid\Uuid;

/**
 * @see ReplyToConversationHandler
 *
 * $inReplyToMessageId is the incoming message chosen in "About the message"; empty means the answer is about nothing in particular.
 */
final readonly class ReplyToConversationCommand
{
    public function __construct(
        public Uuid $conversationId,
        public ?Uuid $adminId,
        public string $text,
        public ?Uuid $inReplyToMessageId = null,
    ) {
    }
}
