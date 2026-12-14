<?php

declare(strict_types=1);

namespace App\Application\Vacancy\Message\Command;

use App\Application\Vacancy\MessageHandler\Command\DeleteVacancyCompanyNoteHandler;
use Symfony\Component\Uid\Uuid;

/** @see DeleteVacancyCompanyNoteHandler */
final readonly class DeleteVacancyCompanyNoteCommand
{
    public function __construct(
        public ?Uuid $userId,
        public Uuid $companyId,
        public Uuid $noteId,
    ) {
    }
}
