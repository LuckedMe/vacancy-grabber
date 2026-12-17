<?php

declare(strict_types=1);

namespace App\Application\Cms\Message\Query;

use App\Application\Cms\MessageHandler\Query\GetSitemapHandler;

/** @see GetSitemapHandler */
final readonly class GetSitemapQuery
{
    public function __construct(
        public string $locale,
    ) {
    }
}
