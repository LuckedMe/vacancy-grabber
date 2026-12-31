<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Presentation;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Presentation\User\Telegram\GrabCommandController;
use App\Tests\Support\Traits\TranslatorTrait;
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
use Symfony\Component\Uid\Uuid;

final class GrabCommandControllerTest extends Unit
{
    use TranslatorTrait;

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

    public function testSourceWithoutGrabberIsNotQueued(): void
    {
        $withoutGrabber = $this->withId(Source::create(null, 'Manual', Url::fromString('https://example.com'), grabber: null));

        $this->grab($this->controller([$this->source(), $withoutGrabber]));

        self::assertSame(1, $this->queued);
    }

    private function source(): Source
    {
        return $this->withId(Source::create(null, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/'), grabber: SourceGrabber::Dou));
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
            new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix($this->supportedLocales())),
            new RateLimiterFactory(['id' => 'grab', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '15 minutes'], new InMemoryStorage()),
            $this->translator(),
            $this->supportedLocales(),
        );
        $controller->chatId = 1;

        return $controller;
    }

    private function grab(GrabCommandController $controller): string
    {
        $reply = $controller(Type\Message::fromArray(['message_id' => 1, 'date' => 0, 'chat' => ['id' => 1, 'type' => 'private'], 'text' => '/grab']));
        self::assertInstanceOf(Method\SendMessage::class, $reply);

        return (string) new ReflectionProperty($reply, 'text')->getValue($reply);
    }
}
