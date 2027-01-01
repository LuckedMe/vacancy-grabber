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
use App\Presentation\User\Telegram\CommandDescriptionTranslator;
use App\Presentation\User\Telegram\ContactUsCommandController;
use App\Presentation\User\Telegram\GrabCommandController;
use App\Presentation\User\Telegram\SharePhoneCommandController;
use App\Presentation\User\Telegram\StartCommandController;
use App\Tests\Support\Traits\TranslatorTrait;
use Codeception\Test\Unit;
use Luzrain\TelegramBotApi\BotApi;
use Luzrain\TelegramBotApi\EventCallbackReturn;
use Luzrain\TelegramBotApi\Method;
use Luzrain\TelegramBotApi\Type;
use Luzrain\TelegramBotBundle\Attribute\OnCommand;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Uid\Uuid;

use function array_column;
use function array_fill;
use function array_map;
use function mb_strlen;
use function str_repeat;
use function substr_count;

/**
 * Every text the bot sends, word for word: the wording lives in translations/telegram.en_GB.yaml.
 */
final class TelegramBotTextsTest extends Unit
{
    use TranslatorTrait;

    private const string MENU     = 'Choose an action using the buttons below the input field:';
    private const string UNLINKED = 'This chat is not linked to an account yet. Press "Connect Telegram" on your profile page.';

    public function testStart(): void
    {
        $start = $this->start(null);

        $this->assertReply("To connect your account, press \"Connect Telegram\" on your profile page:\nhttps://example.com/auth/profile", $start($this->message('/start')));
        // the button that opens the profile page, in the language of the user (the default one for an unlinked chat)
        $markup = new ReflectionProperty($start($this->message('/start')), 'replyMarkup')->getValue($start($this->message('/start')));
        $this->assertInstanceOf(Type\InlineKeyboardMarkup::class, $markup);
        $this->assertSame('👤 Open profile', $markup->inlineKeyboard[0][0]->text);
        $this->assertSame('https://example.com/auth/profile', $markup->inlineKeyboard[0][0]->url);

        $this->assertReply("This link has expired or was already used. Press \"Connect Telegram\" on your profile page again:\nhttps://example.com/auth/profile", $start($this->message('/start'), 'code'));
        $expired = new ReflectionProperty($start($this->message('/start'), 'code'), 'replyMarkup')->getValue($start($this->message('/start'), 'code'));
        $this->assertInstanceOf(Type\InlineKeyboardMarkup::class, $expired);
        $this->assertSame('https://example.com/auth/profile', $expired->inlineKeyboard[0][0]->url);

        $this->assertReply("Your account is connected.\n\n" . self::MENU, $this->start($this->user(), linked: true)($this->message('/start'), 'code'));
        $this->assertReply(self::MENU, $this->start($this->user())($this->message('/start')));
    }

    public function testKeyboard(): void
    {
        $user = $this->user();

        $this->assertSame([['✉️ Contact Us', '🚫 Cancel']], $this->buttons($this->start(null)->buildKeyboard(null)));
        $this->assertSame([['🔍 Get Updates', '⚙️ Status'], ['🔴 Enable notifications', '📱 Share my phone'], ['✉️ Contact Us', '🚫 Cancel']], $this->buttons($this->start($user)->buildKeyboard($user)));

        $user->changeTelegramNotificationsEnabled(true);
        $user->changeTelegramPhone('380501112233');

        $this->assertSame([['🔍 Get Updates', '⚙️ Status'], ['🟢 Disable notifications', '📱 Update my phone'], ['✉️ Contact Us', '🚫 Cancel']], $this->buttons($this->start($user)->buildKeyboard($user)));
    }

    public function testPressedButtons(): void
    {
        $unlinked = $this->start(null);

        $this->assertReply(self::UNLINKED, $unlinked->pressed($this->message('⚙️ Status')));
        $this->assertReply(self::UNLINKED, $unlinked->pressed($this->message('🔴 Enable notifications')));
        $this->assertReply("To connect your account, press \"Connect Telegram\" on your profile page:\nhttps://example.com/auth/profile", $unlinked->pressed($this->message('▶️ Start')));

        $cancel = $unlinked->pressed($this->message('🚫 Cancel'));
        $this->assertReply('Menu closed. Press "Start" to open it again.', $cancel);
        $this->assertSame([['▶️ Start']], $this->buttons(new ReflectionProperty($cancel, 'replyMarkup')->getValue($cancel)));

        $user  = $this->user();
        $start = $this->start($user);

        $this->assertReply("Account: {$user}\nProfile: https://example.com/auth/profile\nNotifications about new vacancies: 🔴 disabled\nPhone: not shared (press \"Share my phone\" below)\n\nSources:\nnone yet, add them here: https://example.com/sources", $start->pressed($this->message('⚙️ Status')));
        $this->assertReply('🟢 Notifications Enabled.', $start->pressed($this->message('🔴 Enable notifications')));

        $user->changeTelegramPhone('380501112233');
        $this->assertReply("Account: {$user}\nProfile: https://example.com/auth/profile\nNotifications about new vacancies: 🟢 enabled\nPhone: 380501112233\n\nSources:\nnone yet, add them here: https://example.com/sources", $start->pressed($this->message('⚙️ Status')));
        $this->assertReply('🔴 Notifications Disabled.', $start->pressed($this->message('🟢 Disable notifications')));
    }

    public function testStatusListsOnlyTheSourcesThatCanBeGrabbed(): void
    {
        $user    = $this->user();
        $active  = Source::create($user, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/'), grabber: SourceGrabber::Dou);
        $stopped = Source::create($user, 'Djinni', Url::fromString('https://djinni.co/jobs/'), active: false, grabber: SourceGrabber::Djinni);
        $noUrl   = Source::create($user, 'No url', null, grabber: SourceGrabber::Dou);
        $manual  = Source::create($user, 'Manual', Url::fromString('https://example.com/jobs'));

        $reply = $this->start($user, sources: [$stopped, $active, $noUrl, $manual])->pressed($this->message('⚙️ Status'));

        $this->assertReply("Account: {$user}\nProfile: https://example.com/auth/profile\nNotifications about new vacancies: 🔴 disabled\nPhone: not shared (press \"Share my phone\" below)\n\nSources:\n🟢 Dou\nhttps://jobs.dou.ua/vacancies/", $reply);
        // the buttons under the message, all in one row
        $markup = new ReflectionProperty($reply, 'replyMarkup')->getValue($reply);
        $this->assertInstanceOf(Type\InlineKeyboardMarkup::class, $markup);
        $this->assertCount(1, $markup->inlineKeyboard);
        $this->assertSame([
            '💼 Vacancies' => 'https://example.com/vacancies',
            '🔗 Sources'   => 'https://example.com/sources',
            '📊 Dashboard' => 'https://example.com/dashboard',
        ], array_column(array_map(static fn (Type\InlineKeyboardButton $button): array => [$button->text, $button->url], $markup->inlineKeyboard[0]), 1, 0));
        // no preview card of the first address under the message
        $this->assertTrue(new ReflectionProperty($reply, 'linkPreviewOptions')->getValue($reply)->isDisabled);
    }

    public function testStatusSaysWhenNoSourceCanBeGrabbed(): void
    {
        $user   = $this->user();
        $manual = Source::create($user, 'Manual', null);

        $reply = $this->start($user, sources: [$manual])->pressed($this->message('⚙️ Status'));

        $this->assertStringEndsWith(
            "Sources:\nYou have no active sources to grab. \nAdd your own sources here: \nhttps://example.com/sources",
            new ReflectionProperty($reply, 'text')->getValue($reply),
        );
    }

    public function testALongListOfSourcesFitsInOneMessage(): void
    {
        $user   = $this->user();
        $source = Source::create($user, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/?search=' . str_repeat('a', 200)), grabber: SourceGrabber::Dou);
        $reply  = $this->start($user, sources: array_fill(0, 40, $source))->pressed($this->message('⚙️ Status'));
        $text   = new ReflectionProperty($reply, 'text')->getValue($reply);
        $listed = substr_count($text, '🟢 Dou');

        $this->assertLessThanOrEqual(4096, mb_strlen($text));
        $this->assertGreaterThan(0, $listed);
        $this->assertStringEndsWith('…and ' . (40 - $listed) . ' more: https://example.com/sources', $text);
    }

    public function testContact(): void
    {
        $this->assertReply('Please write to me in a private chat.', $this->sharePhone(null)->request($this->message('/share_phone', 'group')));
        $this->assertReply(self::UNLINKED, $this->sharePhone(null)->request($this->message('/share_phone')));
        $this->assertReply(self::UNLINKED, $this->sharePhone(null)->receive($this->shared('380501112233')));
        $this->assertReply('Please share your own phone number with the button.', $this->sharePhone(null)->receive($this->shared('380501112233', ownerId: 999)));

        $user    = $this->user();
        $contact = $this->sharePhone($user);

        $request = $contact->request($this->message('/share_phone'));
        $this->assertReply('Press the button below to share your phone number.', $request);
        $this->assertSame([['📱 Share my phone']], $this->buttons(new ReflectionProperty($request, 'replyMarkup')->getValue($request)));

        $this->assertReply("Thanks! Your phone number 380501112233 is saved.\nYour name is filled in from Telegram: Ann Lee.\n\n" . self::MENU, $contact->receive($this->shared('380501112233')));
        $this->assertReply("Your phone number 380501112233 is already saved, nothing changed.\n\n" . self::MENU, $contact->receive($this->shared('380501112233')));
        $this->assertReply("Done! Your phone number is updated: 380509998877 (was 380501112233).\n\n" . self::MENU, $contact->receive($this->shared('380509998877')));

        $request = $contact->request($this->message('/share_phone'));
        $this->assertReply('Your phone number is 380509998877. To change it, press the button below and share the new one.', $request);
        $this->assertSame([['📱 Update my phone']], $this->buttons(new ReflectionProperty($request, 'replyMarkup')->getValue($request)));
    }

    public function testContactUsButton(): void
    {
        $this->assertReply("Write to us with the form on the site:\nhttps://example.com/contact-us", $this->contactUs(null)->pressed($this->message('✉️ Contact Us')));

        $user = $this->user();
        $user->changeLocale('uk_UA');
        $this->assertReply("Write to us with the form on the site:\nhttps://example.com/uk-ua/contact-us", $this->contactUs($user)->pressed($this->message('✉️ Contact Us')));

        $this->assertInstanceOf(EventCallbackReturn::class, $this->contactUs($user)->pressed($this->message('hello')));
    }

    public function testTheLinkToTheSourcesIsInTheLanguageOfTheUser(): void
    {
        foreach (['uk_UA' => 'https://example.com/uk-ua/sources', 'ru_UA' => 'https://example.com/ru-ua/sources', 'en_GB' => 'https://example.com/sources'] as $locale => $link) {
            $user = $this->user();
            $user->changeLocale($locale);

            $reply = $this->grab($user, [])($this->message('/grab'));

            $this->assertInstanceOf(Method\SendMessage::class, $reply);
            $this->assertStringContainsString($link, new ReflectionProperty($reply, 'text')->getValue($reply), $locale);
        }
    }

    public function testGrab(): void
    {
        $source = $this->source();

        $this->assertReply('This chat is not linked to an account yet. Send /start first.', $this->grab(null, [])($this->message('/grab')));
        $this->assertReply("You have no active sources to grab. \nAdd your own sources here: \nhttps://example.com/sources", $this->grab($this->user(), [])($this->message('/grab')));
        $this->assertReply("🔍 We will report when the grab process is finished.\n\n🟢 Dou", $this->grab($this->user(), [$source])->pressed($this->message('🔍 Get Updates')));
        $this->assertReply('🔍 Grabbing started for 0 source(s), 1 could not be queued. We will report when the grab process is finished.', $this->grab($this->user(), [$source], fails: true)($this->message('/grab')));
    }

    public function testALongListOfStartedSourcesFitsInOneMessage(): void
    {
        $user   = $this->user();
        $source = Source::create($user, str_repeat('a', 200), Url::fromString('https://jobs.dou.ua/vacancies/'), grabber: SourceGrabber::Dou);
        new ReflectionProperty($source, 'id')->setValue($source, Uuid::v7());
        $reply  = $this->grab($user, array_fill(0, 40, $source))($this->message('/grab'));
        $text   = new ReflectionProperty($reply, 'text')->getValue($reply);
        $listed = substr_count($text, '🟢 ');

        $this->assertLessThanOrEqual(4096, mb_strlen($text));
        $this->assertGreaterThan(0, $listed);
        $this->assertStringEndsWith('…and ' . (40 - $listed) . ' more: https://example.com/sources', $text);
    }

    public function testTheBotSpeaksTheLanguageOfTheLinkedUser(): void
    {
        $ukrainian = $this->user();
        $ukrainian->changeLocale('uk_UA');

        $this->assertReply('UK menu', $this->start($ukrainian)($this->message('/start')));
        $this->assertSame([['UK get updates', '⚙️ Status'], ['🔴 Enable notifications', '📱 Share my phone'], ['✉️ Contact Us', '🚫 Cancel']], $this->buttons($this->start($ukrainian)->buildKeyboard($ukrainian)));
        $this->assertReply("UK grab started\n\n🟢 Dou", $this->grab($ukrainian, [$this->source()])->pressed($this->message('UK get updates')));

        // a chat that is not linked, or not yet, is answered in the default language
        $this->assertReply("To connect your account, press \"Connect Telegram\" on your profile page:\nhttps://example.com/auth/profile", $this->start(null)($this->message('/start')));
    }

    public function testAKeyboardSentBeforeALanguageChangeStillWorks(): void
    {
        $user = $this->user();
        $user->changeLocale('uk_UA');

        // the buttons on the screen are English, the user reads Ukrainian now
        $this->assertReply('UK menu', $this->start($user)->pressed($this->message('▶️ Start')));
        $this->assertReply('UK menu', $this->start($user)->pressed($this->message('UK start')));
        $this->assertReply("UK grab started\n\n🟢 Dou", $this->grab($user, [$this->source()])->pressed($this->message('🔍 Get Updates')));

        // text that is no button is not taken for one
        $this->assertInstanceOf(EventCallbackReturn::class, $this->start($user)->pressed($this->message('hello')));
    }

    public function testEveryCommandDescriptionIsTranslated(): void
    {
        $translate    = new CommandDescriptionTranslator($this->translator());
        $descriptions = [];

        foreach ([StartCommandController::class, GrabCommandController::class, SharePhoneCommandController::class] as $controller) {
            foreach (new ReflectionClass($controller)->getMethods() as $method) {
                foreach ($method->getAttributes(OnCommand::class) as $attribute) {
                    $command                         = $attribute->newInstance();
                    $descriptions[$command->command] = $translate($command->description);
                }
            }
        }

        $this->assertSame([
            '/start'       => 'Start communications with the Vacancy Grabber bot',
            '/grab'        => 'Get Updates',
            '/share_phone' => 'Share your phone number',
        ], $descriptions);
    }

    /**
     * @param list<Source> $sources
     */
    private function start(?User $user, bool $linked = false, array $sources = []): StartCommandController
    {
        $sourceRepository = $this->createStub(SourceRepository::class);
        $sourceRepository->method('findAllSortByName')->willReturn($sources);

        $messageBus = $this->createStub(MessageBus::class);
        $messageBus->method('handleCommand')->willReturn($linked);

        $controller         = new StartCommandController($this->users($user), $this->botApi(), $messageBus, new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix($this->supportedLocales())), $this->translator(), $this->supportedLocales(), $sourceRepository);
        $controller->chatId = 1;

        return $controller;
    }

    private function contactUs(?User $user): ContactUsCommandController
    {
        $controller = new ContactUsCommandController(
            $this->users($user),
            $this->botApi(),
            new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix($this->supportedLocales())),
            $this->translator(),
            $this->supportedLocales(),
        );
        $controller->chatId = 1;

        return $controller;
    }

    private function sharePhone(?User $user): SharePhoneCommandController
    {
        $controller         = new SharePhoneCommandController($this->users($user), $this->start($user), $this->translator(), $this->supportedLocales());
        $controller->chatId = 1;

        return $controller;
    }

    /**
     * @param list<Source> $sources
     */
    private function grab(?User $user, array $sources, bool $fails = false): GrabCommandController
    {
        $sourceRepository = $this->createStub(SourceRepository::class);
        $sourceRepository->method('findAllSortByName')->willReturn($sources);

        $messageBus = $this->createStub(MessageBus::class);
        $messageBus->method('handleCommand')->willReturnCallback(static fn (): null => $fails ? throw new RuntimeException() : null);

        $controller = new GrabCommandController(
            $this->users($user),
            $sourceRepository,
            $messageBus,
            $this->botApi(),
            new LocalizedSiteUrl('https://example.com/', new LocalePathPrefix($this->supportedLocales())),
            new RateLimiterFactory(['id' => 'grab', 'policy' => 'fixed_window', 'limit' => 2, 'interval' => '15 minutes'], new InMemoryStorage()),
            $this->translator(),
            $this->supportedLocales(),
        );
        $controller->chatId = 1;

        return $controller;
    }

    private function source(): Source
    {
        $source = Source::create(null, 'Dou', Url::fromString('https://jobs.dou.ua/vacancies/'), grabber: SourceGrabber::Dou);
        new ReflectionProperty($source, 'id')->setValue($source, Uuid::v7());

        return $source;
    }

    private function user(): User
    {
        $user = new User();
        new ReflectionProperty($user, 'id')->setValue($user, Uuid::v7());

        return $user;
    }

    private function users(?User $user): UserRepository
    {
        $users = $this->createStub(UserRepository::class);
        $users->method('findOneByTelegramChatId')->willReturn($user);

        return $users;
    }

    private function botApi(): BotApi
    {
        $http = new Psr18Client(new MockHttpClient(static fn (): MockResponse => new MockResponse('{"ok":true,"result":true}')));

        return new BotApi($http, $http, $http, 'token');
    }

    private function message(string $text, string $chatType = 'private'): Type\Message
    {
        return Type\Message::fromArray(['message_id' => 1, 'date' => 0, 'chat' => ['id' => 1, 'type' => $chatType], 'from' => ['id' => 1, 'is_bot' => false, 'first_name' => 'Ann'], 'text' => $text]);
    }

    private function shared(string $phone, int $ownerId = 1): Type\Message
    {
        return Type\Message::fromArray(['message_id' => 1, 'date' => 0, 'chat' => ['id' => 1, 'type' => 'private'], 'from' => ['id' => 1, 'is_bot' => false, 'first_name' => 'Ann'], 'contact' => ['phone_number' => $phone, 'first_name' => 'Ann', 'last_name' => 'Lee', 'user_id' => $ownerId]]);
    }

    private function assertReply(string $expected, mixed $reply): void
    {
        $this->assertInstanceOf(Method\SendMessage::class, $reply);
        $this->assertSame($expected, new ReflectionProperty($reply, 'text')->getValue($reply));
    }

    /**
     * @return list<list<string>> the button labels row by row
     */
    private function buttons(Type\ReplyKeyboardMarkup $markup): array
    {
        return array_map(
            static fn (array $row): array => array_map(static fn (Type\KeyboardButton $button): string => $button->text, $row),
            new ReflectionProperty($markup, 'keyboard')->getValue($markup),
        );
    }
}
