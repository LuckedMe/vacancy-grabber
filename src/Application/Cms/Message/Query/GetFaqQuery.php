<?php

declare(strict_types=1);

namespace App\Application\Cms\Message\Query;

use App\Application\Cms\MessageHandler\Query\GetFaqHandler;

/** @see GetFaqHandler */
final readonly class GetFaqQuery
{
    public function __construct(
        public string $faqSlug,
    ) {
    }
}
