<?php

declare(strict_types=1);

namespace App\Presentation\Vacancy\Factory;

use App\Application\Vacancy\Message\Query\GetVacancyCompanyNoteCollectionQuery;
use App\Domain\Note\Repository\NoteCriteria;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Shared\Util;
use App\Presentation\Vacancy\ControllerRequest\Api\GetNoteCollectionRequest;
use Symfony\Component\Uid\Uuid;

use function array_values;
use function trim;

class VacancyCompanyNoteCriteriaFactory
{
    public function fromCollectionRequest(
        ?SecurityUser $user,
        Uuid $companyId,
        GetNoteCollectionRequest $request,
    ): NoteCriteria {
        return new NoteCriteria(
            userId: $user?->getId(),
            page: $request->page,
            perPage: $request->perPage,
            query: trim($request->query ?: '') ?: null,
            orderBy: GetVacancyCompanyNoteCollectionQuery::SORT_BY[$request->orderBy ?? '']
                ?? array_values(GetVacancyCompanyNoteCollectionQuery::SORT_BY)[0],
            orderDirection: $request->orderDirection,
            startDay: Util::normalizeDate($request->startDay)?->startOfDay(),
            endDay: Util::normalizeDate($request->endDay)?->endOfDay(),
            notedAtStartDay: Util::normalizeDate($request->notedAtStartDay)?->startOfDay(),
            notedAtEndDay: Util::normalizeDate($request->notedAtEndDay)?->endOfDay(),
            // the company comes from the path, a "company" query parameter is ignored
            companyId: $companyId,
            withoutVacancy: true,
        );
    }
}
