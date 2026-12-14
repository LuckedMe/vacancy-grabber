<?php

declare(strict_types=1);

namespace App\Application\Vacancy\Message\Command;

use App\Application\Vacancy\MessageHandler\Command\CreateVacancyCompanyNoteHandler;
use Carbon\CarbonImmutable;
use Symfony\Component\Uid\Uuid;

/** @see CreateVacancyCompanyNoteHandler */
final readonly class CreateVacancyCompanyNoteCommand
{
    public function __construct(
        public ?Uuid $userId,
        public Uuid $companyId,
        public ?CarbonImmutable $notedAt = null,
        public ?string $description = null,
    ) {
    }
}
