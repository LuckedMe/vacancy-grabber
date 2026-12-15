<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\UpdateProfileHandler;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/** @see UpdateProfileHandler */
final readonly class UpdateProfileCommand
{
    public function __construct(
        public Uuid $userId,
        public ?string $firstName,
        public ?string $lastName,
        public string $email,
        public ?string $telegramUsername,
        public bool $telegramNotificationsEnabled,
        #[SensitiveParameter]
        public ?string $currentPassword = null,
        public ?string $locale = null,
    ) {
    }
}
