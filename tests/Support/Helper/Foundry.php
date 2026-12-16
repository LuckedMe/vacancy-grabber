<?php

declare(strict_types=1);

namespace App\Tests\Support\Helper;

use Codeception\Module;
use Codeception\Module\Symfony;
use Codeception\TestInterface;
use Zenstruck\Foundry\Configuration;

class Foundry extends Module
{
    /**
     * Makes the factories use the container the kernel runs with now. Foundry keeps the configuration of the first
     * container, and since Symfony 8.2 a shut down container creates its services anew: the factories would write
     * on their own connection, outside the transaction that is rolled back after the test.
     */
    public function _before(TestInterface $test): void
    {
        /** @var Symfony $symfony */
        $symfony = $this->getModule('Symfony');

        Configuration::boot(static fn (): Configuration => $symfony->grabService('.zenstruck_foundry.configuration'));
    }
}
