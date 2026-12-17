<?php

declare(strict_types=1);

namespace App\Application\Cms;

use App\Application\Cms\DTO\SitemapEntryDTO;
use App\Application\Exception\CommunicationException;

/**
 * Port for reading the sitemap of the site the editors keep, implemented in Infrastructure.
 */
interface SitemapProvider
{
    /**
     * The tree of the sitemap, in the order of the source.
     *
     * @return list<SitemapEntryDTO>
     *
     * @throws CommunicationException when the source can not be asked
     */
    public function entries(): array;

    /**
     * The titles of the pages in the language of the request: an entry of the sitemap has none.
     *
     * @return array<string, string> slug => title
     *
     * @throws CommunicationException when the source can not be asked
     */
    public function titles(): array;
}
