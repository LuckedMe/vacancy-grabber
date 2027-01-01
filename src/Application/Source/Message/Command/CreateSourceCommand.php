<?php

declare(strict_types=1);

namespace App\Application\Source\Message\Command;

use App\Application\Source\MessageHandler\Command\CreateSourceHandler;
use App\Domain\Source\Entity\SourceGrabber;
use Symfony\Component\Uid\Uuid;

/** @see CreateSourceHandler */
final readonly class CreateSourceCommand
{
    public function __construct(
        public Uuid $userId,
        public ?SourceGrabber $grabber,
        public ?string $name,
        public ?string $url,
        public ?bool $active,
        public ?string $description = null,
    ) {
    }
}
