<?php

declare(strict_types=1);

namespace App\Application\User\MessageHandler\Command;

use App\Application\Shared\Bus\CommandHandlerInterface;
use App\Application\User\Message\Command\PostContactCommand;
use LuckedMe\CmsClientBundle\Service\ContactsService;

final readonly class PostContactHandler implements CommandHandlerInterface
{
    public function __construct(
        private ContactsService $contactsService,
    ) {
    }

    public function __invoke(PostContactCommand $command): void
    {
        $this->contactsService->postContacts(
            fields: ['name', 'email', 'telegram_username', 'message'],
            context: [
                'name'              => $command->name,
                'email'             => $command->email,
                'telegram_username' => $command->telegramUsername,
                'message'           => $command->message,
            ],
            // a failure must reach the worker, which then retries
            throwException: true,
        );
    }
}
