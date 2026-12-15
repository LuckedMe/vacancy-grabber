<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\User\Entity\User;
use App\Domain\User\Entity\UserRole;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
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

    #[DataProvider('userLists')]
    public function adminSeesAndChangesAUsersLocale(ApiTester $I, Example $example): void
    {
        UserFactory::createSupervisor(['email' => 'root@example.com']);
        $user = UserFactory::createOne(['email' => 'them@example.com', 'locale' => 'uk_UA', 'roles' => [$example['role']]]);
        $this->logIn($I, 'root@example.com');

        $I->sendGet("/admin/{$example['list']}/list");
        $I->seeResponseContains('Українська');

        $I->sendGet("/admin/{$example['list']}/{$user->getId()}/edit");
        $I->submitAdminForm(['locale' => 'ru_UA']);

        $I->assertSame('ru_UA', $I->grabFromRepository(User::class, 'locale', ['email' => 'them@example.com']));
    }

    protected function userLists(): array
    {
        return [
            ['list' => 'user-regular', 'role' => UserRole::User->value],
            ['list' => 'user-admin', 'role' => UserRole::Admin->value],
            ['list' => 'user-supervisor', 'role' => UserRole::Supervisor->value],
        ];
    }

    private function logIn(ApiTester $I, string $email): void
    {
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);
    }
}
