<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use Codeception\Test\Unit;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

use function dirname;

/**
 * The minutes of a rate-limit message with the real translation files: 1 minute, 2 minutes, 5 minutes, 21 minutes.
 */
final class SlavicPluralsTest extends Unit
{
    /**
     * @return array<string, array{string, int, string}>
     */
    public static function minutes(): array
    {
        return [
            'en 1'  => ['en_GB', 1, 'Too many grabs. Try again in 1 minute.'],
            'en 2'  => ['en_GB', 2, 'Too many grabs. Try again in 2 minutes.'],
            'uk 1'  => ['uk_UA', 1, 'Забагато запусків збору. Спробуйте ще раз через 1 хвилину.'],
            'uk 2'  => ['uk_UA', 2, 'Забагато запусків збору. Спробуйте ще раз через 2 хвилини.'],
            'uk 5'  => ['uk_UA', 5, 'Забагато запусків збору. Спробуйте ще раз через 5 хвилин.'],
            'uk 11' => ['uk_UA', 11, 'Забагато запусків збору. Спробуйте ще раз через 11 хвилин.'],
            'uk 21' => ['uk_UA', 21, 'Забагато запусків збору. Спробуйте ще раз через 21 хвилину.'],
            'uk 22' => ['uk_UA', 22, 'Забагато запусків збору. Спробуйте ще раз через 22 хвилини.'],
            'ru 1'  => ['ru_UA', 1, 'Слишком много запусков сбора. Повторите попытку через 1 минуту.'],
            'ru 2'  => ['ru_UA', 2, 'Слишком много запусков сбора. Повторите попытку через 2 минуты.'],
            'ru 5'  => ['ru_UA', 5, 'Слишком много запусков сбора. Повторите попытку через 5 минут.'],
            'ru 11' => ['ru_UA', 11, 'Слишком много запусков сбора. Повторите попытку через 11 минут.'],
            'ru 21' => ['ru_UA', 21, 'Слишком много запусков сбора. Повторите попытку через 21 минуту.'],
            'ru 25' => ['ru_UA', 25, 'Слишком много запусков сбора. Повторите попытку через 25 минут.'],
        ];
    }

    /**
     * @dataProvider minutes
     */
    public function testTheFormFollowsTheNumber(string $locale, int $minutes, string $expected): void
    {
        $translator = new Translator($locale);
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addResource('yaml', dirname(__DIR__, 4) . "/translations/validators.$locale.yaml", $locale, 'validators');

        $this->assertSame($expected, $translator->trans('RATE_LIMIT.GRABS', ['%count%' => $minutes], 'validators', $locale));
    }
}
