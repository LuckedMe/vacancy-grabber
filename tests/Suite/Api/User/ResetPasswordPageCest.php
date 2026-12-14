<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Support\ApiTester;

use function substr_count;

/**
 * The "new password" screen, with the CMS answered by the fake (the web suite runs against the dev server).
 */
final class ResetPasswordPageCest
{
    public function formIsShownOnceWhenTheCmsPageDoesNotPlaceIt(ApiTester $I): void
    {
        $I->sendGet('/auth/reset-password');

        $I->seeResponseCodeIs(200);
        $I->seeResponseContains('Text of the reset password page');
        $I->assertSame(1, substr_count($I->grabResponse(), '<auth-reset-password-form'));
    }
}
