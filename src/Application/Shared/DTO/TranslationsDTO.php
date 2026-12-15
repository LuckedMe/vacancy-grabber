<?php

declare(strict_types=1);

namespace App\Application\Shared\DTO;

/**
 * The texts of the web app in one language, nested by the parts of their keys:
 * "PROFILE.TITLE" is ['PROFILE' => ['TITLE' => ...]].
 */
final readonly class TranslationsDTO
{
    /**
     * @param array<string, mixed> $messages
     */
    public function __construct(
        public string $locale,
        public array $messages,
    ) {
    }
}
