<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Infrastructure;

use App\Infrastructure\Cms\CmsContactPublisher;
use Codeception\Test\Unit;
use LuckedMe\CmsClientBundle\DTOFactory\Data\TokenDTOFactory;
use LuckedMe\CmsClientBundle\Exception\CommunicationException;
use LuckedMe\CmsClientBundle\Locale\ConfiguredLocaleProvider;
use LuckedMe\CmsClientBundle\Service\AuthService;
use LuckedMe\CmsClientBundle\Service\ContactsService;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function json_decode;

final class CmsContactPublisherTest extends Unit
{
    public function testTheContactIsPostedToTheCms(): void
    {
        $response = new MockResponse('{}', ['http_code' => 201]);

        $this->publish($response);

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

        $this->publish(new MockResponse('{}', ['http_code' => 500]));
    }

    private function publish(MockResponse $response): void
    {
        $auth = new AuthService(
            new MockHttpClient(new MockResponse('{"token":"t","refresh_token":"r","refresh_token_expiration":2000000000}'), 'https://cms.test/'),
            'user',
            'password',
            new TokenDTOFactory(),
        );
        $publisher = new CmsContactPublisher(new ContactsService($auth, new MockHttpClient($response, 'https://cms.test/'), new ConfiguredLocaleProvider('en_GB')));

        $publisher->publish('Ann Lee', 'ann@example.com', 'Hello', 'ann_lee');
    }
}
