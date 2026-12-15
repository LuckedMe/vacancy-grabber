<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation\Routing;

use App\Presentation\Shared\Routing\LocalizedRoutePrefixes;
use Codeception\Test\Unit;
use RuntimeException;

final class LocalizedRoutePrefixesTest extends Unit
{
    public function testTheDefaultLanguageHasNoPrefixTheOthersHaveTheirOwn(): void
    {
        $this->assertSame(
            ['en_GB' => '', 'uk_UA' => '/uk-ua', 'ru_UA' => '/ru-ua'],
            LocalizedRoutePrefixes::fromValues('["en_GB","uk_UA","ru_UA"]', 'en_GB'),
        );
    }

    public function testAnotherDefaultLanguageIsTheOneWithoutAPrefix(): void
    {
        $this->assertSame(
            ['en_GB' => '/en-gb', 'uk_UA' => ''],
            LocalizedRoutePrefixes::fromValues('["en_GB","uk_UA"]', 'uk_UA'),
        );
    }

    public function testANewLanguageNeedsNothingButTheEnvironment(): void
    {
        $this->assertSame('/pl-pl', LocalizedRoutePrefixes::fromValues('["en_GB","pl_PL"]', 'en_GB')['pl_PL']);
    }

    /**
     * @dataProvider brokenValues
     */
    public function testAValueThatIsNoListOfLanguagesStopsTheRoutesFromBeingBuilt(string $locales, string $default): void
    {
        $this->expectException(RuntimeException::class);

        LocalizedRoutePrefixes::fromValues($locales, $default);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function brokenValues(): array
    {
        return [
            'not JSON'            => ['en_GB,uk_UA', 'en_GB'],
            'not a list'          => ['"en_GB"', 'en_GB'],
            'empty list'          => ['[]', 'en_GB'],
            'default not in list' => ['["en_GB"]', 'uk_UA'],
            'not a locale'        => ['["en_GB","ukrainian"]', 'en_GB'],
        ];
    }
}
