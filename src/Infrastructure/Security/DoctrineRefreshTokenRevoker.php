<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\User\RefreshTokenRevoker;
use App\Infrastructure\Security\Entity\RefreshToken;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineRefreshTokenRevoker implements RefreshTokenRevoker
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function revokeAll(string $userIdentifier): void
    {
        $this->entityManager
            ->createQueryBuilder()
            ->delete(RefreshToken::class, 't')
            ->where('t.username = :username')
            ->setParameter('username', $userIdentifier)
            ->getQuery()
            ->execute();
    }
}
