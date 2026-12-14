<?php

declare(strict_types=1);

namespace App\Application\Vacancy\Message\Command;

use App\Application\Vacancy\MessageHandler\Command\UpdateVacancyCompanyNoteHandler;
use Carbon\CarbonImmutable;
use Symfony\Component\Uid\Uuid;

/** @see UpdateVacancyCompanyNoteHandler */
final readonly class UpdateVacancyCompanyNoteCommand
{
    public function __construct(
        public ?Uuid $userId,
        public Uuid $companyId,
        public Uuid $noteId,
        public ?CarbonImmutable $notedAt = null,
        public ?string $description = null,
    ) {
    }
}
