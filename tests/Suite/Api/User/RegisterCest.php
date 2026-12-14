<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\User\Entity\User;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function array_merge;
use function random_int;

class RegisterCest
{
    public function _before(ApiTester $I): void
    {
        // the sign-up limit is counted per IP and outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '203.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
    }

    public function registerCreatesAnInactiveRegularUser(ApiTester $I): void
    {
        $this->register($I, ['roles' => ['ROLE_ADMIN'], 'active' => true], HttpCode::CREATED);

        $I->assertSame('["ROLE_USER"]', $this->stored($I, 'roles'));
        $I->assertFalse((bool) $this->stored($I, 'active'));
        $I->assertSame('Ann', $this->stored($I, 'firstName'));
        $I->dontSeeResponseContains('password1');
    }

    public function inactiveUserIsToldSoOnlyWithTheRightPassword(ApiTester $I): void
    {
        $this->register($I, [], HttpCode::CREATED);

        $this->login($I, 'password1', HttpCode::UNAUTHORIZED);
        $I->seeResponseContains('not active');

        $this->login($I, 'wrong-password', HttpCode::UNAUTHORIZED);
        $I->dontSeeResponseContains('not active');
    }

    public function deactivationAlsoStopsTokensIssuedEarlier(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);
        $I->loginAsUser('me@example.com');

        $em   = $I->grabService('doctrine.orm.entity_manager');
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'me@example.com']);
        $user->deactivate();
        $em->flush();

        $I->sendGet('/api/profile');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function captchaFailureCreatesNothing(ApiTester $I): void
    {
        $this->register($I, ['captcha_token' => 'bot'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.captcha_token');
        $I->dontSeeInRepository(User::class, ['email' => 'new@example.com']);
    }

    public function takenEmailFailed(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'new@example.com']);
        $this->register($I, [], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.email');
    }

    public function shortPasswordFailed(ApiTester $I): void
    {
        $this->register($I, ['password' => 'short', 'password_repeat' => 'short'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.password');
    }

    public function differentPasswordsFailed(ApiTester $I): void
    {
        $this->register($I, ['password_repeat' => 'password2'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.password_repeat');
    }

    public function sixthSignUpWithinAnHourIsRefused(ApiTester $I): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->register($I, ['email' => "user{$i}@example.com"], HttpCode::CREATED);
        }

        $this->register($I, ['email' => 'user6@example.com'], HttpCode::UNPROCESSABLE_ENTITY);
        $I->dontSeeInRepository(User::class, ['email' => 'user6@example.com']);
    }

    public function pageIsPublic(ApiTester $I): void
    {
        $I->sendGet('/auth/register');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('<auth-register-form');
    }

    private function register(ApiTester $I, array $override, int $expectedCode): void
    {
        $I->assertJsonRequest(url: '/api/auth/register', method: 'POST', expectedCode: $expectedCode, data: array_merge([
            'first_name'      => 'Ann',
            'last_name'       => 'Lee',
            'email'           => 'new@example.com',
            'password'        => 'password1',
            'password_repeat' => 'password1',
            'captcha_token'   => 'valid-token',
        ], $override));
    }

    private function login(ApiTester $I, string $password, int $expectedCode): void
    {
        $I->assertJsonRequest(
            url: '/api/auth/login',
            method: 'POST',
            expectedCode: $expectedCode,
            data: ['username' => 'new@example.com', 'password' => $password],
        );
    }

    private function stored(ApiTester $I, string $field): mixed
    {
        return $I->grabFromRepository(User::class, $field, ['email' => 'new@example.com']);
    }
}
