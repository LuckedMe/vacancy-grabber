<?php

declare(strict_types=1);

namespace App\Domain\Note\Repository;

use App\Domain\Note\Entity\Note;
use App\Domain\Shared\Repository\FindOneById;
use App\Domain\Shared\Repository\FindOneByIdAndUserId;
use App\Domain\Shared\Repository\PaginatedResult;
use App\Domain\Source\Entity\Source;
use Symfony\Component\Uid\Uuid;

/**
 * @method Note|null findOneById(Uuid $id)
 * @method Note|null findOneByIdAndUserId(Uuid $id, Uuid $userId)
 */
interface NoteRepository extends FindOneById, FindOneByIdAndUserId
{
    public function save(Note $note): void;

    public function remove(Note $note): void;

    public function refresh(Source $source): void;

    public function deleteByUserId(Uuid $userId): mixed;

    /***
     * @return list<Note>
     */
    public function findAllByUserId(Uuid $userId): array;

    /**
     * @return PaginatedResult<Note>
     */
    public function getAllPaginated(NoteCriteria $criteria): PaginatedResult;

    public function findOneByUserIdAndNoteIdAndVacancyId(Uuid $userId, Uuid $noteId, Uuid $vacancyId): ?Note;

    /** A note about the company itself: a vacancy's note does not match, even with the company set. */
    public function findOneByUserIdAndNoteIdAndCompanyId(Uuid $userId, Uuid $noteId, Uuid $companyId): ?Note;

    /**
     * @param Uuid[] $companyIds
     *
     * @return array<string, array{total: int}>
     */
    public function countByCompanyIds(?Uuid $userId, array $companyIds): array;

    /**
     * @param Uuid[] $vacancyIds
     *
     * @return array<string, array{total: int}>
     */
    public function countByVacancyIds(?Uuid $userId, array $vacancyIds): array;

    /**
     * @return Uuid[]
     */
    public function findAllCompanyIdsByUserId(Uuid $userId): array;
}
