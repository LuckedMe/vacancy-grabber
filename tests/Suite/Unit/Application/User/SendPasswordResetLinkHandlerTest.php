<?php

declare(strict_types=1);

namespace App\Tests\Suite\Unit\Application\User;

use App\Application\Shared\Locale\LocalePathPrefix;
use App\Application\Shared\Locale\LocalizedSiteUrl;
use App\Application\Shared\Locale\SupportedLocales;
use App\Application\Telegram\TelegramSender;
use App\Application\User\Message\Command\SendPasswordResetLinkCommand;
use App\Application\User\MessageHandler\Command\SendPasswordResetLinkHandler;
use App\Domain\User\Entity\User;
use App\Domain\User\PasswordHasher;
use App\Domain\User\Repository\UserRepository;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use DateTimeImmutable;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

use function preg_match;

final class SendPasswordResetLinkHandlerTest extends Unit
{
    use TranslatorTrait;

    /** @var list<array{string, string}> */
    private array $sent = [];

    public function testSendsAWorkingLinkEvenWithNotificationsOff(): void
    {
        $user = $this->userWithChat();
        $user->changeTelegramNotificationsEnabled(false);

        $this->handler($user)(new SendPasswordResetLinkCommand('me@example.com'));

        self::assertSame('42', $this->sent[0][0]);
        self::assertSame(1, preg_match('~https://example\.test/auth/reset-password\#([0-9a-f]{64})~', $this->sent[0][1], $match));

        $hasher = $this->createStub(PasswordHasher::class);
        self::assertTrue($user->resetPassword($match[1], 'new-password', $hasher, new DateTimeImmutable()));
    }

    public function testTheLinkIsInTheLanguageOfTheUser(): void
    {
        foreach (['uk_UA' => 'https://example.test/uk-ua/auth/reset-password#', 'ru_UA' => 'https://example.test/ru-ua/auth/reset-password#', 'en_GB' => 'https://example.test/auth/reset-password#'] as $locale => $start) {
            $this->sent = [];
            $user       = $this->userWithChat();
            $user->changeLocale($locale);

            $this->handler($user)(new SendPasswordResetLinkCommand('me@example.com'));

            self::assertStringContainsString($start, $this->sent[0][1], $locale);
        }
    }

    public function testSendsNothingToAnAccountThatCannotReset(): void
    {
        $user = $this->userWithChat();
        $user->deactivate();

        $this->handler($user)(new SendPasswordResetLinkCommand('me@example.com'));
        $this->handler(null)(new SendPasswordResetLinkCommand('nobody@example.com'));

        self::assertSame([], $this->sent);
    }

    public function testFourthLinkWithinAnHourIsNotSent(): void
    {
        $handler = $this->handler($this->userWithChat());

        for ($i = 0; $i < 4; $i++) {
            $handler(new SendPasswordResetLinkCommand('me@example.com'));
        }

        self::assertCount(3, $this->sent);
    }

    public function testTelegramFailureIsNotPropagated(): void
    {
        $sender = $this->createStub(TelegramSender::class);
        $sender->method('isEnabled')->willReturn(true);
        $sender->method('send')->willThrowException(new RuntimeException('chat not found'));

        $this->handler($this->userWithChat(), $sender)(new SendPasswordResetLinkCommand('me@example.com'));

        self::assertSame([], $this->sent);
    }

    private function userWithChat(): User
    {
        $user = User::register('me@example.com');
        $now  = new DateTimeImmutable();
        $user->linkTelegramByCode($user->issueTelegramLinkCode($now), '42', $now);

        return $user;
    }

    private function handler(?User $user, ?TelegramSender $sender = null): SendPasswordResetLinkHandler
    {
        $repository = $this->createStub(UserRepository::class);
        $repository->method('findOneByIdentifier')->willReturn($user);

        if ($sender === null) {
            $sender = $this->createStub(TelegramSender::class);
            $sender->method('isEnabled')->willReturn(true);
            $sender->method('send')->willReturnCallback(function (string $chatId, string $text): void {
                $this->sent[] = [$chatId, $text];
            });
        }

        $limiter = new RateLimiterFactory(
            ['id' => 'test', 'policy' => 'fixed_window', 'limit' => 3, 'interval' => '1 hour'],
            new InMemoryStorage(),
        );

        return new SendPasswordResetLinkHandler($repository, $sender, new NullLogger(), $limiter, new LocalizedSiteUrl('https://example.test/', new LocalePathPrefix(new SupportedLocales(['en_GB', 'uk_UA', 'ru_UA'], 'en_GB'))), $this->translator());
    }
}
