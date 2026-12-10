<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

class ProfilePageCest
{
    public function pageAnonymousRedirectsToLogin(ApiTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->sendGet('/auth/profile');
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', '/auth/login');
    }
}
