<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Shared;

use App\Application\Shared\Locale\SupportedLocales;
use App\Domain\User\Entity\User;
use Codeception\Test\Unit;

final class SupportedLocalesTest extends Unit
{
    public function testTheFirstSupportedCandidateWins(): void
    {
        $locales = $this->locales();

        $this->assertSame('uk_UA', $locales->resolve('uk_UA', 'ru_UA'));
        $this->assertSame('ru_UA', $locales->resolve(null, '', 'de_DE', 'ru_UA'));
    }

    public function testALanguageWithoutItsRegionMatches(): void
    {
        $this->assertSame('uk_UA', $this->locales()->resolve('uk'));
        $this->assertSame('ru_UA', $this->locales()->resolve('ru-RU'));
        $this->assertSame('en_GB', $this->locales()->resolve('EN_us', 'uk'));
    }

    public function testUnusableInputGivesTheDefault(): void
    {
        foreach (['*', 'de_DE', '!', 'en/US', ''] as $candidate) {
            $this->assertSame('en_GB', $this->locales()->resolve($candidate), $candidate);
        }

        $this->assertSame('en_GB', $this->locales()->resolve());
    }

    public function testSupportsTellsALanguageFromANonLanguage(): void
    {
        $locales = new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB');

        foreach (['uk_UA', 'uk-UA', 'uk-ua', 'ru', 'en_GB'] as $yes) {
            $this->assertTrue($locales->supports($yes), $yes);
        }

        foreach ([null, '', '*', 'de_DE', '!', 'x'] as $no) {
            $this->assertFalse($locales->supports($no), (string) $no);
        }
    }

    public function testANewUserHasTheDefaultLocale(): void
    {
        $this->assertSame('en_GB', User::register('me@example.com')->getLocale());
    }

    private function locales(): SupportedLocales
    {
        return new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB');
    }
}
