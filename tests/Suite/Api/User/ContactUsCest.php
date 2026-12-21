<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use App\Tests\Support\Fake\FakeTelegramSender;
use Codeception\Util\HttpCode;

use function array_column;
use function array_merge;
use function preg_match;
use function random_int;
use function str_repeat;

class ContactUsCest
{
    public function _before(ApiTester $I): void
    {
        // the message limit is counted per IP and outlives a test
        $I->haveServerParameter('REMOTE_ADDR', '203.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254));
        FakeTelegramSender::reset();
    }

    public function messageIsSentToAdminsAndSupervisors(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        UserFactory::createUser(['roles' => ['ROLE_SUPERVISOR'], 'telegramChatId' => '222']);
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '333', 'active' => false]);
        UserFactory::createUser(['roles' => ['ROLE_USER'], 'telegramChatId' => '444']);

        $this->send($I, [], HttpCode::CREATED);

        $chats = array_column(FakeTelegramSender::$sent, 'chatId');
        $I->assertContains('111', $chats);
        $I->assertContains('222', $chats);
        $I->assertNotContains('333', $chats);
        $I->assertNotContains('444', $chats);
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'ann@example.com']);
        // the host is DEFAULT_URI of the environment
        $I->assertMatchesRegularExpression(
            '~^Contact us message\nFrom: Ann Lee <ann@example.com>\nConversation: https?://[^/\s]+/admin/user-conversation/' . $stored->getId() . "/show\n\nHello <b>there</b>\nSecond line\$~",
            FakeTelegramSender::$sent[0]['text'],
        );
    }

    public function linkOpensTheConversationInTheAdmin(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        UserFactory::createAdmin(['email' => 'reader@example.com']);

        $this->send($I, ['message' => 'Please call me back'], HttpCode::CREATED);

        $I->assertSame(1, preg_match('~Conversation: https?://[^/\s]+(/admin/user-conversation/[^/\s]+/show)~', FakeTelegramSender::$sent[0]['text'], $matches));

        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => 'reader@example.com', '_password' => 'password']);
        $I->sendGet($matches[1]);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('Please call me back');
    }

    public function telegramUsernameIsSentWhenGiven(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);

        $this->send($I, ['telegram_username' => ' @ann_lee '], HttpCode::CREATED);

        $I->assertStringContainsString("\nTelegram: @ann_lee\n", FakeTelegramSender::$sent[0]['text']);
    }

    public function wrongTelegramUsernameFailed(ApiTester $I): void
    {
        $this->send($I, ['telegram_username' => "ann\nFrom: boss"], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.telegram_username');
    }

    public function blankFieldsFailed(ApiTester $I): void
    {
        $this->send($I, ['name' => '  ', 'email' => '  ', 'message' => " \n "], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.name');
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.email');
        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.message');
        $I->assertSame([], FakeTelegramSender::$sent);
    }

    public function tooLongMessageFailed(ApiTester $I): void
    {
        $this->send($I, ['message' => str_repeat('a', 2001)], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.message');
    }

    public function captchaFailureSendsNothing(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);

        $this->send($I, ['captcha_token' => 'bot'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseJsonMatchesJsonPath('$.errors.fields.captcha_token');
        $I->assertSame([], FakeTelegramSender::$sent);
    }

    public function nobodyReachedFailed(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        FakeTelegramSender::$down = true;

        $this->send($I, [], HttpCode::UNPROCESSABLE_ENTITY);

        $I->seeResponseContains('could not be sent');
        // the message stays for the admins
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'ann@example.com']);
        $I->assertSame(UserMessageStatus::Saved, $stored->getMessages()[0]->getStatus());
    }

    public function anonymousMessageIsStoredWithoutUser(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);

        $this->send($I, ['email' => 'visitor@example.com'], HttpCode::CREATED);

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'visitor@example.com']);
        $I->assertNull($stored->getUser());
        $I->assertSame(UserMessageStatus::Delivered, $stored->getMessages()[0]->getStatus());
        $I->assertSame("Hello <b>there</b>\nSecond line", $stored->getMessages()[0]->getText());
    }

    public function everyMessageOfAVisitorOpensItsOwnConversation(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);

        $this->send($I, ['email' => 'visitor@example.com'], HttpCode::CREATED);
        $this->send($I, ['email' => 'visitor@example.com'], HttpCode::CREATED);

        $I->assertCount(2, $I->grabEntitiesFromRepository(UserConversation::class, ['email' => 'visitor@example.com']));
    }

    public function messageWithTheEmailOfAnAccountIsLinkedToThatUser(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        $user = UserFactory::createUser(['email' => 'me@example.com']);

        // no login needed: the user is found by the email of the form
        $this->send($I, ['email' => 'me@example.com'], HttpCode::CREATED);

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'me@example.com']);
        $I->assertSame((string) $user->getId(), (string) $stored->getUser()?->getId());
    }

    public function aLoggedInUserWhoTypesAnotherEmailIsNotLinked(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        UserFactory::createUser(['email' => 'me@example.com']);

        $I->assertJsonRequest(url: '/api/auth/login', method: 'POST', expectedCode: HttpCode::OK, data: ['username' => 'me@example.com', 'password' => 'password']);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);

        $this->send($I, ['email' => 'typed-other@example.com'], HttpCode::CREATED);

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'typed-other@example.com']);
        $I->assertNull($stored->getUser());
    }

    public function anAccountWritingAgainKeepsOneConversation(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);
        UserFactory::createUser(['email' => 'me@example.com']);

        $this->send($I, ['email' => 'me@example.com', 'message' => 'First'], HttpCode::CREATED);
        $this->send($I, ['email' => 'me@example.com', 'message' => 'Second', 'name' => 'Ann Newer'], HttpCode::CREATED);

        $conversations = $I->grabEntitiesFromRepository(UserConversation::class, ['email' => 'me@example.com']);
        $I->assertCount(1, $conversations);
        $I->assertSame(2, $conversations[0]->countIncoming());
        $I->assertSame('Ann Newer', $conversations[0]->getName());
        $I->assertSame('Second', $conversations[0]->getLastIncoming()?->getText());
    }

    public function captchaFailureStoresNothing(ApiTester $I): void
    {
        $this->send($I, ['captcha_token' => 'bot', 'email' => 'bot@example.com'], HttpCode::UNPROCESSABLE_ENTITY);

        $I->dontSeeInRepository(UserConversation::class, ['email' => 'bot@example.com']);
    }

    public function sixteenthMessageWithinAnHourIsRefused(ApiTester $I): void
    {
        UserFactory::createUser(['roles' => ['ROLE_ADMIN'], 'telegramChatId' => '111']);

        for ($i = 1; $i <= 15; $i++) {
            $this->send($I, [], HttpCode::CREATED);
        }

        $this->send($I, [], HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContains('Too many messages');
    }

    public function twentyFirstRequestWithinAnHourIsRefused(ApiTester $I): void
    {
        // every request counts, also an invalid one (RATE_LIMIT_CONTACT_US_MAX_REQUESTS=20 in .env.test)
        for ($i = 1; $i <= 20; $i++) {
            $this->send($I, ['name' => ''], HttpCode::UNPROCESSABLE_ENTITY);
        }

        $this->send($I, [], HttpCode::TOO_MANY_REQUESTS);
        $I->seeResponseContains('Too many messages. Try again in 60 minutes.');
        $I->seeHttpHeaderOnce('Retry-After');
    }

    public function pageIsPublic(ApiTester $I): void
    {
        $I->sendGet('/contact-us');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('<contact-us-form></contact-us-form>');
        $I->seeResponseContains('data-turnstile-site-key="1x00000000000000000000AA"');
        $I->seeResponseContains('data-user-email=""');
    }

    public function pageIsPrefilledForALoggedInUser(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com', 'firstName' => 'Max', 'lastName' => 'Moe', 'telegramUsername' => 'max_moe']);

        // the web pages use a session, which the login form opens with an API token
        $I->assertJsonRequest(url: '/api/auth/login', method: 'POST', expectedCode: HttpCode::OK, data: ['username' => 'me@example.com', 'password' => 'password']);
        $token = $I->grabDataFromResponseByJsonPath('$.token')[0];
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/auth/login', ['token' => $token]);

        $I->sendGet('/contact-us');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('data-user-email="me@example.com"');
        $I->seeResponseContains('data-user-name="Max Moe"');
        $I->seeResponseContains('data-user-telegram-username="max_moe"');
    }

    private function send(ApiTester $I, array $override, int $expectedCode): void
    {
        $I->assertJsonRequest(url: '/api/cms/contact-us', method: 'POST', expectedCode: $expectedCode, data: array_merge([
            'name'          => 'Ann Lee',
            'email'         => 'ann@example.com',
            'message'       => "Hello <b>there</b>\nSecond line",
            'captcha_token' => 'valid-token',
        ], $override));
    }
}
