<?php

declare(strict_types=1);

namespace App\Application\User\DTO;

use App\Application\User\DTOFactory\MeDTOFactory;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Groups;

/** @see MeDTOFactory */
final readonly class MeDTO
{
    public function __construct(
        #[Groups(['me_details'])]
        public string $email,

        #[Groups(['me_details'])]
        #[OA\Property(type: 'array', items: new OA\Items(type: 'string'))]
        public array $roles,

        #[Groups(['me_details'])]
        public string $locale,
    ) {
    }
}
