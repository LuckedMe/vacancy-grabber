<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

class MeCest
{
    public function unauthorizedFailed(ApiTester $I): void
    {
        $I->assertJsonRequest(url: '/api/auth/me', method: 'GET', expectedCode: HttpCode::UNAUTHORIZED);
    }

    public function returnsOwnEmailAndRoles(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'other@example.com']);
        UserFactory::createUser(['email' => 'me@example.com', 'locale' => 'uk_UA']);

        $I->loginAsUser('me@example.com');
        $I->assertJsonRequest(url: '/api/auth/me', method: 'GET', expectedCode: HttpCode::OK);

        $I->seeResponseContainsJson(['email' => 'me@example.com', 'roles' => ['ROLE_USER'], 'locale' => 'uk_UA']);
        $I->dontSeeResponseContains('other@example.com');
        $I->dontSeeResponseContains('password');
    }
}
