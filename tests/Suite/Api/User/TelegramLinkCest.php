<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\User;

use App\Domain\User\Entity\User;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

use function explode;
use function str_starts_with;
use function strlen;
use function time;

/**
 * "Connect Telegram" end to end: the API issues the link, the bot webhook receives "/start <code>".
 */
class TelegramLinkCest
{
    public function linkUnauthorizedFailed(ApiTester $I): void
    {
        $I->assertJsonRequest(url: '/api/profile/telegram-link', method: 'POST', expectedCode: HttpCode::UNAUTHORIZED);
    }

    public function startWithTheCodeLinksTheChat(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);
        $code = $this->requestCode($I, 'me@example.com');

        $this->sendToBot($I, '/start ' . $code, chatId: 4242);

        $I->assertSame('4242', $this->chatIdOf($I, 'me@example.com'));
    }

    public function codeWorksOnlyOnce(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);
        $code = $this->requestCode($I, 'me@example.com');

        $this->sendToBot($I, '/start ' . $code, chatId: 4242);
        $this->sendToBot($I, '/start ' . $code, chatId: 9999);

        $I->assertSame('4242', $this->chatIdOf($I, 'me@example.com'));
    }

    public function wrongCodeLinksNothing(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);
        $this->requestCode($I, 'me@example.com');

        $this->sendToBot($I, '/start 0123456789abcdef0123456789abcdef', chatId: 4242);

        $I->assertNull($this->chatIdOf($I, 'me@example.com'));
    }

    public function chatMovesToTheAccountThatSentTheLink(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'old@example.com', 'telegramChatId' => '4242']);
        UserFactory::createUser(['email' => 'me@example.com']);

        $this->sendToBot($I, '/start ' . $this->requestCode($I, 'me@example.com'), chatId: 4242);

        $I->assertSame('4242', $this->chatIdOf($I, 'me@example.com'));
        $I->assertNull($this->chatIdOf($I, 'old@example.com'));
    }

    public function plainStartNoLongerLinksByUsername(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com', 'telegramUsername' => 'victim']);

        $this->sendToBot($I, '/start', chatId: 4242, username: 'victim');

        $I->assertNull($this->chatIdOf($I, 'me@example.com'));
    }

    public function usernameEnteredOnTheProfileIsMarkedSelfEntered(ApiTester $I): void
    {
        UserFactory::createUser(['email' => 'me@example.com']);
        $I->loginAsUser('me@example.com');
        $I->assertJsonRequest(url: '/api/profile', method: 'PUT', expectedCode: HttpCode::OK, data: [
            'email'                          => 'me@example.com',
            'telegram_username'              => 'victim',
            'telegram_notifications_enabled' => false,
        ]);

        $I->assertTrue((bool) $I->grabFromRepository(User::class, 'telegramUsernameSelfEntered', ['email' => 'me@example.com']));
    }

    private function requestCode(ApiTester $I, string $email): string
    {
        $I->loginAsUser($email);
        $I->assertJsonRequest(url: '/api/profile/telegram-link', method: 'POST', expectedCode: HttpCode::OK);
        $url = $I->grabDataFromResponseByJsonPath('$.url')[0];
        $I->assertTrue(str_starts_with($url, 'https://telegram.me/test_bot?start='), $url);
        $code = explode('?start=', $url)[1];
        $I->assertSame(32, strlen($code));

        return $code;
    }

    private function sendToBot(ApiTester $I, string $text, int $chatId, string $username = 'someone'): void
    {
        $I->deleteHeader('Authorization');
        $I->haveHttpHeader('X-Telegram-Bot-Api-Secret-Token', $_ENV['TELEGRAM_WEBHOOK_SECRET']);
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/telegram/webhook', [
            'update_id' => 1,
            'message'   => [
                'message_id' => 1,
                'date'       => time(),
                'chat'       => ['id' => $chatId, 'type' => 'private', 'username' => $username],
                'from'       => ['id' => $chatId, 'is_bot' => false, 'first_name' => 'Ann', 'username' => $username],
                'text'       => $text,
                'entities'   => [['type' => 'bot_command', 'offset' => 0, 'length' => 6]],
            ],
        ]);
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    private function chatIdOf(ApiTester $I, string $email): ?string
    {
        return $I->grabFromRepository(User::class, 'telegramChatId', ['email' => $email]);
    }
}
