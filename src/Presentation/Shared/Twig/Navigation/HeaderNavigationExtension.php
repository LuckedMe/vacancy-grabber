<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig\Navigation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\TwigFunction;

class HeaderNavigationExtension extends AbstractNavigationExtension
{
    private array $loggedInUserMenu;
    private array $undefinedUserMenu;

    public function __construct(
        #[Autowire('%env(string:TELEGRAM_BOT_USERNAME)%')]
        private readonly string $botUsername,
    ) {
        $this->loggedInUserMenu = [
            [
                'key'         => 'company-group',
                'route'       => null,
                'title'       => 'NAVIGATION.GROUP.COMPANY',
                'prependIcon' => 'mdi-office-building-outline',
                'items'       => [
                    ['key' => 'web.company', 'route' => 'web.company', 'title' => 'NAVIGATION.ITEM.COMPANY', 'prependIcon' => 'mdi-office-building-outline'],
                    ['key' => 'web.note', 'route' => 'web.note', 'title' => 'NAVIGATION.ITEM.NOTE', 'prependIcon' => 'mdi-note-text-outline'],
                ],
            ],
            [
                'key'         => 'VacancyGrabberLuckedMeBot',
                'route'       => null,
                'url'         => 'https://telegram.me/' . $this->botUsername,
                'title'       => 'Vacancy Grabber bot',
                'target'      => '_blank',
                'prependIcon' => 'mdi-send',
            ],
        ];

        $this->undefinedUserMenu = [
            [
                'key'         => 'VacancyGrabberLuckedMeBot',
                'route'       => null,
                'url'         => 'https://telegram.me/' . $this->botUsername,
                'title'       => 'Vacancy Grabber bot',
                'target'      => '_blank',
                'prependIcon' => 'mdi-send',
            ],
        ];
    }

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
            ? $this->resolveNavigationWithSubItems($this->loggedInUserMenu)
            : $this->resolveNavigationWithSubItems($this->undefinedUserMenu);
    }

    /**
     * @return array<int, string>
     */
    public function getHeaderNavigationOpened(): array
    {
        $opened = [];
        $user   = $this->tokenStorage->getToken()?->getUser();
        $items  = $user ? $this->loggedInUserMenu : $this->undefinedUserMenu;
        $this->resolveNavigationOpenedParentKeys($opened, null, $items);

        return $opened;
    }
}
