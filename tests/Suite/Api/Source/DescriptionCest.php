<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function str_repeat;
use function Zenstruck\Foundry\faker;

class DescriptionCest
{
    public function descriptionIsSavedChangedAndCleared(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $data = ['name' => 'Described', 'active' => true];

        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: ['description' => "  Remote only.\nSenior  "] + $data, expectedCode: HttpCode::CREATED);
        $I->seeResponseContainsJson(['description' => "Remote only.\nSenior"]);
        $id = json_decode($I->grabResponse(), true)['id'];

        $I->sendGet('/api/sources/' . $id);
        $I->seeResponseContainsJson(['description' => "Remote only.\nSenior"]);

        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PUT', data: ['description' => '<b>Middle</b>'] + $data, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['description' => 'Middle']);

        $patch = ['properties' => ['description'], 'description' => 'Patched'];
        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PATCH', data: $patch, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['description' => 'Patched', 'name' => 'Described']);

        // a patch of another property keeps it
        $patch = ['properties' => ['active'], 'active' => false];
        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PATCH', data: $patch, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['description' => 'Patched']);

        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PUT', data: ['description' => ''] + $data, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['description' => null]);
    }

    public function tooLongDescriptionIsRefused(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $data = ['name' => 'Long', 'active' => true, 'description' => str_repeat('a', 5001)];

        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: $data, expectedCode: HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains('description');
    }
}
