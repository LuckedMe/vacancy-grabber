<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\CreateTelegramLinkHandler;
use Symfony\Component\Uid\Uuid;

/** @see CreateTelegramLinkHandler */
final readonly class CreateTelegramLinkCommand
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
