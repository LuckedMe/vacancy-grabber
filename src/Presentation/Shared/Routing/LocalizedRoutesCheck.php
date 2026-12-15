<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Routing;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\RouterInterface;

use function sprintf;

/**
 * Whether the compiled routes, which answer the requests, are the ones of the languages the application runs with now:
 * they are built from `LOCALES` when the cache is warmed (the production image warms it at build time, with the
 * committed `.env`), the rest of the application reads `LOCALES` at run time. It asks the matcher about the home page
 * of every language; a language that was added to `LOCALES` after the routes were built has none.
 */
final readonly class LocalizedRoutesCheck
{
    public function __construct(
        private RouterInterface $router,
        private SupportedLocales $locales,
        private LocalePathPrefix $prefixes,
    ) {
    }

    /**
     * @return list<string> what is wrong, empty when the routes answer every language of `LOCALES`
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->locales->all() as $locale) {
            $path = $this->prefixes->forLocale($locale) ?: '/';

            try {
                $answer = $this->router->match($path)['_locale'] ?? null;
            } catch (ExceptionInterface) {
                $answer = null;
            }

            if ($answer !== $locale) {
                $problems[] = sprintf(
                    'LOCALES has %s, but the compiled routes do not answer %s in it: run "php bin/console cache:clear" (production: rebuild the image, LOCALES is read from .env at build time).',
                    $locale,
                    $path,
                );
            }
        }

        return $problems;
    }
}
