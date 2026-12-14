<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function substr_count;

class ProfilePageCest
{
    public function pageAnonymousRedirectsToLogin(ApiTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->sendGet('/auth/profile');
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', '/auth/login');
    }

    public function formIsShownOnceWhenTheCmsPageDoesNotPlaceIt(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);

        // the web pages use a session, which the login form opens with an API token
        $I->assertJsonRequest(url: '/api/auth/login', method: 'POST', expectedCode: HttpCode::OK, data: ['username' => 'me@example.com', 'password' => 'password']);
        $token = $I->grabDataFromResponseByJsonPath('$.token')[0];
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/auth/login', ['token' => $token]);

        $I->sendGet('/auth/profile');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('Text of the profile page');
        $I->assertSame(1, substr_count($I->grabResponse(), '<auth-profile-form'));
    }
}
