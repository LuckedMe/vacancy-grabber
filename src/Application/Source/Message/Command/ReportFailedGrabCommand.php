<?php

declare(strict_types=1);

namespace App\Application\Source\Message\Command;

use Symfony\Component\Uid\Uuid;

/**
 * Tells the owner that a grab running in the background gave no result.
 */
final readonly class ReportFailedGrabCommand
{
    public function __construct(
        public Uuid $userId,
        public Uuid $sourceId,
        public bool $refused = false,
    ) {
    }
}
