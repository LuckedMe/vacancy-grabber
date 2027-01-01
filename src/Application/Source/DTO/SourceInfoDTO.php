<?php

declare(strict_types=1);

namespace App\Application\Source\DTO;

use App\Application\Source\DTOFactory\SourceInfoDTOFactory;
use App\Domain\Source\Entity\SourceGrabber;
use Carbon\CarbonImmutable;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Uid\Uuid;

/** @see SourceInfoDTOFactory */
final readonly class SourceInfoDTO
{
    public function __construct(
        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public Uuid $id,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public ?SourceGrabber $grabber,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public ?string $name,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public ?string $url,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public ?bool $active,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        public ?string $description,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        #[OA\Property(type: 'string', format: 'date-time')]
        public ?CarbonImmutable $lastGrabbedAt,

        #[Groups([
            'source_collection',
            'source_info',
        ])]
        #[OA\Property(type: 'string', format: 'date-time')]
        #[SerializedName('created_at')]
        public ?CarbonImmutable $createdAt,
    ) {
    }
}
