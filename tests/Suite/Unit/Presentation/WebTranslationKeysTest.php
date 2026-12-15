<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use Codeception\Test\Unit;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Yaml\Yaml;

use function array_diff;
use function array_values;
use function array_keys;
use function array_unique;
use function dirname;
use function in_array;
use function file_get_contents;
use function is_array;
use function preg_match_all;
use function sort;

/**
 * The Vue app asks for texts by key: a key that is not in translations/web.en_GB.yaml would show up on the screen.
 */
final class WebTranslationKeysTest extends Unit
{
    public function testEveryKeyUsedByTheWebAppExists(): void
    {
        $defined = array_keys($this->flatten(Yaml::parseFile(dirname(__DIR__, 4) . '/translations/web.en_GB.yaml')));
        $used    = $this->usedKeys();

        $this->assertNotEmpty($used, 'no t(\'KEY\') found: the pattern or the folder is wrong');
        $this->assertSame([], array_values(array_diff($used, $defined)), 'keys used in assets/js, missing in translations/web.en_GB.yaml');
    }

    /**
     * @return list<string>
     */
    private function usedKeys(): array
    {
        $keys     = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 4) . '/assets/js'));

        foreach ($iterator as $file) {
            if (!$file->isFile() || !in_array($file->getExtension(), ['vue', 'ts'], true)) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());

            // t('KEY'), $t('KEY'), tc('KEY', n), translate('KEY') and <i18n-t keypath="KEY">
            preg_match_all('~(?<![A-Za-z_])(?:\$?t|tc|translate)\(\s*[\'"]([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)[\'"]~', $source, $matches);
            preg_match_all('~keypath="([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)"~', $source, $keypaths);

            foreach ([...$matches[1], ...$keypaths[1]] as $key) {
                $keys[] = $key;
            }
        }

        $keys = array_unique($keys);
        sort($keys);

        return $keys;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, string>
     */
    private function flatten(array $node, string $prefix = ''): array
    {
        $flat = [];

        foreach ($node as $key => $value) {
            is_array($value)
                ? $flat += $this->flatten($value, $prefix . $key . '.')
                : $flat[$prefix . $key] = (string) $value;
        }

        return $flat;
    }
}
