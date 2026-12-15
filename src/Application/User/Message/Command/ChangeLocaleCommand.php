<?php

declare(strict_types=1);

namespace App\Application\User\Message\Command;

use App\Application\User\MessageHandler\Command\ChangeLocaleHandler;
use Symfony\Component\Uid\Uuid;

/** @see ChangeLocaleHandler */
final readonly class ChangeLocaleCommand
{
    public function __construct(
        public Uuid $userId,
        public string $locale,
    ) {
    }
}
