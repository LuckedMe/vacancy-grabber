<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Support\ApiTester;

use function substr_count;

/**
 * The sign-up screen, with the CMS answered by the fake (the web suite runs against the dev server).
 */
final class RegisterPageCest
{
    public function formIsShownOnceWhenTheCmsPageDoesNotPlaceIt(ApiTester $I): void
    {
        $I->sendGet('/auth/register');

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Text of the sign-up page');
        $I->assertSame(1, substr_count($I->grabResponse(), '<auth-register-form'));
        $I->seeResponseContains('href="/auth/login"');
    }
}
