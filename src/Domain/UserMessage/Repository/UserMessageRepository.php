<?php

declare(strict_types=1);

namespace App\Domain\UserMessage\Repository;

use App\Domain\Shared\Repository\FindOneById;
use App\Domain\UserMessage\Entity\UserMessage;
use Symfony\Component\Uid\Uuid;

/**
 * @method UserMessage|null findOneById(Uuid $id)
 */
interface UserMessageRepository extends FindOneById
{
    public function save(UserMessage $message): void;
}
