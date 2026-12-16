<?php

declare(strict_types=1);

namespace App\Infrastructure\Cms;

use App\Application\User\ContactPublisher;
use LuckedMe\CmsClientBundle\Service\ContactsService;

final readonly class CmsContactPublisher implements ContactPublisher
{
    public function __construct(private ContactsService $contactsService)
    {
    }

    public function publish(string $name, string $email, string $message, ?string $telegramUsername): void
    {
        $this->contactsService->postContacts(
            fields: ['name', 'email', 'telegram_username', 'message'],
            context: [
                'name'              => $name,
                'email'             => $email,
                'telegram_username' => $telegramUsername,
                'message'           => $message,
            ],
            // a failure must reach the worker, which then retries
            throwException: true,
        );
    }
}
