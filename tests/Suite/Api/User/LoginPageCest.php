<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Support\ApiTester;

use function substr_count;

/**
 * The login screen, with the CMS answered by the fake (the web suite runs against the dev server).
 */
final class LoginPageCest
{
    public function formIsShownOnceWhenTheCmsPageDoesNotPlaceIt(ApiTester $I): void
    {
        $I->sendGet('/auth/login');

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Text of the login page');
        $I->assertSame(1, substr_count($I->grabResponse(), '<auth-login-form'));
        $I->seeResponseContains('href="/auth/forgot-password"');
    }
}
