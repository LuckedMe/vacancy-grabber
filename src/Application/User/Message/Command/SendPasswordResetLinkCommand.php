<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\Shared\Bus\HighPriorityAsyncMessageInterface;
use App\Application\User\MessageHandler\Command\SendPasswordResetLinkHandler;

/** @see SendPasswordResetLinkHandler */
final readonly class SendPasswordResetLinkCommand implements HighPriorityAsyncMessageInterface
{
    public function __construct(
        public string $email,
    ) {
    }
}
