<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Bus\MessageBus;
use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Presentation\User\Telegram\GrabCommandController;
use Codeception\Test\Unit;
use Luzrain\TelegramBotApi\BotApi;
use Luzrain\TelegramBotApi\Method;
use Luzrain\TelegramBotApi\Type;
use ReflectionProperty;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Uid\Uuid;

use function dirname;

final class GrabCommandControllerTest extends Unit
{
    private int $queued = 0;

    public function testThirdGrabWithinTheIntervalQueuesNothing(): void
    {
        $controller = $this->controller([$this->source()]);

        $this->grab($controller);
        $this->grab($controller);
        $reply = $this->grab($controller);

        self::assertSame(2, $this->queued);
        self::assertStringContainsString('Too many grabs. Try again in 15 minutes.', $reply);
    }

    public function testHavingNothingToGrabDoesNotCount(): void
    {
        $controller = $this->controller([]);

        $this->grab($controller);
        $this->grab($controller);

        self::assertStringContainsString('You have no active sources to grab.', $this->grab($controller));
    }

    private function source(): Source
    {
        return $this->withId(Source::create(null, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/')));
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function withId(object $entity): object
    {
        new ReflectionProperty($entity, 'id')->setValue($entity, Uuid::v7());

        return $entity;
    }

    /**
     * @param list<Source> $sources
     */
    private function controller(array $sources): GrabCommandController
    {
        $users = $this->createStub(UserRepository::class);
        $users->method('findOneByTelegramChatId')->willReturn($this->withId(new User()));

        $sourceRepository = $this->createStub(SourceRepository::class);
        $sourceRepository->method('findAllSortByName')->willReturn($sources);

        $messageBus = $this->createStub(MessageBus::class);
        $messageBus->method('handleCommand')->willReturnCallback(function (): null {
            $this->queued++;

            return null;
        });

        $http = new Psr18Client(new MockHttpClient(static fn (): MockResponse => new MockResponse('{"ok":true,"result":true}')));

        $controller = new GrabCommandController(
            $users,
            $sourceRepository,
            $messageBus,
            new BotApi($http, $http, $http, 'token'),
            'https://example.com/',
            new RateLimiterFactory(['id' => 'grab', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '15 minutes'], new InMemoryStorage()),
            $this->translator(),
        );
        $controller->chatId = 1;

        return $controller;
    }

    private function translator(): Translator
    {
        $translator = new Translator('en_GB');
        $translator->addLoader('yaml', new YamlFileLoader());
        $translator->addResource('yaml', dirname(__DIR__, 4) . '/translations/telegram.en_GB.yaml', 'en_GB', 'telegram');

        return $translator;
    }

    private function grab(GrabCommandController $controller): string
    {
        $reply = $controller(Type\Message::fromArray(['message_id' => 1, 'date' => 0, 'chat' => ['id' => 1, 'type' => 'private'], 'text' => '/grab']));
        self::assertInstanceOf(Method\SendMessage::class, $reply);

        return (string) new ReflectionProperty($reply, 'text')->getValue($reply);
    }
}
