<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\Source;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Source\Message\Command\GrabSourceAsyncCommand;
use App\Application\Source\Message\Command\GrabSourceCommand;
use App\Application\Source\Message\Command\ReportFailedGrabCommand;
use App\Application\Source\MessageHandler\Command\GrabSourceHandler;
use App\Application\Source\MessageHandler\Command\ReportFailedGrabHandler;
use App\Application\Telegram\Message\Command\SendTelegramNotificationAsyncCommand;
use App\Domain\Company\Repository\CompanyRepository;
use App\Domain\GrabLog\Repository\GrabLogRepository;
use App\Domain\Note\Repository\NoteRepository;
use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Exception\SourceRefusedException;
use App\Domain\Source\Grabber\Grabber;
use App\Domain\Source\Grabber\GrabberProvider;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\Source\Service\VacancyImporter;
use App\Domain\Source\Service\VacancySynchronizer;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\Vacancy\Repository\VacancyRepository;
use App\Presentation\Source\EventSubscriber\FailedGrabSubscriber;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use Psr\Log\NullLogger;
use ReflectionProperty;
use RuntimeException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Uid\Uuid;

final class FailedGrabTest extends Unit
{
    use TranslatorTrait;

    /** @var list<object> */
    private array $dispatched = [];

    public function testARefusedBackgroundGrabIsReportedAndNotRetried(): void
    {
        [$user, $source] = $this->userAndSource();

        $result = $this->grabHandler($user, $source)(new GrabSourceAsyncCommand(userId: $user->getId(), sourceId: $source->getId()));

        self::assertSame(0, $result->vacanciesCreated);
        self::assertEquals([new ReportFailedGrabCommand($user->getId(), $source->getId(), refused: true)], $this->dispatched);
    }

    public function testARefusedGrabWithAWaitingCallerFails(): void
    {
        [$user, $source] = $this->userAndSource();

        $this->expectException(SourceRefusedException::class);

        $this->grabHandler($user, $source)(new GrabSourceCommand(userId: $user->getId(), sourceId: $source->getId()));
    }

    public function testTheReportNamesTheSourceAndTheReason(): void
    {
        [$user, $source] = $this->userAndSource();
        $user->changeTelegramChatId('42');

        $handler = $this->reportHandler($user, $source);
        $handler(new ReportFailedGrabCommand($user->getId(), $source->getId(), refused: true));
        $handler(new ReportFailedGrabCommand($user->getId(), $source->getId()));

        self::assertEquals([
            new SendTelegramNotificationAsyncCommand('42', "Grab failed: Laravel Ukraine\nThe site refused the request"),
            new SendTelegramNotificationAsyncCommand('42', "Grab failed: Laravel Ukraine\nPlease try again later"),
        ], $this->dispatched);
    }

    public function testAUserWithoutAChatGetsNoReport(): void
    {
        [$user, $source] = $this->userAndSource();

        $this->reportHandler($user, $source)(new ReportFailedGrabCommand($user->getId(), $source->getId()));

        self::assertSame([], $this->dispatched);
    }

    public function testABackgroundGrabIsReportedOnlyWhenNoRetryIsLeft(): void
    {
        [$user, $source] = $this->userAndSource();
        $subscriber      = new FailedGrabSubscriber($this->messageBus(), new NullLogger());
        $message         = new GrabSourceAsyncCommand(userId: $user->getId(), sourceId: $source->getId());

        $retried = new WorkerMessageFailedEvent(new Envelope($message), 'async', new RuntimeException());
        $retried->setForRetry();
        $subscriber->onMessageFailed($retried);

        self::assertSame([], $this->dispatched);

        $subscriber->onMessageFailed(new WorkerMessageFailedEvent(new Envelope($message), 'async', new RuntimeException()));

        self::assertEquals([new ReportFailedGrabCommand($user->getId(), $source->getId())], $this->dispatched);
    }

    /**
     * @return array{User, Source}
     */
    private function userAndSource(): array
    {
        $user   = new User();
        $source = Source::create($user, 'Laravel Ukraine', Url::fromString('https://laravelukraine.com/jobs'), grabber: SourceGrabber::LaravelUkraine);

        foreach ([$user, $source] as $entity) {
            new ReflectionProperty($entity, 'id')->setValue($entity, Uuid::v7());
        }

        return [$user, $source];
    }

    private function messageBus(): MessageBus
    {
        $messageBus = $this->createStub(MessageBus::class);
        $messageBus->method('handleCommand')->willReturnCallback(function (object $command): null {
            $this->dispatched[] = $command;

            return null;
        });

        return $messageBus;
    }

    private function repositories(User $user, Source $source): array
    {
        $sources = $this->createStub(SourceRepository::class);
        $sources->method('findOneById')->willReturn($source);

        $users = $this->createStub(UserRepository::class);
        $users->method('findOneById')->willReturn($user);

        return [$sources, $users];
    }

    private function grabHandler(User $user, Source $source): GrabSourceHandler
    {
        [$sources, $users] = $this->repositories($user, $source);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $grabber = $this->createStub(Grabber::class);
        $grabber->method('grab')->willThrowException(new SourceRefusedException('HTTP 403'));

        $provider = $this->createStub(GrabberProvider::class);
        $provider->method('forSource')->willReturn($grabber);

        $vacancies = $this->createStub(VacancyRepository::class);

        return new GrabSourceHandler(
            $security,
            $this->translator(),
            $sources,
            $users,
            $provider,
            new VacancyImporter($this->createStub(CompanyRepository::class), $vacancies, $this->createStub(GrabLogRepository::class)),
            new VacancySynchronizer($vacancies, $this->createStub(NoteRepository::class)),
            $this->messageBus(),
            $this->siteUrl(),
            new NullLogger(),
        );
    }

    private function reportHandler(User $user, Source $source): ReportFailedGrabHandler
    {
        [$sources, $users] = $this->repositories($user, $source);

        return new ReportFailedGrabHandler($sources, $users, $this->translator(), $this->messageBus());
    }

    private function siteUrl(): LocalizedSiteUrl
    {
        return new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix($this->supportedLocales()));
    }
}
