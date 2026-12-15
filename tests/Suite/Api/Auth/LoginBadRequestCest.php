<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Auth;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function random_int;

/**
 * A login request that is not a proper one is refused with a client error, never with a 500.
 */
class LoginBadRequestCest
{
    public function _before(ApiTester $I): void
    {
        // the logins are limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function theApiLoginWithoutAContentTypeIsABadRequest(ApiTester $I): void
    {
        $I->deleteHeader('Content-Type');
        $I->sendPost('/api/auth/login', '');

        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson(['code' => HttpCode::BAD_REQUEST]);
    }

    public function theApiLoginWithABodyButNoContentTypeIsABadRequest(ApiTester $I): void
    {
        $I->deleteHeader('Content-Type');
        $I->sendPost('/api/auth/login', 'username=a&password=b');

        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
    }

    public function theWebLoginWithoutATokenIsRefused(ApiTester $I): void
    {
        foreach ([[], ['token' => ''], ['token' => null], ['target' => null]] as $body) {
            $I->sendPost('/auth/login', $body);

            $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
        }

        $I->deleteHeader('Content-Type');
        $I->sendPost('/auth/login', '');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function theWebLoginWithAListAsTheTokenIsABadRequest(ApiTester $I): void
    {
        $I->sendPost('/auth/login', ['token' => ['a']]);

        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
    }

    public function theWebLoginWithATokenThatIsNoTokenIsRefused(ApiTester $I): void
    {
        $I->sendPost('/auth/login', ['token' => 'abc']);

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }
}
