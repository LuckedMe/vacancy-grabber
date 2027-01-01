<?php

declare(strict_types=1);

namespace App\Application\Source\DTO;

use App\Application\Source\DTOFactory\SourceDetailsDTOFactory;
use App\Domain\Source\Entity\SourceGrabber;
use Carbon\CarbonImmutable;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Uid\Uuid;

/** @see SourceDetailsDTOFactory */
final readonly class SourceDetailsDTO
{
    public function __construct(
        #[Groups([
            'source_details',
        ])]
        public Uuid $id,

        #[Groups([
            'source_details',
        ])]
        public ?SourceGrabber $grabber,

        #[Groups([
            'source_details',
        ])]
        public ?string $name,

        #[Groups([
            'source_details',
        ])]
        public ?string $url,

        #[Groups([
            'source_details',
        ])]
        public ?bool $active,

        #[Groups([
            'source_details',
        ])]
        public ?string $description,

        #[Groups([
            'source_details',
        ])]
        #[OA\Property(type: 'string', format: 'date-time')]
        public ?CarbonImmutable $lastGrabbedAt,

        #[Groups([
            'source_details',
        ])]
        #[OA\Property(type: 'string', format: 'date-time')]
        #[SerializedName('created_at')]
        public ?CarbonImmutable $createdAt,
    ) {
    }
}
