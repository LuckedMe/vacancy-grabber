<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\DTO\Navigation\NavigationDTO;
use App\Presentation\Shared\Twig\Navigation\BreadcrumbsExtension;
use Codeception\Test\Unit;

final class NavigationBreadcrumbsTest extends Unit
{
    public function testTrailLeadsToTheActiveItem(): void
    {
        $items = [
            new NavigationDTO(key: 'web.dashboard', route: 'web.dashboard', url: '/dashboard', title: 'Dashboard'),
            new NavigationDTO(key: 'vacancy-group', route: null, url: null, title: 'Vacancies', items: [
                new NavigationDTO(key: 'web.vacancy', route: 'web.vacancy', url: '/vacancy', title: 'Vacancy'),
                new NavigationDTO(key: 'web.source', route: 'web.source', url: '/source', title: 'Source', active: true),
            ]),
        ];

        self::assertSame([
            ['title' => 'Vacancies', 'href' => null, 'disabled' => false],
            ['title' => 'Source', 'href' => null, 'disabled' => true],
        ], $this->breadcrumbs($items));
    }

    public function testNoActiveItemGivesNoTrail(): void
    {
        $items = [new NavigationDTO(key: 'web.dashboard', route: 'web.dashboard', url: '/dashboard', title: 'Dashboard')];

        self::assertSame([], $this->breadcrumbs($items));
    }

    /**
     * @param array<int, NavigationDTO> $items
     */
    private function breadcrumbs(array $items): array
    {
        return new BreadcrumbsExtension()->getBreadcrumbs($items);
    }
}
