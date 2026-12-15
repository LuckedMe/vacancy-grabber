<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\DTO\TranslationsDTO;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Shared\Message\Query\GetTranslationsQuery;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

use function json_encode;

use const JSON_HEX_AMP;
use const JSON_HEX_APOS;
use const JSON_HEX_QUOT;
use const JSON_HEX_TAG;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_UNICODE;

/**
 * The texts of the web app in the language of the request, as JSON for a script tag of the page: they are
 * there before any request is made, so a slow or failed API call or an old cached copy never leaves keys on the screen.
 */
final class WebTranslationsExtension extends AbstractExtension
{
    public function __construct(
        private readonly MessageBus $messageBus,
        private readonly RequestStack $requestStack,
        private readonly SupportedLocales $supportedLocales,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('web_translations', $this->webTranslations(...), ['is_safe' => ['html']]),
        ];
    }

    public function webTranslations(): string
    {
        $locale = $this->supportedLocales->resolve($this->requestStack->getCurrentRequest()?->getLocale());

        /** @var TranslationsDTO $translations */
        $translations = $this->messageBus->handleQuery(new GetTranslationsQuery($locale));

        // the tag characters are escaped: a text can never close the script element
        return json_encode(
            $translations,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }
}
