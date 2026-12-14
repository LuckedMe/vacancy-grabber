<?php

declare(strict_types=1);

namespace App\Application\Vacancy\Message\Command;

use App\Application\Vacancy\MessageHandler\Command\PatchVacancyCompanyNoteHandler;
use Carbon\CarbonImmutable;
use Symfony\Component\Uid\Uuid;

/** @see PatchVacancyCompanyNoteHandler */
final readonly class PatchVacancyCompanyNoteCommand
{
    public function __construct(
        public ?Uuid $userId,
        public Uuid $companyId,
        public Uuid $noteId,
        public array $properties,
        public ?CarbonImmutable $notedAt = null,
        public ?string $description = null,
    ) {
    }
}
