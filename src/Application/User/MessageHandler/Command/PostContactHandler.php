<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\ContactPublisher;
use App\Application\User\Message\Command\PostContactCommand;

final readonly class PostContactHandler implements CommandHandlerInterface
{
    public function __construct(
        private ContactPublisher $contactPublisher,
    ) {
    }

    public function __invoke(PostContactCommand $command): void
    {
        $this->contactPublisher->publish($command->name, $command->email, $command->message, $command->telegramUsername);
    }
}
