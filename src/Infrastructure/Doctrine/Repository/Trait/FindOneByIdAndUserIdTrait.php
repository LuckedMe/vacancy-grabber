<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository\Trait;

use App\Domain\Shared\EntityInterface;
use Symfony\Component\Uid\Uuid;

/**
 * @method EntityInterface|null findOneBy(array $criteria, array $orderBy = null)
 */
trait FindOneByIdAndUserIdTrait
{
    public function findOneByIdAndUserId(Uuid $id, Uuid $userId): ?EntityInterface
    {
        return $this->findOneBy(['id' => $id, 'user' => $userId]);
    }
}
