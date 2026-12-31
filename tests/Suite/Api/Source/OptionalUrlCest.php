<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function Zenstruck\Foundry\faker;

class OptionalUrlCest
{
    public function sourceIsSavedWithoutUrl(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $data = ['name' => 'No url', 'grabber' => 'dou', 'active' => true];

        // an omitted and an empty value are the same
        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: ['url' => ''] + $data, expectedCode: HttpCode::CREATED);
        $I->seeResponseContainsJson(['url' => null]);

        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: ['name' => 'No url at all'] + $data, expectedCode: HttpCode::CREATED);
        $I->seeResponseContainsJson(['url' => null]);
        $id = json_decode($I->grabResponse(), true)['id'];

        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PUT', data: ['name' => 'No url at all'] + $data, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['url' => null]);
    }
}
