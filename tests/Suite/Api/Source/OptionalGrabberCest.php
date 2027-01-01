<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function Zenstruck\Foundry\faker;

class OptionalGrabberCest
{
    public function sourceIsCreatedAndUpdatedWithoutGrabber(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $data = ['name' => 'No grabber', 'url' => 'https://example.com/jobs', 'active' => true];

        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: $data, expectedCode: HttpCode::CREATED);
        $I->seeResponseContainsJson(['grabber' => null]);
        $id = json_decode($I->grabResponse(), true)['id'];

        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PUT', data: ['grabber' => 'djinni'] + $data, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['grabber' => 'djinni']);

        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PUT', data: $data, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['grabber' => null]);

        $patch = ['properties' => ['grabber'], 'grabber' => 'djinni'];
        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PATCH', data: $patch, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['grabber' => 'djinni', 'name' => 'No grabber']);

        $patch = ['properties' => ['grabber'], 'grabber' => null];
        $I->assertJsonRequest(url: '/api/sources/' . $id, method: 'PATCH', data: $patch, expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson(['grabber' => null, 'name' => 'No grabber']);
    }

    public function laravelUkraineGrabberIsAccepted(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);
        $I->loginAsUser($email);

        $data = [
            'name'    => 'Laravel Ukraine',
            'url'     => 'https://laravelukraine.com/jobs/tech-symfony',
            'active'  => true,
            'grabber' => 'laravel-ukraine',
        ];

        $I->assertJsonRequest(url: '/api/sources', method: 'POST', data: $data, expectedCode: HttpCode::CREATED);
        $I->seeResponseContainsJson(['grabber' => 'laravel-ukraine']);
    }
}
