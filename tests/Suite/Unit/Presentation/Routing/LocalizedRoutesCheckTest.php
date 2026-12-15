<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation\Routing;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use App\Presentation\Shared\Routing\LocalizedRoutesCheck;
use Codeception\Stub;
use Codeception\Test\Unit;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RouterInterface;

final class LocalizedRoutesCheckTest extends Unit
{
    public function testAHomePageOfEveryLanguageIsNoProblem(): void
    {
        $this->assertSame([], $this->check(['en_GB', 'uk_UA'], ['/' => 'en_GB', '/uk-ua' => 'uk_UA']));
    }

    public function testALanguageWhoseHomePageIsNotFoundIsReported(): void
    {
        $problems = $this->check(['en_GB', 'uk_UA', 'ru_UA'], ['/' => 'en_GB', '/uk-ua' => 'uk_UA']);

        $this->assertCount(1, $problems);
        $this->assertStringContainsString('ru_UA', $problems[0]);
        $this->assertStringContainsString('/ru-ua', $problems[0]);
        $this->assertStringContainsString('cache:clear', $problems[0]);
    }

    public function testAnAddressThatIsAnswerInAnotherLanguageIsReported(): void
    {
        $problems = $this->check(['en_GB', 'uk_UA'], ['/' => 'en_GB', '/uk-ua' => 'ru_UA']);

        $this->assertCount(1, $problems);
        $this->assertStringContainsString('uk_UA', $problems[0]);
    }

    /**
     * @param list<string>          $locales
     * @param array<string, string> $homes   the address of a home page => the language its route answers with
     *
     * @return list<string>
     */
    private function check(array $locales, array $homes): array
    {
        $router = Stub::makeEmpty(RouterInterface::class, [
            'match' => static fn (string $path): array => isset($homes[$path])
                ? ['_route' => 'web.homepage', '_locale' => $homes[$path]]
                : throw new ResourceNotFoundException($path),
        ]);
        $supported = new SupportedLocales($locales, $locales[0]);

        return (new LocalizedRoutesCheck($router, $supported, new LocalePathPrefix($supported)))->problems();
    }
}
