<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository;

use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Repository\UserMessageRepository;
use App\Infrastructure\Doctrine\Repository\Trait\FindOneByIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\SaveRepositoryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @method UserMessage|null findOneById(Uuid $id)
 */
class UserMessageDoctrineRepository extends ServiceEntityRepository implements UserMessageRepository
{
    use FindOneByIdTrait;
    use SaveRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserMessage::class);
    }
}
