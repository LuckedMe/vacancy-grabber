<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository;

use App\Domain\Note\Entity\Note;
use App\Domain\Note\Repository\NoteCriteria;
use App\Domain\Note\Repository\NoteRepository;
use App\Domain\Shared\Repository\PaginatedResult;
use App\Infrastructure\Doctrine\Repository\Trait\DeleteByUserIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\FindAllByUserIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\FindOneByIdAndUserIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\FindOneByIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\OrderByRepositoryTrait;
use App\Infrastructure\Doctrine\Repository\Trait\PaginatorRepositoryTrait;
use App\Infrastructure\Doctrine\Repository\Trait\QueryConditionBuilderRepositoryTrait;
use App\Infrastructure\Doctrine\Repository\Trait\SaveRepositoryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

use function array_map;
use function array_values;

/**
 * @method Note[]    findAllByUserId(Uuid $userId)
 * @method Note|null findOneByIdAndUserId(Uuid $id, Uuid $userId)
 * @method Note|null findOneById(Uuid $id)
 */
class NoteDoctrineRepository extends ServiceEntityRepository implements NoteRepository
{
    use DeleteByUserIdTrait;
    use FindAllByUserIdTrait;
    use FindOneByIdAndUserIdTrait;
    use FindOneByIdTrait;
    use OrderByRepositoryTrait;
    use PaginatorRepositoryTrait;
    use QueryConditionBuilderRepositoryTrait;
    use SaveRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Note::class);
    }

    public function findOneByUserIdAndNoteIdAndVacancyId(Uuid $userId, Uuid $noteId, Uuid $vacancyId): ?Note
    {
        return $this->createBaseQuery(new NoteCriteria(userId: $userId, vacancyId: $vacancyId))
            ->andWhere('q.id = :noteId')
            ->setParameter('noteId', $noteId->toBinary())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneByUserIdAndNoteIdAndCompanyId(Uuid $userId, Uuid $noteId, Uuid $companyId): ?Note
    {
        return $this->createBaseQuery(new NoteCriteria(userId: $userId, companyId: $companyId, withoutVacancy: true))
            ->andWhere('q.id = :noteId')
            ->setParameter('noteId', $noteId->toBinary())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countByCompanyIds(?Uuid $userId, array $companyIds): array
    {
        // a note that also has a vacancy is counted as that vacancy's note
        $qb = $this->createBaseQuery(new NoteCriteria(userId: $userId, withoutVacancy: true));
        $qb
            ->select('IDENTITY(q.company) as id', 'COUNT(q.id) as total')
            ->join('q.company', 'c')
            ->andWhere($qb->expr()->in('c.id', ':companyIds'))
            ->setParameter('companyIds', array_map(static fn (Uuid $uuid) => $uuid->toBinary(), $companyIds))
            ->groupBy('c.id');

        $result = [];

        foreach ($qb->getQuery()->getScalarResult() as $item) {
            $result[Uuid::fromBinary($item['id'])->toString()] = [
                'total' => $item['total'],
            ];
        }

        return $result;
    }

    public function countByVacancyIds(?Uuid $userId, array $vacancyIds): array
    {
        $qb = $this->createBaseQuery(new NoteCriteria(userId: $userId));
        $qb
            ->select('IDENTITY(q.vacancy) as id', 'COUNT(q.id) as total')
            ->join('q.vacancy', 'v')
            ->andWhere($qb->expr()->in('v.id', ':vacancyIds'))
            ->setParameter('vacancyIds', array_map(static fn (Uuid $uuid) => $uuid->toBinary(), $vacancyIds))
            ->groupBy('v.id');

        $result = [];

        foreach ($qb->getQuery()->getScalarResult() as $item) {
            $result[Uuid::fromBinary($item['id'])->toString()] = [
                'total' => $item['total'],
            ];
        }

        return $result;
    }

    public function findAllCompanyIdsByUserId(Uuid $userId): array
    {
        $qb = $this->createBaseQuery(new NoteCriteria(userId: $userId))
            ->select('IDENTITY(q.company) AS companyId', 'IDENTITY(v.company) AS vacancyCompanyId')
            ->leftJoin('q.vacancy', 'v');

        $result = [];

        foreach ($qb->getQuery()->getScalarResult() as $item) {
            if ($companyId = $item['companyId'] ?? $item['vacancyCompanyId']) {
                $result[$companyId] = Uuid::fromBinary($companyId);
            }
        }

        return array_values($result);
    }

    private function createBaseQuery(NoteCriteria $criteria): QueryBuilder
    {
        [$orderBy, $orderDirection, $orderTable] = $criteria->orderBy
            ? $this->normalizeOrderBy('q', $criteria->orderBy, $criteria->orderDirection)
            : [null, null, null];

        $qb = $this
            ->createQueryBuilder('q')
            ->select('q')
            ->groupBy('q.id');

        // when the order by is not q (not main table)
        // join the table
        if ($orderBy && $orderTable && $orderTable !== 'q') {
            $qb
                ->leftJoin("q.{$orderTable}", $orderTable);
        }

        if ($orderBy) {
            $qb->orderBy($orderBy, $orderDirection);
        }

        if ($criteria->userId) {
            $qb
                ->andWhere('q.user = :userId')
                ->setParameter('userId', $criteria->userId->toBinary());
        }

        if ($criteria->query !== null) {
            $qb
                ->leftJoin('q.company', 'companyQuery')
                ->leftJoin('q.vacancy', 'vacancyQuery')
                ->leftJoin('vacancyQuery.company', 'vacancyCompanyQuery');

            $this->buildQueryCondition($criteria->query, $qb, [
                'q.id',
                'q.description',
                'vacancyCompanyQuery.name',
                'companyQuery.name',
            ]);
        }

        if ($criteria->startDay !== null) {
            $qb
                ->andWhere('q.createdAt >= :startDay')
                ->setParameter('startDay', $criteria->startDay);
        }

        if ($criteria->endDay !== null) {
            $qb
                ->andWhere('q.createdAt <= :endDay')
                ->setParameter('endDay', $criteria->endDay);
        }

        if ($criteria->notedAtStartDay !== null) {
            $qb
                ->andWhere('q.notedAt >= :notedAtStartDay')
                ->setParameter('notedAtStartDay', $criteria->notedAtStartDay);
        }

        if ($criteria->notedAtEndDay !== null) {
            $qb
                ->andWhere('q.notedAt <= :notedAtEndDay')
                ->setParameter('notedAtEndDay', $criteria->notedAtEndDay);
        }

        if ($criteria->vacancyId !== null) {
            $qb
                ->andWhere('q.vacancy = :vacancyId')
                ->setParameter('vacancyId', $criteria->vacancyId->toBinary());
        }

        if ($criteria->companyId !== null) {
            // a company's notes are the notes about it and the notes on its vacancies
            $qb
                ->leftJoin('q.vacancy', 'companyFilterVacancy')
                ->andWhere('q.company = :companyId OR (q.company IS NULL AND companyFilterVacancy.company = :companyId)')
                ->setParameter('companyId', $criteria->companyId->toBinary());
        }

        if ($criteria->withoutVacancy) {
            $qb->andWhere('q.vacancy IS NULL');
        }

        return $qb;
    }

    public function getAllPaginated(NoteCriteria $criteria): PaginatedResult
    {
        return $this->paginate(
            $this->createBaseQuery($criteria),
            $criteria->page,
            $criteria->perPage,
            false,
        );
    }
}
