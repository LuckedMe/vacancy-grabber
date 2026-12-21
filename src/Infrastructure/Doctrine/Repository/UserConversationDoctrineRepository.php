<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Repository;

use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Infrastructure\Doctrine\Repository\Trait\FindOneByIdTrait;
use App\Infrastructure\Doctrine\Repository\Trait\SaveRepositoryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @method UserConversation|null findOneById(Uuid $id)
 */
class UserConversationDoctrineRepository extends ServiceEntityRepository implements UserConversationRepository
{
    use FindOneByIdTrait;
    use SaveRepositoryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserConversation::class);
    }

    public function findOneByUserId(Uuid $userId): ?UserConversation
    {
        return $this->findOneBy(['user' => $userId]);
    }
}
