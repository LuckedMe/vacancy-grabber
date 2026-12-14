<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\User\Entity\User;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;
use DateTimeImmutable;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;

use function array_merge;
use function hash;
use function random_int;

class PasswordResetCest
{
    public function _before(ApiTester $I): void
    {
        // requests are limited per IP and the count outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '192.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function knownAndUnknownEmailsGetTheSameAnswer(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com', 'telegramChatId' => '42']);

        $this->askForLink($I, 'me@example.com', HttpCode::OK);
        $known = $I->grabResponse();

        $this->askForLink($I, 'nobody@example.com', HttpCode::OK);
        $I->assertSame($known, $I->grabResponse());
    }

    public function captchaFailureIsRefused(ApiTester $I): void
    {
        $this->askForLink($I, 'me@example.com', HttpCode::UNPROCESSABLE_ENTITY, 'bot');

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.captcha_token');
    }

    public function sixthRequestWithinAnHourIsRefused(ApiTester $I): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->askForLink($I, "user{$i}@example.com", HttpCode::OK);
        }

        $this->askForLink($I, 'user6@example.com', HttpCode::UNPROCESSABLE_ENTITY);
    }

    public function validTokenChangesThePasswordOnceAndEndsOldLogins(ApiTester $I): void
    {
        $this->haveUserWithToken('secret-token', '+10 minutes');
        $I->loginAsUser('me@example.com');
        $I->deleteHeader('Authorization');

        $this->reset($I, 'secret-token', HttpCode::OK);

        $I->dontSeeInRepository(\App\Infrastructure\Security\Entity\RefreshToken::class, ['username' => 'me@example.com']);
        $I->assertJsonRequest(url: '/api/auth/login', method: 'POST', expectedCode: HttpCode::OK, data: [
            'username' => 'me@example.com',
            'password' => 'new-password',
        ]);

        $this->reset($I, 'secret-token', HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.token');
    }

    public function expiredTokenFailed(ApiTester $I): void
    {
        $this->haveUserWithToken('secret-token', '-1 minute');
        $before = $I->grabFromRepository(User::class, 'password', ['email' => 'me@example.com']);

        $this->reset($I, 'secret-token', HttpCode::UNPROCESSABLE_ENTITY);

        $I->assertSame($before, $I->grabFromRepository(User::class, 'password', ['email' => 'me@example.com']));
    }

    public function weakOrDifferentPasswordsFailed(ApiTester $I): void
    {
        $this->haveUserWithToken('secret-token', '+10 minutes');

        $this->reset($I, 'secret-token', HttpCode::UNPROCESSABLE_ENTITY, ['password' => 'short', 'password_repeat' => 'short']);
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.password');

        $this->reset($I, 'secret-token', HttpCode::UNPROCESSABLE_ENTITY, ['password_repeat' => 'different-one']);
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.password_repeat');
    }

    public function pagesArePublic(ApiTester $I): void
    {
        $I->sendGet('/auth/forgot-password');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('<auth-forgot-password-form');

        $I->sendGet('/auth/reset-password');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('<auth-reset-password-form');
    }

    private function haveUserWithToken(string $token, string $expires): void
    {
        UserFactory::createUser([
            'email'                => 'me@example.com',
            'telegramChatId'       => '42',
            'telegramChatVerified' => true,
            // given here, or the factory would set a password afterwards and cancel the token
            'password'                    => (new NativePasswordHasher(cost: 4))->hash('password'),
            'passwordResetTokenHash'      => hash('sha256', $token),
            'passwordResetTokenExpiresAt' => new DateTimeImmutable($expires),
        ]);
    }

    private function askForLink(ApiTester $I, string $email, int $expectedCode, string $captcha = 'valid-token'): void
    {
        $I->assertJsonRequest(url: '/api/auth/forgot-password', method: 'POST', expectedCode: $expectedCode, data: [
            'email'         => $email,
            'captcha_token' => $captcha,
        ]);
    }

    private function reset(ApiTester $I, string $token, int $expectedCode, array $override = []): void
    {
        $I->assertJsonRequest(url: '/api/auth/reset-password', method: 'POST', expectedCode: $expectedCode, data: array_merge([
            'token'           => $token,
            'password'        => 'new-password',
            'password_repeat' => 'new-password',
        ], $override));
    }
}
