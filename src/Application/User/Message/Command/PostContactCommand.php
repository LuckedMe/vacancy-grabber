<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\Shared\Bus\StandardPriorityAsyncMessageInterface;
use App\Application\User\MessageHandler\Command\PostContactHandler;

/** @see PostContactHandler */
final readonly class PostContactCommand implements StandardPriorityAsyncMessageInterface
{
    public function __construct(
        public string $name,
        public string $email,
        public string $message,
        public ?string $telegramUsername = null,
    ) {
    }
}
