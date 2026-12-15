<?php

declare(strict_types=1);

use App\Presentation\Shared\Routing\LocalizedRoutePrefixes;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * The web pages: an address per language, the default one without a prefix. `/uk-ua/<name>` is the route
 * `web.<name>.uk_UA`. The languages are the env `LOCALES` and nothing else: a YAML import can not take them, its
 * prefix map has the languages as keys. Imported by `config/routes.yaml`, after everything else.
 */
return static function (RoutingConfigurator $routes): void {
    $prefixes = LocalizedRoutePrefixes::fromEnvironment();

    $routes->import(
        '../src/Presentation/',
        'attribute',
        false,
        [
            '../src/Presentation/*/Controller/Api/',
            '../src/Presentation/*/Controller/Admin/',
            '../src/Presentation/User/Controller/Web/LogoutController.php',
            '../src/Presentation/Shared/Controller/Web/CmsController.php',
        ],
    )->prefix($prefixes, false); // false: the home of a language is `/uk-ua`, not `/uk-ua/`

    // must be always last: it answers every address that no other route has
    $routes->import('../src/Presentation/Shared/Controller/Web/CmsController.php', 'attribute')
        ->prefix($prefixes);
};
