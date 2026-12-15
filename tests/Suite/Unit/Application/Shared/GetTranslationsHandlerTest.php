<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Shared;

use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Shared\Message\Query\GetTranslationsQuery;
use App\Application\Shared\MessageHandler\Query\GetTranslationsHandler;
use App\Domain\Shared\Exception\EntityNotFoundException;
use Codeception\Test\Unit;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;

final class GetTranslationsHandlerTest extends Unit
{
    public function testTheTextsAreNestedAndTheMissingOnesComeFromTheDefaultLanguage(): void
    {
        $result = $this->handler()(new GetTranslationsQuery('uk_UA'));

        $this->assertSame('uk_UA', $result->locale);
        $this->assertSame([
            'PROFILE'   => ['TITLE' => 'Профіль', 'HELLO' => 'Hello, {name}', 'DAYS' => 'one | few | many'],
            'ONLY_HERE' => 'only in english',
        ], $result->messages);
    }

    public function testTheDefaultLanguageIsServedAsItIs(): void
    {
        $this->assertSame('Profile', $this->handler()(new GetTranslationsQuery('en_GB'))->messages['PROFILE']['TITLE']);
    }

    public function testALanguageThatIsNotSupportedIsNotFound(): void
    {
        foreach (['de_DE', 'uk', 'uk_ua', '../x', ''] as $locale) {
            try {
                $this->handler()(new GetTranslationsQuery($locale));
                $this->fail("{$locale} was served");
            } catch (EntityNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function handler(): GetTranslationsHandler
    {
        $translator = new Translator('en_GB');
        $translator->setFallbackLocales(['en_GB']);
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['PROFILE.TITLE' => 'Profile', 'PROFILE.HELLO' => 'Hello, {name}', 'PROFILE.DAYS' => 'one | few | many', 'ONLY_HERE' => 'only in english'], 'en_GB', 'web');
        $translator->addResource('array', ['PROFILE.TITLE' => 'Профіль'], 'uk_UA', 'web');
        $translator->addResource('array', ['PROFILE.TITLE' => 'not a web text'], 'uk_UA', 'validators');

        return new GetTranslationsHandler($translator, new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB'), $translator);
    }
}
