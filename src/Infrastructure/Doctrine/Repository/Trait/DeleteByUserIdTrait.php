<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository\Trait;

use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Uid\Uuid;

/**
 * @method QueryBuilder createQueryBuilder(string $alias, string|null $indexBy = null)
 */
trait DeleteByUserIdTrait
{
    public function deleteByUserId(Uuid $userId): mixed
    {
        $qb = $this->createQueryBuilder('q')
            ->delete()
            ->where('q.user = :userId')
            ->setParameter('userId', $userId->toBinary());

        return $qb->getQuery()->execute();
    }
}
