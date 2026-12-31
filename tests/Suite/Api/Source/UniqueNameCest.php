<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function Zenstruck\Foundry\faker;

class UniqueNameCest
{
    private const string MESSAGE = 'You already have a source with this name';

    public function nameIsUniquePerUser(ApiTester $I): void
    {
        $this->logIn($I);
        $first = $this->create($I, 'First', HttpCode::CREATED);
        $this->create($I, 'First', HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains(self::MESSAGE);
        $second = $this->create($I, 'Second', HttpCode::CREATED);

        $data = ['name' => 'First', 'active' => true];
        $I->assertJsonRequest(url: '/api/sources/' . $second, method: 'PUT', data: $data, expectedCode: HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains(self::MESSAGE);
        $patch = ['properties' => ['name'], 'name' => 'First'];
        $I->assertJsonRequest(url: '/api/sources/' . $second, method: 'PATCH', data: $patch, expectedCode: HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains(self::MESSAGE);

        // a source keeps its own name
        $I->assertJsonRequest(url: '/api/sources/' . $first, method: 'PUT', data: $data, expectedCode: HttpCode::OK);

        // another user may use the same name
        $this->logIn($I);
        $this->create($I, 'First', HttpCode::CREATED);
    }

    private function logIn(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);
    }

    private function create(ApiTester $I, string $name, int $expectedCode): ?string
    {
        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: ['name' => $name, 'active' => true], expectedCode: $expectedCode);

        return json_decode($I->grabResponse(), true)['id'] ?? null;
    }
}
