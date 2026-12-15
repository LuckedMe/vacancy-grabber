<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

/**
 * The bot's texts, from translations/telegram.<locale>.yaml.
 * The class using it has a `TranslatorInterface $translator` property.
 */
trait TranslatesBotTexts
{
    /**
     * @param array<string, string|int> $parameters
     */
    private function text(string $key, array $parameters = []): string
    {
        return $this->translator->trans(id: $key, parameters: $parameters, domain: 'telegram');
    }
}
