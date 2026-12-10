<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

use Symfony\Component\Serializer\Attribute\Groups;

final readonly class TelegramLinkDTO
{
    public function __construct(
        #[Groups(['telegram_link'])]
        public string $url,
    ) {
    }
}
