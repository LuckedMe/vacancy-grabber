<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Twig;

use App\Application\Shared\Locale\SupportedLocales;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

use function is_array;
use function is_string;
use function str_starts_with;

/**
 * The same page in every language, for the `hreflang` and `canonical` links of the head.
 */
final class LocalizedAlternatesExtension extends AbstractExtension
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $router,
        private readonly SupportedLocales $supportedLocales,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('localized_alternates', $this->alternates(...)),
        ];
    }

    /**
     * The absolute address of the current page in each language, by locale: empty for an address that has no
     * language (the logout, the admin, the API) and for an error that has no route.
     *
     * @return array<string, string>
     */
    public function alternates(): array
    {
        $attributes = $this->requestStack->getMainRequest()?->attributes;
        // the matcher puts the plain name of a localized route, `web.vacancy`, into `_route`, and the language into `_route_params`
        $route      = $attributes?->get('_route');
        $parameters = $attributes?->get('_route_params');

        if (!is_string($route) || !str_starts_with($route, 'web.') || !is_array($parameters) || !isset($parameters['_locale'])) {
            return [];
        }

        $alternates = [];

        foreach ($this->supportedLocales->all() as $locale) {
            $alternates[$locale] = $this->router->generate($route, [...$parameters, '_locale' => $locale], UrlGeneratorInterface::ABSOLUTE_URL);
        }

        return $alternates;
    }
}
