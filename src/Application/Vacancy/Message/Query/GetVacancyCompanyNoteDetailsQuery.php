<?php

declare(strict_types=1);

namespace App\Application\Vacancy\Message\Query;

use App\Application\Vacancy\MessageHandler\Query\GetVacancyCompanyNoteDetailsHandler;
use Symfony\Component\Uid\Uuid;

/** @see GetVacancyCompanyNoteDetailsHandler */
final readonly class GetVacancyCompanyNoteDetailsQuery
{
    public function __construct(
        public ?Uuid $userId,
        public Uuid $companyId,
        public Uuid $noteId,
    ) {
    }
}
