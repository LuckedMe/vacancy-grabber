<?php

declare(strict_types=1);

namespace App\Presentation\User\Telegram;

use App\Domain\User\Entity\User;

use function count;
use function implode;
use function mb_strlen;

/**
 * The bot's texts, from translations/telegram.<locale>.yaml, in the language of the user the chat is linked to
 * (the default language for a chat that is not linked).
 *
 * The class using it has `TranslatorInterface $translator` and `SupportedLocales $supportedLocales` properties
 * and calls speak() as soon as it knows the user.
 */
trait TranslatesBotTexts
{
    // Telegram rejects a message over 4096 characters; the rest is left for the lines around a list of sources
    private const int SOURCES_MAX_LENGTH = 3500;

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
     * The lines of a list of sources that fit in one message; the ones left out are counted, with a link to them all.
     *
     * @param list<string> $lines
     */
    private function sourceLines(array $lines, string $link): string
    {
        $fitting = [];
        $length  = 0;

        foreach ($lines as $line) {
            $length += mb_strlen($line) + 1;

            if ($length > self::SOURCES_MAX_LENGTH) {
                $fitting[] = $this->text('STATUS.SOURCES_MORE', ['%count%' => count($lines) - count($fitting), '%link%' => $link]);

                break;
            }

            $fitting[] = $line;
        }

        return implode("\n", $fitting);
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
