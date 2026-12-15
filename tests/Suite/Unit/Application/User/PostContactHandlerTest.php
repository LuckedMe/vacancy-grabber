<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\User\Message\Command\PostContactCommand;
use App\Application\User\MessageHandler\Command\PostContactHandler;
use Codeception\Test\Unit;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\ContactsService;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function json_decode;

final class PostContactHandlerTest extends Unit
{
    public function testTheContactIsPostedToTheCms(): void
    {
        $response = new MockResponse('{}', ['http_code' => 201]);

        $this->handle($response);

        self::assertSame(
            [
                'name'              => 'Ann Lee',
                'email'             => 'ann@example.com',
                'telegram_username' => 'ann_lee',
                'message'           => 'Hello',
            ],
            json_decode($response->getRequestOptions()['body'], true)['context'],
        );
    }

    public function testACmsErrorIsThrownSoTheMessageIsRetried(): void
    {
        $this->expectException(CommunicationException::class);

        $this->handle(new MockResponse('{}', ['http_code' => 500]));
    }

    private function handle(MockResponse $response): void
    {
        $auth = new AuthService(
            new MockHttpClient(new MockResponse('{"token":"t","refresh_token":"r","refresh_token_expiration":2000000000}'), 'https://cms.test/'),
            'user',
            'password',
            new TokenDTOFactory(),
        );
        $handler = new PostContactHandler(new ContactsService($auth, new MockHttpClient($response, 'https://cms.test/'), new ConfiguredLocaleProvider('en_GB')));

        $handler(new PostContactCommand('Ann Lee', 'ann@example.com', 'Hello', 'ann_lee'));
    }
}
