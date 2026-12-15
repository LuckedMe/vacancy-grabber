<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Domain\User\Entity\User;

/**
 * The bot's texts, from translations/telegram.<locale>.yaml, in the language of the user the chat is linked to
 * (the default language for a chat that is not linked).
 *
 * The class using it has `TranslatorInterface $translator` and `SupportedLocales $supportedLocales` properties
 * and calls speak() as soon as it knows the user.
 */
trait TranslatesBotTexts
{
    private ?string $locale = null;

    private function speak(?User $user): void
    {
        $this->locale = $user?->getLocale() ?? $this->supportedLocales->default();
    }

    /**
     * @param array<string, string|int> $parameters
     */
    private function text(string $key, array $parameters = []): string
    {
        return $this->translator->trans(id: $key, parameters: $parameters, domain: 'telegram', locale: $this->locale ?? $this->supportedLocales->default());
    }

    /**
     * Whether the text of a pressed button is the label of this button in any language: the keyboard on the screen
     * of the user may have been sent before the language was changed.
     */
    private function isButton(string $key, ?string $text): bool
    {
        if ($text === null) {
            return false;
        }

        foreach ($this->supportedLocales->all() as $locale) {
            if ($this->translator->trans(id: $key, domain: 'telegram', locale: $locale) === $text) {
                return true;
            }
        }

        return false;
    }
}
