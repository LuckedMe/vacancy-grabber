<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\Shared\Bus\StandardPriorityAsyncMessageInterface;
use App\Application\User\MessageHandler\Command\NotifyAdminsOfSignUpHandler;

/** @see NotifyAdminsOfSignUpHandler */
final readonly class NotifyAdminsOfSignUpCommand implements StandardPriorityAsyncMessageInterface
{
    public function __construct(
        public string $email,
    ) {
    }
}
