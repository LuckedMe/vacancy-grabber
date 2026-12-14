<?php

declare(strict_types=1);

namespace App\Presentation\Company\Factory;

use App\Application\Company\Message\Query\GetCompanyCollectionQuery;
use App\Domain\Company\Repository\CompanyCriteria;
use App\Infrastructure\Security\SecurityUser;
use App\Presentation\Company\ControllerRequest\Api\GetCollectionRequest;
use App\Presentation\Company\ControllerRequest\Api\GetSummaryRequest;
use App\Presentation\Shared\Util;

use function array_key_exists;
use function array_key_first;
use function trim;

class CompanyCriteriaFactory
{
    public function fromCollectionRequest(
        ?SecurityUser $user,
        GetCollectionRequest $request,
    ): CompanyCriteria {
        return new CompanyCriteria(
            userId: $user?->getId(),
            page: $request->page,
            perPage: $request->perPage,
            query: trim($request->query ?: '') ?: null,
            // the field goes into the query as it is: only the listed ones are allowed
            orderBy: array_key_exists($request->orderBy ?? '', GetCompanyCollectionQuery::SORT_BY)
                ? $request->orderBy
                : array_key_first(GetCompanyCollectionQuery::SORT_BY),
            orderDirection: $request->orderDirection,
        );
    }

    public function fromSummaryRequest(
        ?SecurityUser $user,
        GetSummaryRequest $request,
    ): CompanyCriteria {
        return new CompanyCriteria(
            userId: $user?->getId(),
            withNoteOnly: Util::normalizeBool($request->withNoteOnly),
            withVacancyOnly: Util::normalizeBool($request->withVacancyOnly),
        );
    }
}
