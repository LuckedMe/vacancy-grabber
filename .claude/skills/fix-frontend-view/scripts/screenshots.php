<?php

declare(strict_types=1);

/*
 * Screenshots of the dev site at phone, tablet and desktop width, with a horizontal overflow report.
 * Runs in the php-fpm container against the "selenium" service:
 *
 *   docker compose exec -T php-fpm php .claude/skills/fix-frontend-view/scripts/screenshots.php /auth/login /contact-us
 *   docker compose exec -T -e VIEW_EMAIL=... -e VIEW_PASSWORD=... php-fpm php .../screenshots.php /vacancies
 *
 * With VIEW_EMAIL and VIEW_PASSWORD it logs in first. VIEW_TARGET=live looks at the production site.
 * Images: tests/_output/views/<target>/<path>-<size>.png. Nothing is clicked except the login button.
 *
 * The page is loaded in an iframe of the wanted size: a browser window cannot be made as narrow as a phone,
 * an iframe can, and media queries and Vuetify's useDisplay() follow the iframe.
 */

use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverDimension;

$root = dirname(__DIR__, 4);
require $root . '/vendor/autoload.php';

const SIZES = ['phone' => [390, 844], 'tablet' => [820, 1180], 'desktop' => [1440, 900]];

// "local" (default) or "live". Inside the Docker network the local site speaks plain HTTP:
// https://vacancy-grabber.local is the address through the host's proxy.
$target = getenv('VIEW_TARGET') ?: 'local';
$base   = ['local' => 'http://vacancy-grabber.local', 'live' => 'https://vacancy-grabber.lucked.me'][$target] ?? null;
$paths  = array_slice($argv, 1);

if ($paths === [] || $base === null) {
    fwrite(STDERR, "usage: screenshots.php /path [/path ...]\n");
    exit(2);
}

$out = $root . '/tests/_output/views/' . $target;
is_dir($out) || mkdir($out, 0o777, true);

$capabilities = DesiredCapabilities::firefox();
$capabilities->setCapability('acceptInsecureCerts', true);
$driver = RemoteWebDriver::create('http://selenium:4444', $capabilities);
$failed = false;

// waits until the Vue application has mounted and its requests had time to answer
$settle = static function () use ($driver): void {
    $driver->wait(20)->until(static fn () => $driver->executeScript('return document.readyState === "complete"'));
    sleep(3);
};

try {
    $driver->manage()->window()->setSize(new WebDriverDimension(1600, 1400));
    $email    = getenv('VIEW_EMAIL');
    $password = getenv('VIEW_PASSWORD');

    if ($email && $password) {
        $driver->get($base . '/auth/login');
        $settle();
        $driver->findElement(WebDriverBy::cssSelector('input[type="email"], input[name="email"], input[name="username"]'))->sendKeys($email);
        $driver->findElement(WebDriverBy::cssSelector('input[type="password"]'))->sendKeys($password);
        // pressing Enter does not submit this form
        $driver->findElement(WebDriverBy::cssSelector('button[type="submit"]'))->click();

        try {
            $driver->wait(20)->until(static fn () => !str_contains($driver->getCurrentURL(), '/auth/login'));
            $settle();
        } catch (TimeoutException) {
            $driver->takeScreenshot("{$out}/login-failed.png");

            throw new RuntimeException('Login failed, check VIEW_EMAIL and VIEW_PASSWORD (tests/_output/views/<target>/login-failed.png)');
        }
    }

    foreach ($paths as $path) {
        foreach (SIZES as $size => [$width, $height]) {
            // a small same-origin page to put the frame into
            $driver->get($base . '/favicon.ico');
            $driver->executeScript(
                'document.documentElement.innerHTML = "<head></head><body style=\"margin:0\"></body>";'
                . 'const f = document.createElement("iframe"); f.id = "view"; f.style.border = "0";'
                . 'f.width = arguments[0]; f.height = arguments[1]; f.src = arguments[2]; document.body.appendChild(f);',
                [$width, $height, $base . $path],
            );
            sleep(2);
            $driver->switchTo()->frame($driver->findElement(WebDriverBy::id('view')));
            $settle();

            // the dev toolbar would cover the bottom of the page
            $driver->executeScript('document.querySelectorAll(".sf-toolbar, .sf-minitoolbar").forEach(e => e.remove());');

            $report = $driver->executeScript(<<<'JS'
                const view = document.documentElement.clientWidth;
                const wide = [...document.querySelectorAll('body *')]
                    .filter(e => e.getBoundingClientRect().right > view + 1 && e.offsetParent !== null)
                    .slice(0, 5)
                    .map(e => e.tagName.toLowerCase() + '.' + String(e.className).trim().split(/\s+/).slice(0, 3).join('.'));
                // boxes that scroll sideways on their own (wide tables) do not widen the page
                const inner = [...document.querySelectorAll('body *')]
                    .filter(e => e.scrollWidth > e.clientWidth + 1 && ['auto', 'scroll'].includes(getComputedStyle(e).overflowX))
                    .map(e => `${String(e.className).trim().split(/\s+/)[0] || e.tagName.toLowerCase()} ${e.scrollWidth}px in ${e.clientWidth}px`);
                return {view, scroll: document.documentElement.scrollWidth, height: document.documentElement.scrollHeight, title: document.title, wide, inner};
                JS);
            $driver->switchTo()->defaultContent();
            // show the whole page in the picture, not only the first screen
            $driver->executeScript('document.getElementById("view").height = arguments[0]', [min(max($height, $report['height']), 4000)]);
            sleep(1);

            $name = (trim(preg_replace('/[^a-z0-9]+/i', '-', $path), '-') ?: 'home') . "-{$size}.png";
            // Firefox's full page screenshot: an element screenshot is cut to the height of the window
            $png = $driver->executeCustomCommand('/session/:sessionId/moz/screenshot/full');
            $full = imagecreatefromstring(base64_decode($png));
            $shot = imagecrop($full, [
                'x' => 0,
                'y' => 0,
                'width'  => min($width, imagesx($full)),
                'height' => min(max($height, $report['height']), 4000, imagesy($full)),
            ]);
            imagepng($shot, "{$out}/{$name}");

            $overflow = $report['scroll'] > $report['view'];
            $failed   = $failed || $overflow;
            printf(
                "%-28s %-8s %4dpx  %s  tests/_output/views/{$target}/%s  (%s)\n",
                $path,
                $size,
                $report['view'],
                match (true) {
                    $overflow               => "OVERFLOW to {$report['scroll']}px: " . implode(', ', $report['wide']),
                    $report['inner'] !== [] => 'scrolls sideways: ' . implode(', ', $report['inner']),
                    default                 => 'ok',
                },
                $name,
                $report['title'],
            );
        }
    }
} finally {
    $driver->quit();
}

exit($failed ? 1 : 0);
