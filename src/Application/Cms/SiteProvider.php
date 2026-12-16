<?php

declare(strict_types=1);

namespace App\Application\Cms;

use App\Application\Cms\DTO\MenuItemDTO;

/**
 * Port for what the site's editors set up for the whole site, implemented in Infrastructure.
 */
interface SiteProvider
{
    /**
     * In the language of the request. Empty when there is no menu or the source can not be asked: the menu is on
     * every page, so its failure must not take the page down.
     *
     * @return list<MenuItemDTO>
     */
    public function mainNavigation(): array;
}
