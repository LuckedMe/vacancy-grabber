<?php

declare(strict_types=1);

namespace App\Tests\Support\Traits;

use App\Application\Shared\Locale\SupportedLocales;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

use function dirname;

/**
 * A translator with the project's Telegram and validator texts, for tests that run without the kernel.
 *
 * Ukrainian has a few marker texts of its own, so that a test can tell which language a recipient was written to.
 */
trait TranslatorTrait
{
    /** @var array<string, string> */
    private const array UKRAINIAN = [
        'COMMON.MENU'              => 'UK menu',
        'BUTTON.START'             => 'UK start',
        'BUTTON.GET_UPDATES'       => 'UK get updates',
        'GRAB.STARTED'             => 'UK grab started',
        'PASSWORD_RESET'           => 'UK reset %link%',
        'SIGN_UP'                  => 'UK sign-up %email% %link%',
        'CONTACT_US.MESSAGE'       => "UK contact %name% <%email%>\n%telegram%UK conversation %link%\n\n%message%",
        'CONTACT_US.TELEGRAM_LINE' => "UK telegram @%username%\n",
        'GRAB_REPORT.DONE'         => 'UK grab %source% %created% %updated% %link%',
        'GRAB_REPORT.NO_UPDATES'   => 'UK none %source%',
    ];

    private function translator(): Translator
    {
        $translator = new Translator('en_GB');
        $translator->setFallbackLocales(['en_GB']);
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addLoader('array', new \Symfony\Component\Translation\Loader\ArrayLoader());

        foreach (['telegram', 'validators'] as $domain) {
            $translator->addResource('yaml', dirname(__DIR__, 3) . "/translations/{$domain}.en_GB.yaml", 'en_GB', $domain);
        }

        $translator->addResource('array', self::UKRAINIAN, 'uk_UA', 'telegram');

        return $translator;
    }

    private function supportedLocales(): SupportedLocales
    {
        return new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB');
    }
}
