<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Auth;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function random_int;

/**
 * A refresh request that is no proper one is refused with a client error, never with a 500: the placeholder action
 * behind the `refresh_jwt` authenticator must stay unreachable.
 */
class RefreshTokenBadRequestCest
{
    public function _before(ApiTester $I): void
    {
        // the count of the limiters outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function noContentTypeAndNoBodyIsUnauthorized(ApiTester $I): void
    {
        $I->deleteHeader('Content-Type');
        $I->sendPost('/api/auth/refresh-token', '');

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
        $I->seeResponseContainsJson(['code' => HttpCode::UNAUTHORIZED]);
    }

    public function anEmptyJsonBodyIsUnauthorized(ApiTester $I): void
    {
        foreach ([[], ['refresh_token' => ''], ['refresh_token' => null]] as $body) {
            $I->sendPost('/api/auth/refresh-token', $body);

            $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
        }
    }

    public function anUnknownTokenIsUnauthorized(ApiTester $I): void
    {
        $I->sendPost('/api/auth/refresh-token', ['refresh_token' => 'nope']);

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function aListAsTheTokenIsABadRequest(ApiTester $I): void
    {
        $I->sendPost('/api/auth/refresh-token', ['refresh_token' => ['a']]);

        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
    }

    public function aBodyThatIsNoJsonIsABadRequest(ApiTester $I): void
    {
        $I->deleteHeader('Content-Type');
        $I->sendPost('/api/auth/refresh-token', 'refresh_token=x');

        $I->seeResponseCodeIs(HttpCode::BAD_REQUEST);
    }
}
