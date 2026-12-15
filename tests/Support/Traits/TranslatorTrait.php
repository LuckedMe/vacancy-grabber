<?php

declare(strict_types=1);

namespace App\Tests\Support\Traits;

use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

use function dirname;

/**
 * A translator with the project's Telegram texts, for tests that run without the kernel.
 */
trait TranslatorTrait
{
    private function translator(): Translator
    {
        $translator = new Translator('en_GB');
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addResource('yaml', dirname(__DIR__, 3) . '/translations/telegram.en_GB.yaml', 'en_GB', 'telegram');

        return $translator;
    }
}
