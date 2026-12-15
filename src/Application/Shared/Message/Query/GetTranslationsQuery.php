<?php

declare(strict_types=1);

namespace App\Application\Shared\Message\Query;

use App\Application\Shared\MessageHandler\Query\GetTranslationsHandler;

/** @see GetTranslationsHandler */
final readonly class GetTranslationsQuery
{
    public function __construct(
        public string $locale,
    ) {
    }
}
