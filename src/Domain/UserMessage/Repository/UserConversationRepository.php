<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Repository;

use App\Domain\Shared\Repository\FindOneById;
use App\Domain\UserMessage\Entity\UserConversation;
use Symfony\Component\Uid\Uuid;

/**
 * @method UserConversation|null findOneById(Uuid $id)
 */
interface UserConversationRepository extends FindOneById
{
    public function save(UserConversation $conversation): void;

    public function findOneByUserId(Uuid $userId): ?UserConversation;
}
