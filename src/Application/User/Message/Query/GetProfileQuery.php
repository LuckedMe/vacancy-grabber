<?php

declare(strict_types=1);

namespace App\Application\User\Message\Query;

use App\Application\User\MessageHandler\Query\GetProfileHandler;
use Symfony\Component\Uid\Uuid;

/** @see GetProfileHandler */
final readonly class GetProfileQuery
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
