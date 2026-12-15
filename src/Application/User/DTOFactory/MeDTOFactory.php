<?php

declare(strict_types=1);

namespace App\Application\User\DTOFactory;

use App\Application\User\DTO\MeDTO;
use App\Domain\User\Entity\User;

final readonly class MeDTOFactory
{
    public function fromEntity(User $user): MeDTO
    {
        return new MeDTO(
            email: (string) $user->getEmail(),
            roles: $user->getRoles(),
            locale: $user->getLocale(),
        );
    }
}
