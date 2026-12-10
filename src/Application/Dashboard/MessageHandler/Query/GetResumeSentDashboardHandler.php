<?php

declare(strict_types=1);

namespace App\Application\Dashboard\MessageHandler\Query;

use App\Application\Dashboard\DTO\ResumeSentDashboardInfoCollectionDTO;
use App\Application\Dashboard\DTO\ResumeSentDashboardInfoDTO;
use App\Application\Dashboard\Message\Query\GetResumeSentDashboardQuery;
use App\Application\Exception\Security\AccessDeniedException;
use App\Application\Security\Voter\VacancyVoter;
use App\Application\Shared\Bus\QueryHandlerInterface;
use App\Domain\Vacancy\Entity\Vacancy;
use App\Domain\Vacancy\Repository\VacancyRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriodImmutable;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class GetResumeSentDashboardHandler implements QueryHandlerInterface
{
    public function __construct(
        private Security $security,
        private TranslatorInterface $translator,
        private VacancyRepository $vacancyRepository,
    ) {
    }

    public function __invoke(GetResumeSentDashboardQuery $query): ResumeSentDashboardInfoCollectionDTO
    {
        if (!$this->security->isGranted(VacancyVoter::LIST, [$query->userId, Vacancy::class])) {
            throw new AccessDeniedException($this->translator->trans(id: 'SECURITY.ACCESS_DENIED', domain: 'security'));
        }

        if (!$vacancy1st = $this->vacancyRepository->findFirstCreatedByUserId($query->userId)) {
            return new ResumeSentDashboardInfoCollectionDTO(items: []);
        }

        $items               = [];
        $today               = CarbonImmutable::today()->endOfDay();
        $period              = CarbonPeriodImmutable::create($vacancy1st->getCreatedAt()->startOfDay(), $today);
        $countByCreatedAt    = $this->vacancyRepository->countByCreatedAt($query->userId);
        $countByResumeSentAt = $this->vacancyRepository->countByResumeSentAt($query->userId);
        $countByDeadLineAt   = $this->vacancyRepository->countByDeadLineAt($query->userId);

        foreach ($period as $date) {
            $totalVacancyCreatedAt = $countByCreatedAt[$date->format('Y-m-d')]['total'] ?? 0;
            $totalResumeSentAt     = $countByResumeSentAt[$date->format('Y-m-d')]['total'] ?? 0;
            $totalDeadLineAt       = $countByDeadLineAt[$date->format('Y-m-d')]['total'] ?? 0;

            if ($totalVacancyCreatedAt === 0 && $totalResumeSentAt === 0) {
                continue;
            }

            $items[] = new ResumeSentDashboardInfoDTO(
                date: $date,
                vacancies: $totalVacancyCreatedAt,
                resumeSent: $totalResumeSentAt,
                deadLine: $totalDeadLineAt,
            );
        }

        return new ResumeSentDashboardInfoCollectionDTO(items: $items);
    }
}
