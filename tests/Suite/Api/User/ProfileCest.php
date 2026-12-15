<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\User\Entity\User;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Attribute\DataProvider;
use Codeception\Example;
use Codeception\Util\HttpCode;

use function array_merge;

class ProfileCest
{
    public function getUnauthorizedFailed(ApiTester $I): void
    {
        $I->assertJsonRequest(url: '/api/profile', method: 'GET', expectedCode: HttpCode::UNAUTHORIZED);
    }

    public function getReturnsOwnProfile(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'other@example.com']);
        UserFactory::createUser([
            'email'            => 'me@example.com',
            'firstName'        => 'Ann',
            'lastName'         => 'Lee',
            'telegramUsername' => 'ann_lee',
            'telegramChatId'   => '555',
        ]);

        $I->loginAsUser('me@example.com');
        $I->assertJsonRequest(url: '/api/profile', method: 'GET', expectedCode: HttpCode::OK);
        $I->seeResponseContainsJson([
            'first_name'                     => 'Ann',
            'last_name'                      => 'Lee',
            'email'                          => 'me@example.com',
            'telegram_username'              => 'ann_lee',
            'telegram_notifications_enabled' => false,
            'telegram_phone'                 => null,
            'telegram_chat_linked'           => true,
        ]);
        $I->dontSeeResponseContains('password');
        $I->dontSeeResponseContains('555');
    }

    public function updateUnauthorizedFailed(ApiTester $I): void
    {
        $I->assertJsonRequest(url: '/api/profile', method: 'PUT', expectedCode: HttpCode::UNAUTHORIZED, data: $this->body());
    }

    public function updateLocaleSuccess(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['locale' => 'ru_UA'], HttpCode::OK);

        $I->seeResponseContainsJson(['locale' => 'ru_UA']);
        $I->assertSame('ru_UA', $this->stored($I, 'locale'));

        // a client that does not send the locale keeps it
        $this->update($I, [], HttpCode::OK);
        $I->assertSame('ru_UA', $this->stored($I, 'locale'));
    }

    public function updateUnsupportedLocaleFailed(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['locale' => 'de_DE'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.locale');
        $I->assertSame('en_GB', $this->stored($I, 'locale'));
    }

    public function changeOnlyTheLocale(ApiTester $I): void
    {
        $this->loginWithUsers($I);

        $I->assertJsonRequest(url: '/api/profile/locale', method: 'PUT', expectedCode: HttpCode::OK, data: ['locale' => 'uk_UA']);
        $I->assertSame('uk_UA', $this->stored($I, 'locale'));
        $I->assertSame('555', $this->stored($I, 'telegramChatId'));

        $I->assertJsonRequest(url: '/api/profile/locale', method: 'PUT', expectedCode: HttpCode::UNPROCESSABLE_ENTITY, data: ['locale' => 'de_DE']);
        $I->assertSame('uk_UA', $this->stored($I, 'locale'));
    }

    public function updateNameSuccess(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['first_name' => 'Anna', 'telegram_notifications_enabled' => true], HttpCode::OK);

        $I->seeResponseContainsJson(['first_name' => 'Anna', 'telegram_notifications_enabled' => true]);
        $I->assertSame('Anna', $this->stored($I, 'firstName'));
        $I->assertTrue((bool) $this->stored($I, 'telegramNotificationsEnabled'));
        $I->assertSame('555', $this->stored($I, 'telegramChatId'));
    }

    public function updateUnchangedKeepsChat(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, [], HttpCode::OK);

        $I->assertSame('555', $this->stored($I, 'telegramChatId'));
    }

    public function updateBlankValuesBecomeNull(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['first_name' => '  ', 'last_name' => ''], HttpCode::OK);

        $I->assertNull($this->stored($I, 'firstName'));
        $I->assertNull($this->stored($I, 'lastName'));
    }

    public function updateIgnoresProtectedFields(ApiTester $I): void
    {
        $other = $this->loginWithUsers($I);
        $this->update($I, [
            'id'               => (string) $other->getId(),
            'roles'            => ['ROLE_ADMIN'],
            'telegram_chat_id' => '999',
            'telegram_phone'   => '+1',
            'first_name'       => 'Anna',
        ], HttpCode::OK);

        $I->assertSame('["ROLE_USER"]', $this->stored($I, 'roles'));
        $I->assertSame('555', $this->stored($I, 'telegramChatId'));
        $I->assertNull($this->stored($I, 'telegramPhone'));
        $I->assertSame('Bob', $this->stored($I, 'firstName', 'other@example.com'));
    }

    public function updateEmailWithoutPasswordFailed(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['email' => 'new@example.com'], HttpCode::UNPROCESSABLE_ENTITY);

        $this->seeFieldError($I, 'current_password');
        $I->seeInRepository(User::class, ['email' => 'me@example.com']);
    }

    public function updateEmailWrongPasswordFailed(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update(
            $I,
            ['email' => 'new@example.com', 'current_password' => 'wrong', 'first_name' => 'Anna'],
            HttpCode::UNPROCESSABLE_ENTITY,
        );

        $this->seeFieldError($I, 'current_password');
        $I->assertSame('Ann', $this->stored($I, 'firstName'));
    }

    public function updateEmailSuccess(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['email' => 'new@example.com', 'current_password' => 'password'], HttpCode::OK);

        $I->seeInRepository(User::class, ['email' => 'new@example.com']);
        $I->dontSeeInRepository(User::class, ['email' => 'me@example.com']);
    }

    public function updateEmailTakenFailed(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update(
            $I,
            ['email' => 'other@example.com', 'current_password' => 'password'],
            HttpCode::UNPROCESSABLE_ENTITY,
        );

        $this->seeFieldError($I, 'email');
    }

    public function updateEmailInvalidFailed(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['email' => 'nope', 'current_password' => 'password'], HttpCode::UNPROCESSABLE_ENTITY);

        $this->seeFieldError($I, 'email');
    }

    #[DataProvider('takenTelegramUsernames')]
    public function updateTelegramUsernameTakenFailed(ApiTester $I, Example $example): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['telegram_username' => $example['username']], HttpCode::UNPROCESSABLE_ENTITY);

        $this->seeFieldError($I, 'telegram_username');
        $I->assertSame('ann_lee', $this->stored($I, 'telegramUsername'));
    }

    protected function takenTelegramUsernames(): array
    {
        return [
            ['username' => 'bob'],
            ['username' => '@Bob'],
            ['username' => 'https://t.me/bob'],
        ];
    }

    public function updateTelegramUsernameUnlinksChat(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['telegram_username' => 'ann_new'], HttpCode::OK);

        $I->assertSame('ann_new', $this->stored($I, 'telegramUsername'));
        $I->assertNull($this->stored($I, 'telegramChatId'));
    }

    public function updateTelegramUsernameClearedUnlinksChat(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['telegram_username' => ''], HttpCode::OK);

        $I->assertNull($this->stored($I, 'telegramUsername'));
        $I->assertNull($this->stored($I, 'telegramChatId'));
    }

    public function updateTelegramUsernameSameAccountKeepsChat(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $this->update($I, ['telegram_username' => '@Ann_Lee'], HttpCode::OK);

        $I->assertSame('555', $this->stored($I, 'telegramChatId'));
    }

    public function updateEmailRevokesRefreshTokensOfTheOldEmail(ApiTester $I): void
    {
        $this->loginWithUsers($I);
        $I->assertJsonRequest(
            url: '/api/auth/login',
            method: 'POST',
            expectedCode: HttpCode::OK,
            data: ['username' => 'me@example.com', 'password' => 'password'],
        );
        $refreshToken = $I->grabDataFromResponseByJsonPath('$.refresh_token')[0];

        $I->loginAsUser('me@example.com');
        $this->update($I, ['email' => 'new@example.com', 'current_password' => 'password'], HttpCode::OK);

        // somebody else takes the freed email: the old token must not log in as them
        UserFactory::createUser(['email' => 'me@example.com']);
        $I->deleteHeader('Authorization');
        $I->assertJsonRequest(
            url: '/api/auth/refresh-token',
            method: 'POST',
            expectedCode: HttpCode::UNAUTHORIZED,
            data: ['refresh_token' => $refreshToken],
        );
    }

    public function updateEmailPasswordGuessingIsLimited(ApiTester $I): void
    {
        $this->loginWithUsers($I);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->update($I, ['email' => 'new@example.com', 'current_password' => 'wrong'], HttpCode::UNPROCESSABLE_ENTITY);
        }

        $this->update($I, ['email' => 'new@example.com', 'current_password' => 'password'], HttpCode::UNPROCESSABLE_ENTITY);
        $this->seeFieldError($I, 'current_password');
        $I->seeInRepository(User::class, ['email' => 'me@example.com']);
    }

    /**
     * Creates "me" and another user, logs in as "me" and returns the other one.
     */
    private function loginWithUsers(ApiTester $I): User
    {
        $other = UserFactory::createUser([
            'email'            => 'other@example.com',
            'firstName'        => 'Bob',
            'telegramUsername' => 'bob',
        ]);
        UserFactory::createUser([
            'email'            => 'me@example.com',
            'firstName'        => 'Ann',
            'lastName'         => 'Lee',
            'telegramUsername' => 'ann_lee',
            'telegramChatId'   => '555',
        ]);
        $I->loginAsUser('me@example.com');

        return $other;
    }

    private function body(array $override = []): array
    {
        return array_merge([
            'first_name'                     => 'Ann',
            'last_name'                      => 'Lee',
            'email'                          => 'me@example.com',
            'telegram_username'              => 'ann_lee',
            'telegram_notifications_enabled' => false,
        ], $override);
    }

    private function update(ApiTester $I, array $override, int $expectedCode): void
    {
        $I->assertJsonRequest(url: '/api/profile', method: 'PUT', expectedCode: $expectedCode, data: $this->body($override));
    }

    private function stored(ApiTester $I, string $field, string $email = 'me@example.com'): mixed
    {
        return $I->grabFromRepository(User::class, $field, ['email' => $email]);
    }

    private function seeFieldError(ApiTester $I, string $field): void
    {
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.' . $field);
    }
}
