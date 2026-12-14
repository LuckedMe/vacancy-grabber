<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig\Navigation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use Twig\TwigFunction;

class HeaderNavigationExtension extends AbstractNavigationExtension
{
    protected const array LOGGED_IN_USER_MENU = [
        [
            'key'   => 'VacancyGrabberLuckedMeBot',
            'route' => null,
            'url'   => 'https://telegram.me/VacancyGrabberLuckedMeBot',
            'title' => 'Vacancy Grabber bot',
        ],
        [
            'key'   => 'company-group',
            'route' => null,
            'title' => 'NAVIGATION.GROUP.COMPANY',
            'items' => [
                ['key' => 'web.company', 'route' => 'web.company', 'title' => 'NAVIGATION.ITEM.COMPANY'],
                ['key' => 'web.note', 'route' => 'web.note', 'title' => 'NAVIGATION.ITEM.NOTE'],
            ],
        ],
    ];

    private const array UNDEFINED_USER_MENU = [
        [
            'key'   => 'VacancyGrabberLuckedMeBot',
            'route' => null,
            'url'   => 'https://telegram.me/VacancyGrabberLuckedMeBot',
            'title' => 'Vacancy Grabber bot',
        ],
    ];

    public function getFunctions(): array
    {
        return [
            new TwigFunction('getHeaderNavigationItems', [$this, 'getHeaderNavigationItems']),
            new TwigFunction('getHeaderNavigationOpened', [$this, 'getHeaderNavigationOpened']),
        ];
    }

    /**
     * @return array<int, NavigationDTO>
     */
    public function getHeaderNavigationItems(): array
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        return $user
            ? $this->resolveNavigationWithSubItems(self::LOGGED_IN_USER_MENU)
            : $this->resolveNavigationWithSubItems(self::UNDEFINED_USER_MENU);
    }

    /**
     * @return array<int, string>
     */
    public function getHeaderNavigationOpened(): array
    {
        $opened = [];
        $user   = $this->tokenStorage->getToken()?->getUser();
        $items  = $user ? self::LOGGED_IN_USER_MENU : self::UNDEFINED_USER_MENU;
        $this->resolveNavigationOpenedParentKeys($opened, null, $items);

        return $opened;
    }
}
