<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function random_int;

class AdminAccessCest
{
    public function _before(ApiTester $I): void
    {
        // login attempts are limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function activeAdminCanOpenTheDashboard(ApiTester $I): void
    {
        UserFactory::createAdmin(['email' => 'boss@example.com']);
        $this->logIn($I, 'boss@example.com');

        $I->sendGet('/admin/dashboard');
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function deactivatedAdminCannotOpenTheDashboard(ApiTester $I): void
    {
        UserFactory::createAdmin(['email' => 'gone@example.com', 'active' => false]);
        $this->logIn($I, 'gone@example.com');

        $I->sendGet('/admin/dashboard');
        $I->seeResponseContains('login-check');
        $I->dontSeeResponseContains('Logout');
    }

    private function logIn(ApiTester $I, string $email): void
    {
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);
    }
}
