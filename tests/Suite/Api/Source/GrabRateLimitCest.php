<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Source;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use Symfony\Component\Uid\Uuid;

use function Zenstruck\Foundry\faker;

class GrabRateLimitCest
{
    public function thirdGrabWithinTheIntervalIsRefused(ApiTester $I): void
    {
        $this->logIn($I);

        // no such source: the attempt counts, and nothing is grabbed from the internet
        $this->grab($I, HttpCode::NOT_FOUND);
        $this->grab($I, HttpCode::NOT_FOUND);
        $this->grab($I, HttpCode::TOO_MANY_REQUESTS);
        $I->seeResponseContains('Too many grabs. Try again in 15 minutes.');

        // the limit is per user
        $this->logIn($I);
        $this->grab($I, HttpCode::NOT_FOUND);
    }

    private function logIn(ApiTester $I): void
    {
        $email = faker()->unique()->email();
        UserFactory::createUser(['email' => $email]);

        $I->loginAsUser($email);
    }

    private function grab(ApiTester $I, int $expectedCode): void
    {
        $I->assertJsonRequest(url: '/api/sources/' . Uuid::v7() . '/grab', method: 'POST', expectedCode: $expectedCode);
    }
}
