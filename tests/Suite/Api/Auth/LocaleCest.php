<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Auth;

use App\Domain\User\Entity\User;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

use function random_int;

/**
 * Which language a request is answered in, seen through Symfony's own validator messages.
 */
class LocaleCest
{
    private const string ENGLISH   = 'This value is not a valid email address.';
    private const string UKRAINIAN = 'Значення адреси электронної пошти недопустиме.';
    private const string RUSSIAN   = 'Значение адреса электронной почты недопустимо.';

    public function _before(ApiTester $I): void
    {
        // sign-ups and logins are limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '198.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    #[DataProvider('guests')]
    public function guestIsAnsweredInTheBrowsersLanguage(ApiTester $I, Example $example): void
    {
        $I->haveHttpHeader('Accept-Language', $example['header']);

        if ($example['cookie'] !== null) {
            $I->haveCookie('locale', $example['cookie']);
        }

        $I->sendPost('/api/auth/register', ['email' => 'not-an-email']);

        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->assertStringContainsString($example['message'], $I->grabDataFromResponseByJsonPath('$.errors.fields.email')[0]);
    }

    public function savedLocaleBeatsTheHeader(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'uk@example.com', 'locale' => 'uk_UA']);
        $I->loginAsUser('uk@example.com');
        $I->haveHttpHeader('Accept-Language', 'en_GB');

        $I->sendPut('/api/profile', ['email' => 'not-an-email', 'telegram_notifications_enabled' => false]);

        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->assertStringContainsString(self::UKRAINIAN, $I->grabDataFromResponseByJsonPath('$.errors.fields.email')[0]);
    }

    public function signUpKeepsTheBrowsingLanguage(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept-Language', 'ru');

        $I->sendPost('/api/auth/register', [
            'email'           => 'new@example.com',
            'password'        => 'a-long-password-1',
            'password_repeat' => 'a-long-password-1',
            'captcha_token'   => 'valid-token',
        ]);

        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->assertSame('ru_UA', $I->grabFromRepository(User::class, 'locale', ['email' => 'new@example.com']));
    }

    protected function guests(): array
    {
        return [
            ['header' => 'uk-UA,uk;q=0.9', 'cookie' => null, 'message' => self::UKRAINIAN],
            ['header' => 'ru', 'cookie' => null, 'message' => self::RUSSIAN],
            ['header' => 'de_DE', 'cookie' => null, 'message' => self::ENGLISH],
            ['header' => '*', 'cookie' => null, 'message' => self::ENGLISH],
            ['header' => 'uk', 'cookie' => 'ru_UA', 'message' => self::RUSSIAN],
            ['header' => 'uk', 'cookie' => '<script>', 'message' => self::UKRAINIAN],
        ];
    }
}
