<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Auth;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

use function Zenstruck\Foundry\faker;

class AcceptLanguageCest
{
    /** The header is free text from the client: none of it may break an API request. */
    #[DataProvider('unusableHeaders')]
    public function unusableLanguageIsIgnored(ApiTester $I, Example $example): void
    {
        $email = faker()->email();
        UserFactory::createUser(['email' => $email]);
        $I->haveHttpHeader('Accept-Language', $example['header']);

        $I->sendPost('/api/auth/login', ['username' => $email, 'password' => 'password']);

        $I->seeResponseCodeIs(HttpCode::OK);
    }

    protected function unusableHeaders(): array
    {
        return [
            ['header' => '*'],
            ['header' => '*;q=0.5'],
            ['header' => '*, uk'],
            ['header' => 'en/US'],
            ['header' => '!'],
            ['header' => 'en us'],
        ];
    }
}
