<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository\Trait;

use App\Domain\Shared\EntityInterface;
use Symfony\Component\Uid\Uuid;

/**
 * @method EntityInterface[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
trait FindAllByUserIdTrait
{
    public function findAllByUserId(Uuid $userId): array
    {
        return $this->findBy(['user' => $userId]);
    }
}
