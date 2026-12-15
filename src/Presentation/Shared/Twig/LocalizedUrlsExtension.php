<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig;

use App\Application\Shared\Locale\LocalePathPrefix;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * The language prefixes of the web addresses, for the pages: the language menu swaps one for another.
 */
final class LocalizedUrlsExtension extends AbstractExtension
{
    public function __construct(
        private readonly LocalePathPrefix $prefixes,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('locale_prefixes', $this->prefixes->all(...)),
        ];
    }
}
