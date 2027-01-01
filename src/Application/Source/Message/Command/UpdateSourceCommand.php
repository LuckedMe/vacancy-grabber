<?php

declare(strict_types=1);

namespace App\Application\Source\Message\Command;

use App\Application\Source\MessageHandler\Command\UpdateSourceHandler;
use App\Domain\Source\Entity\SourceGrabber;
use Symfony\Component\Uid\Uuid;

/** @see UpdateSourceHandler */
final readonly class UpdateSourceCommand
{
    public function __construct(
        public Uuid $userId,
        public Uuid $sourceId,
        public ?SourceGrabber $grabber,
        public ?string $name,
        public ?string $url,
        public ?bool $active,
        public ?string $description = null,
    ) {
    }
}
