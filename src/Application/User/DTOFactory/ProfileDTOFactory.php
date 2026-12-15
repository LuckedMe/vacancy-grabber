<?php

declare(strict_types=1);

namespace App\Application\User\DTOFactory;

use App\Application\User\DTO\ProfileDTO;
use App\Domain\User\Entity\User;

final readonly class ProfileDTOFactory
{
    public function fromEntity(User $user): ProfileDTO
    {
        return new ProfileDTO(
            firstName: $user->getFirstName(),
            lastName: $user->getLastName(),
            email: (string) $user->getEmail(),
            telegramUsername: $user->getTelegramUsername(),
            telegramNotificationsEnabled: $user->isTelegramNotificationsEnabled(),
            telegramPhone: $user->getTelegramPhone(),
            telegramChatLinked: $user->getTelegramChatId() !== null,
            locale: $user->getLocale(),
        );
    }
}
