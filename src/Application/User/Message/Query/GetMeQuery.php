<?php

declare(strict_types=1);

namespace App\Application\User\Message\Query;

use App\Application\User\MessageHandler\Query\GetMeHandler;
use Symfony\Component\Uid\Uuid;

/** @see GetMeHandler */
final readonly class GetMeQuery
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
