<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

use App\Application\User\DTOFactory\ProfileDTOFactory;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

/** @see ProfileDTOFactory */
final readonly class ProfileDTO
{
    public function __construct(
        #[Groups(['profile'])]
        #[SerializedName('first_name')]
        public ?string $firstName,

        #[Groups(['profile'])]
        #[SerializedName('last_name')]
        public ?string $lastName,

        #[Groups(['profile'])]
        public string $email,

        #[Groups(['profile'])]
        #[SerializedName('telegram_username')]
        public ?string $telegramUsername,

        #[Groups(['profile'])]
        #[SerializedName('telegram_notifications_enabled')]
        public bool $telegramNotificationsEnabled,

        #[Groups(['profile'])]
        #[SerializedName('telegram_phone')]
        public ?string $telegramPhone,

        #[Groups(['profile'])]
        #[SerializedName('telegram_chat_linked')]
        public bool $telegramChatLinked,

        #[Groups(['profile'])]
        public string $locale,
    ) {
    }
}
