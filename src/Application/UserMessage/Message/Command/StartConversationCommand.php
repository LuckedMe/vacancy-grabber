<?php

declare(strict_types=1);

namespace App\Application\UserMessage\Message\Command;

use App\Application\UserMessage\MessageHandler\Command\StartConversationHandler;
use Symfony\Component\Uid\Uuid;

/** @see StartConversationHandler */
final readonly class StartConversationCommand
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
