<?php

declare(strict_types=1);

namespace App\Application\User\Message\Query;

use App\Application\User\MessageHandler\Query\GeMeHandler;
use Symfony\Component\Uid\Uuid;

/** @see GeMeHandler */
final readonly class GeMeQuery
{
    public function __construct(
        public Uuid $userId,
    ) {
    }
}
