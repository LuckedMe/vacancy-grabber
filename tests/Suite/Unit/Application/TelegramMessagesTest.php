<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application;

use App\Application\Security\CaptchaVerifier;
use App\Application\Shared\Bus\MessageBus;
use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Source\DTO\GrabSourceResultDTO;
use App\Application\Source\MessageHandler\Command\GrabSourceHandler;
use App\Application\Telegram\Message\Command\SendTelegramNotificationAsyncCommand;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\NotifyAdminsOfSignUpCommand;
use App\Application\User\Message\Command\SendContactMessageCommand;
use App\Application\User\Message\Command\SendPasswordResetLinkCommand;
use App\Application\User\MessageHandler\Command\NotifyAdminsOfSignUpHandler;
use App\Application\User\MessageHandler\Command\SendContactMessageHandler;
use App\Application\User\MessageHandler\Command\SendPasswordResetLinkHandler;
use App\Domain\Shared\AbstractEntity;
use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepository;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Repository\UserConversationRepository;
use App\Infrastructure\Telegram\TelegramNotifier;
use App\Presentation\Source\Command\GrabAllSourcesConsoleCommand;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use DateTimeImmutable;
use Psr\Log\NullLogger;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Uid\Uuid;

use function preg_replace;

/**
 * Every message the application sends to Telegram outside the bot's replies, word for word:
 * the wording lives in translations/telegram.en_GB.yaml.
 */
final class TelegramMessagesTest extends Unit
{
    use TranslatorTrait;

    private const string CONVERSATION_ID = '0198a2f4-1d3e-7c1a-9b2d-3f4e5a6b7c8d';

    /** @var list<string> */
    private array $sent = [];

    public function testPasswordResetLink(): void
    {
        $user = User::register('me@example.com');
        $now  = new DateTimeImmutable();
        $user->linkTelegramByCode($user->issueTelegramLinkCode($now), '42', $now);

        $users = $this->createStub(UserRepository::class);
        $users->method('findOneByIdentifier')->willReturn($user);

        (new SendPasswordResetLinkHandler($users, $this->sender(), new NullLogger(), $this->limiter(), $this->siteUrl(), $this->translator()))(new SendPasswordResetLinkCommand('me@example.com'));

        $this->assertSame(
            ["Set a new password:\nhttps://example.com/auth/reset-password#TOKEN\n\nThe link works once, for 30 minutes. If you did not ask for it, ignore this message."],
            preg_replace('~#[0-9a-f]{64}~', '#TOKEN', $this->sent),
        );
    }

    public function testSignUpNotice(): void
    {
        (new NotifyAdminsOfSignUpHandler($this->admins(), $this->sender(), new NullLogger(), 'https://example.com/', $this->translator()))(new NotifyAdminsOfSignUpCommand('new@example.com'));

        $this->assertSame(
            ["New sign-up waiting for approval: new@example.com\nhttps://example.com/admin/user-regular/list?filter%5Bemail%5D%5Bvalue%5D=new%40example.com"],
            $this->sent,
        );
    }

    public function testContactMessage(): void
    {
        $captcha = $this->createStub(CaptchaVerifier::class);
        $captcha->method('verify')->willReturn(true);

        $handler = new SendContactMessageHandler($this->translator(), $captcha, $this->admins(), $this->sender(), new NullLogger(), $this->limiter(), $this->createStub(MessageBus::class), $this->conversations(), 'https://example.test/');
        $handler(new SendContactMessageCommand('Ann', 'ann@example.com', 'Hi %email%', 'token', '203.0.113.1', '@ann_lee'));
        $handler(new SendContactMessageCommand('Ann', 'ann@example.com', 'Hi', 'token', '203.0.113.1', null));

        $this->assertSame([
            "Contact us message\nFrom: Ann <ann@example.com>\nTelegram: @ann_lee\nConversation: https://example.test/admin/user-conversation/" . self::CONVERSATION_ID . "/show\n\nHi %email%",
            "Contact us message\nFrom: Ann <ann@example.com>\nConversation: https://example.test/admin/user-conversation/" . self::CONVERSATION_ID . "/show\n\nHi",
        ], $this->sent);
    }

    public function testGrabReportOfOneSource(): void
    {
        $handler = new ReflectionClass(GrabSourceHandler::class)->newInstanceWithoutConstructor();
        $this->inject($handler, ['translator' => $this->translator(), 'messageBus' => $this->bus(), 'siteUrl' => $this->siteUrl()]);

        $owner = new User();
        $owner->changeTelegramChatId('42');
        $source = Source::create(null, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/'));
        $notify = new ReflectionMethod($handler, 'notifyOwner');

        $notify->invoke($handler, $owner, $source, new GrabSourceResultDTO(vacanciesCreated: 2, vacanciesUpdated: 1));
        $notify->invoke($handler, $owner, $source, new GrabSourceResultDTO(vacanciesCreated: 0, vacanciesUpdated: 0));

        $this->assertSame([
            "Grab finished: Dou\nVacancies created: 2\nVacancies updated: 1\nhttps://example.com/vacancies?not-viewed",
            "Grab finished: Dou\nNo updates",
        ], $this->sent);
    }

    public function testGrabReportOfTheCronRun(): void
    {
        $owner = new User();
        $owner->changeTelegramChatId('42');
        new ReflectionProperty($owner, 'id')->setValue($owner, Uuid::v7());

        $users = $this->createStub(UserRepository::class);
        $users->method('findAllByIds')->willReturn([$owner]);

        $command = new ReflectionClass(GrabAllSourcesConsoleCommand::class)->newInstanceWithoutConstructor();
        $this->inject($command, [
            'translator'       => $this->translator(),
            'messageBus'       => $this->bus(),
            'userRepository'   => $users,
            'telegramNotifier' => new TelegramNotifier(new MockHttpClient(), 'token'),
            'siteUrl'          => $this->siteUrl(),
        ]);

        new ReflectionMethod($command, 'notifyUsers')->invoke(
            $command,
            new SymfonyStyle(new ArrayInput([]), new NullOutput()),
            [$owner->getId()->toString() => ['source' => 'Dou', 'created' => 3, 'updated' => 0]],
        );

        $this->assertSame(["Grab finished: Dou\nVacancies created: 3\nVacancies updated: 0\nhttps://example.com/vacancies?not-viewed"], $this->sent);
    }

    public function testEveryRecipientIsWrittenToInTheirOwnLanguage(): void
    {
        $english   = $this->admin('1', 'en_GB');
        $ukrainian = $this->admin('2', 'uk_UA');

        $users = $this->createStub(UserRepository::class);
        $users->method('findAllAdminsWithTelegramChat')->willReturn([$english, $ukrainian]);

        (new NotifyAdminsOfSignUpHandler($users, $this->sender(), new NullLogger(), 'https://example.com/', $this->translator()))(new NotifyAdminsOfSignUpCommand('new@example.com'));

        $captcha = $this->createStub(CaptchaVerifier::class);
        $captcha->method('verify')->willReturn(true);
        (new SendContactMessageHandler($this->translator(), $captcha, $users, $this->sender(), new NullLogger(), $this->limiter(), $this->createStub(MessageBus::class), $this->conversations(), 'https://example.test/'))(
            new SendContactMessageCommand('Ann', 'ann@example.com', 'Hi', 'token', '203.0.113.1', '@ann_lee'),
        );

        $this->assertSame([
            "New sign-up waiting for approval: new@example.com\nhttps://example.com/admin/user-regular/list?filter%5Bemail%5D%5Bvalue%5D=new%40example.com",
            'UK sign-up new@example.com https://example.com/admin/user-regular/list?filter%5Bemail%5D%5Bvalue%5D=new%40example.com',
            "Contact us message\nFrom: Ann <ann@example.com>\nTelegram: @ann_lee\nConversation: https://example.test/admin/user-conversation/" . self::CONVERSATION_ID . "/show\n\nHi",
            "UK contact Ann <ann@example.com>\nUK telegram @ann_lee\nUK conversation https://example.test/admin/user-conversation/" . self::CONVERSATION_ID . "/show\n\nHi",
        ], $this->sent);
    }

    public function testThePasswordResetLinkComesInTheLanguageOfTheUser(): void
    {
        $user = User::register('me@example.com');
        $user->changeLocale('uk_UA');
        $now = new DateTimeImmutable();
        $user->linkTelegramByCode($user->issueTelegramLinkCode($now), '42', $now);

        $users = $this->createStub(UserRepository::class);
        $users->method('findOneByIdentifier')->willReturn($user);

        (new SendPasswordResetLinkHandler($users, $this->sender(), new NullLogger(), $this->limiter(), $this->siteUrl(), $this->translator()))(new SendPasswordResetLinkCommand('me@example.com'));

        $this->assertMatchesRegularExpression('~^UK reset https://example.com/uk-ua/auth/reset-password#[0-9a-f]{64}$~', $this->sent[0]);
    }

    public function testGrabReportsComeInTheLanguageOfTheOwner(): void
    {
        $owner = $this->admin('42', 'uk_UA');
        new ReflectionProperty($owner, 'id')->setValue($owner, Uuid::v7());

        $handler = new ReflectionClass(GrabSourceHandler::class)->newInstanceWithoutConstructor();
        $this->inject($handler, ['translator' => $this->translator(), 'messageBus' => $this->bus(), 'siteUrl' => $this->siteUrl()]);
        $source = Source::create(null, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/'));
        $notify = new ReflectionMethod($handler, 'notifyOwner');

        $notify->invoke($handler, $owner, $source, new GrabSourceResultDTO(vacanciesCreated: 2, vacanciesUpdated: 1));
        $notify->invoke($handler, $owner, $source, new GrabSourceResultDTO(vacanciesCreated: 0, vacanciesUpdated: 0));

        $users = $this->createStub(UserRepository::class);
        $users->method('findAllByIds')->willReturn([$owner]);
        $command = new ReflectionClass(GrabAllSourcesConsoleCommand::class)->newInstanceWithoutConstructor();
        $this->inject($command, [
            'translator'       => $this->translator(),
            'messageBus'       => $this->bus(),
            'userRepository'   => $users,
            'telegramNotifier' => new TelegramNotifier(new MockHttpClient(), 'token'),
            'siteUrl'          => $this->siteUrl(),
        ]);
        new ReflectionMethod($command, 'notifyUsers')->invoke(
            $command,
            new SymfonyStyle(new ArrayInput([]), new NullOutput()),
            [$owner->getId()->toString() => ['source' => 'Dou', 'created' => 3, 'updated' => 0]],
        );

        $this->assertSame([
            'UK grab Dou 2 1 https://example.com/uk-ua/vacancies?not-viewed',
            'UK none Dou',
            'UK grab Dou 3 0 https://example.com/uk-ua/vacancies?not-viewed',
        ], $this->sent);
    }

    private function admin(string $chatId, string $locale): User
    {
        $admin = new User();
        $admin->changeTelegramChatId($chatId);
        $admin->changeLocale($locale);

        return $admin;
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function siteUrl(): LocalizedSiteUrl
    {
        return new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB')));
    }

    private function inject(object $service, array $properties): void
    {
        foreach ($properties as $name => $value) {
            new ReflectionProperty($service, $name)->setValue($service, $value);
        }
    }

    private function sender(): TelegramSender
    {
        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn(true);
        $sender->method('send')->willReturnCallback(function (string $chatId, string $text): void {
            $this->sent[] = $text;
        });

        return $sender;
    }

    private function bus(): MessageBus
    {
        $bus = $this->createStub(MessageBus::class);
        $bus->method('handleCommand')->willReturnCallback(function (SendTelegramNotificationAsyncCommand $command): null {
            $this->sent[] = $command->message;

            return null;
        });

        return $bus;
    }

    private function admins(): UserRepository
    {
        $admin = new User();
        $admin->changeTelegramChatId('1');

        $users = $this->createStub(UserRepository::class);
        $users->method('findAllAdminsWithTelegramChat')->willReturn([$admin]);

        return $users;
    }

    /**
     * Stores like the database: the id of a new conversation is assigned on the save.
     */
    private function conversations(): UserConversationRepository
    {
        $conversations = $this->createStub(UserConversationRepository::class);
        $conversations->method('save')->willReturnCallback(static function (UserConversation $conversation): void {
            (new ReflectionProperty(AbstractEntity::class, 'id'))->setValue($conversation, Uuid::fromString(self::CONVERSATION_ID));
        });

        return $conversations;
    }

    private function limiter(): RateLimiterFactory
    {
        return new RateLimiterFactory(['id' => 'test', 'policy' => 'fixed_window', 'limit' => 5, 'interval' => '1 hour'], new InMemoryStorage());
    }
}
