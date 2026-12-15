<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The `description` of an #[OnCommand] attribute is a translation key: `telegram:button:update` passes every one
 * through this service (the bundle's "description processor") before it sends the menu to Telegram.
 * The menu has no language of its own: it is in the default language.
 */
#[AsAlias('telegram_bot.description_processor')]
final readonly class CommandDescriptionTranslator
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function __invoke(string $key): string
    {
        return $this->translator->trans(id: $key, domain: 'telegram');
    }
}
