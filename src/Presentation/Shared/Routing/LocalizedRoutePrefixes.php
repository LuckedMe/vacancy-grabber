<?php

declare(strict_types=1);

namespace App\Presentation\Shared\Routing;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\SupportedLocales;
use JsonException;
use RuntimeException;

use function array_is_list;
use function getenv;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function preg_match;

use const JSON_THROW_ON_ERROR;

/**
 * The address prefix of every language for `config/routes_web.php`: none for `DEFAULT_LOCALE`, `/uk-ua` for `uk_UA`.
 *
 * The router reads its configuration before any service exists, so the languages come straight from the environment
 * (env `LOCALES`, `DEFAULT_LOCALE`, the same source as the parameters `locales` and `default_locale`) and the rule is
 * the one of LocalePathPrefix. The routes are compiled into the cache: a change of `LOCALES` needs a cache rebuild
 * (`LocalizedRoutesCheck` finds out when it did not happen).
 */
final class LocalizedRoutePrefixes
{
    /**
     * @return array<string, string> language => prefix
     */
    public static function fromEnvironment(): array
    {
        return self::fromValues(self::env('LOCALES'), self::env('DEFAULT_LOCALE'));
    }

    /**
     * @return array<string, string> language => prefix
     */
    public static function fromValues(string $locales, string $default): array
    {
        try {
            $list = json_decode($locales, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('LOCALES is no JSON list of languages, like ["en_GB","uk_UA"].', 0, $exception);
        }

        if (!is_array($list) || $list === [] || !array_is_list($list)) {
            throw new RuntimeException('LOCALES has to be a JSON list of languages, like ["en_GB","uk_UA"].');
        }

        foreach ($list as $locale) {
            if (!is_string($locale) || preg_match('~^[a-z]{2}_[A-Z]{2}$~', $locale) !== 1) {
                throw new RuntimeException('LOCALES names a language that is not of the shape "uk_UA".');
            }
        }

        if (!in_array($default, $list, true)) {
            throw new RuntimeException('DEFAULT_LOCALE has to be one of LOCALES.');
        }

        return new LocalePathPrefix(new SupportedLocales($list, $default))->all();
    }

    private static function env(string $name): string
    {
        // the order of Symfony's env var processor
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

        if (!is_string($value) || $value === '') {
            throw new RuntimeException("The environment variable {$name} is not set: the web routes need the languages.");
        }

        return $value;
    }
}
