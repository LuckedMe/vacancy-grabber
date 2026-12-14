<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Support\ApiTester;

use function substr_count;

/**
 * The "forgot password" screen, with the CMS answered by the fake (the web suite runs against the dev server).
 */
final class ForgotPasswordPageCest
{
    public function formIsShownOnceWhenTheCmsPageDoesNotPlaceIt(ApiTester $I): void
    {
        $I->sendGet('/auth/forgot-password');

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Text of the forgot password page');
        $I->assertSame(1, substr_count($I->grabResponse(), '<auth-forgot-password-form'));
    }
}
