<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function base64_encode;
use function random_int;

/**
 * The API documentation asks for the HTTP basic login of the documentation user; its password is `API_DOC_PASSWORD`.
 */
class ApiDocAccessCest
{
    private const string PASSWORD = 'test-api-doc-password'; // .env.test

    public function _before(ApiTester $I): void
    {
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function aGuestIsAskedForTheLogin(ApiTester $I): void
    {
        $I->sendGet('/api/doc');

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function thePasswordOfTheEnvironmentOpensTheDocumentation(ApiTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Basic ' . base64_encode('apidoc_user:' . self::PASSWORD));
        $I->sendGet('/api/doc');

        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function aWrongPasswordIsRefused(ApiTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Basic ' . base64_encode('apidoc_user:not-the-password'));
        $I->sendGet('/api/doc');

        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }
}
