<?php

declare(strict_types=1);

namespace App\Application\Cms;

use App\Application\Cms\DTO\FaqDTO;
use App\Application\Exception\CommunicationException;

/**
 * Port for reading the FAQs the site's editors keep, implemented in Infrastructure.
 */
interface FaqProvider
{
    /**
     * In the language of the request; null when there is no such FAQ.
     *
     * @throws CommunicationException when the source can not be asked
     */
    public function find(string $faqId): ?FaqDTO;
}
