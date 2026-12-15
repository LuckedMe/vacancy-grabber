<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function random_int;

/**
 * After the web login the user lands on the dashboard in the language saved in the profile, whatever the language of the
 * page they signed in on: the address names the language, so the saved one has to be named in the address too.
 */
final class LoginTargetCest
{
    public function aUserLandsOnTheDashboardOfTheirSavedLanguage(ApiTester $I): void
    {
        $examples = [
            ['saved' => 'uk_UA', 'page' => '/auth/login', 'target' => '/uk-ua/dashboard'],
            ['saved' => 'ru_UA', 'page' => '/uk-ua/auth/login', 'target' => '/ru-ua/dashboard'],
            ['saved' => 'en_GB', 'page' => '/ru-ua/auth/login', 'target' => '/dashboard'],
        ];

        foreach ($examples as $example) {
            $email = 'landing' . random_int(1000, 999999) . '@example.com';
            UserFactory::createUser(['email' => $email, 'locale' => $example['saved']]);

            $I->sendPost('/api/auth/login', ['username' => $email, 'password' => 'password']);
            $token = $I->grabDataFromResponseByJsonPath('$.token')[0];

            $I->sendPost($example['page'], ['token' => $token, 'target' => null]);

            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContainsJson(['redirect' => 'http://localhost' . $example['target']]);
        }
    }

    public function aGuestOnAPageThatIsNotPublicGoesToTheLoginOfThatLanguage(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'text/html');
        $I->stopFollowingRedirects();

        $I->sendGet('/uk-ua/vacancies');
        $I->seeResponseCodeIs(HttpCode::FOUND);
        $I->seeHttpHeader('Location', '/uk-ua/auth/login');

        $I->sendGet('/vacancies');
        $I->seeHttpHeader('Location', '/auth/login');
    }

    public function thePagesOfAGuestArePublicInEveryLanguage(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'text/html');
        $I->haveHttpHeader('Content-Type', 'text/html');
        $I->stopFollowingRedirects();

        foreach (['', '/uk-ua', '/ru-ua'] as $prefix) {
            foreach (['/auth/login', '/auth/register', '/auth/forgot-password', '/contact-us'] as $path) {
                $I->sendGet($prefix . $path);
                $I->seeResponseCodeIs(HttpCode::OK);
            }
            // a CMS article page and the home: public too, the fake CMS answers 404 for the article itself
            $I->sendGet($prefix . '/article-x');
            $I->dontSeeResponseCodeIs(HttpCode::FOUND);
        }

        foreach (['/uk-ua', '/ru-ua'] as $home) {
            $I->sendGet($home);
            $I->seeResponseCodeIs(HttpCode::OK);
        }
    }
}
