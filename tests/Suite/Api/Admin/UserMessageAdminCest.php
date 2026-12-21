<?php

declare(strict_types=1);

namespace App\Tests\Suite\Api\Admin;

use App\Domain\User\Entity\User;
use App\Domain\UserMessage\Entity\UserConversation;
use App\Domain\UserMessage\Entity\UserMessage;
use App\Domain\UserMessage\Entity\UserMessageStatus;
use App\Tests\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use App\Tests\Support\Fake\FakeTelegramSender;
use Codeception\Util\HttpCode;
use DateTimeImmutable;

use function array_column;
use function array_map;
use function preg_match;
use function preg_match_all;
use function random_int;
use function str_replace;
use function strip_tags;
use function trim;

/**
 * The admin pages are server-rendered; they run in the api suite because it shares the database of the kernel.
 */
class UserMessageAdminCest
{
    public function _before(ApiTester $I): void
    {
        FakeTelegramSender::reset();
    }

    public function oneRowForAUserWithSeveralMessages(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser();
        $this->conversation($I, $user, 'writer@example.com', ['First <b>question</b>', 'Second question', 'Third question']);
        $this->conversation($I, null, 'visitor@example.com', ['Visitor wrote']);

        $I->sendGet('/admin/user-conversation/list');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(1, substr_count($I->grabResponse(), 'writer@example.com'));
        $I->seeResponseContains('visitor@example.com');
        // the last message is shown, escaped
        $I->seeResponseContains('Third question');
        $I->dontSeeResponseContains('First <b>question</b>');
    }

    public function senderDataIsOneColumnOfTheConversationList(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'account@example.com']);
        $this->conversation($I, $user, 'writer@example.com', ['Hello']);
        $this->conversation($I, null, 'visitor@example.com', ['Hi']);

        $I->sendGet('/admin/user-conversation/list');

        preg_match_all('~<th[^>]*>(.*?)</th>~s', $I->grabResponse(), $matches);
        $headers = array_map(static fn (string $html): string => trim(strip_tags($html)), $matches[1]);
        $I->assertContains('Sender (user, name, email, Telegram)', $headers);

        foreach (['User', 'Name', 'Email', 'Telegram'] as $single) {
            $I->assertNotContains($single, $headers);
        }
        $I->seeResponseContains('Sender');
        $I->seeResponseContains('writer@example.com');
        $I->seeResponseContains('account@example.com');
        $I->seeResponseContains('visitor@example.com');
    }

    public function threadShowsBothDirections(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Please <b>help</b>']);

        $this->reply($I, $conversation, 'We are on it');

        $I->sendGet('/admin/user-conversation/' . $conversation->getId() . '/show');
        $I->seeResponseContains('Please &lt;b&gt;help&lt;/b&gt;');
        $I->seeResponseContains('No particular message');
        $I->seeResponseContains('We are on it');
        $I->seeResponseContains('From user');
        $I->seeResponseContains('To user');
    }

    public function userFilterShowsOnlyThatUsersConversation(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $owner = UserFactory::createUser();
        $this->conversation($I, $owner, 'mine@example.com', ['Mine']);
        $this->conversation($I, UserFactory::createUser(), 'other@example.com', ['Other']);
        $this->conversation($I, null, 'visitor@example.com', ['Visitor']);

        $I->sendGet('/admin/user-conversation/list', ['filter' => ['user' => ['value' => (string) $owner->getId()]]]);

        $I->seeResponseContains('mine@example.com');
        $I->dontSeeResponseContains('other@example.com');
        $I->dontSeeResponseContains('visitor@example.com');
    }

    public function flatListShowsEveryMessageOfBothDirections(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one', 'Question two']);
        $this->reply($I, $conversation, 'Answer one');
        $this->conversation($I, null, 'visitor@example.com', ['Visitor question']);

        $I->sendGet('/admin/user-message/list');

        foreach (['Question one', 'Question two', 'Answer one', 'Visitor question'] as $text) {
            $I->seeResponseContains($text);
        }
    }

    public function everyRowOfTheFlatListLinksToItsConversation(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one']);
        $this->reply($I, $conversation, 'Answer one');

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'writer@example.com']);
        $base   = '/admin/user-conversation/' . $stored->getId() . '/show';

        $I->sendGet('/admin/user-message/list');

        // the sender links to the thread, the text of each message to its place in the thread
        $I->seeResponseContains('href="' . $base . '"');

        foreach ($stored->getMessages() as $message) {
            $I->seeResponseContains('href="' . $base . '#message-' . $message->getId() . '"');
        }

        $I->sendGet($base);

        foreach ($stored->getMessages() as $message) {
            $I->seeResponseContains('id="message-' . $message->getId() . '"');
        }
    }

    public function conversationDirectionAndStatusShareOneColumn(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one']);
        $this->reply($I, $conversation, 'Answer one');

        $I->sendGet('/admin/user-message/list');

        preg_match_all('~<th[^>]*>(.*?)</th>~s', $I->grabResponse(), $matches);
        $headers = array_map(static fn (string $html): string => trim(strip_tags($html)), $matches[1]);

        $I->assertContains('Conversation, direction, status', $headers);

        foreach (['Conversation', 'Direction', 'Status'] as $single) {
            $I->assertNotContains($single, $headers);
        }
        // the labels of the row are in that one column
        $I->seeResponseContains('label-info');
        $I->seeResponseContains('label-default');
    }

    public function flatListFiltersByUser(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one']);
        $this->reply($I, $conversation, 'Answer one');
        $this->conversation($I, null, 'visitor@example.com', ['Visitor question']);

        $I->sendGet('/admin/user-message/list', ['filter' => ['conversation__user' => ['value' => (string) $user->getId()]]]);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('Answer one');
        $I->dontSeeResponseContains('Visitor question');
    }

    public function guestAndRegularUserCannotOpenTheList(ApiTester $I): void
    {
        $I->stopFollowingRedirects();
        $I->sendGet('/admin/user-conversation/list');
        $I->seeResponseCodeIsRedirection();

        UserFactory::createUser(['email' => 'regular@example.com']);
        $this->login($I, 'regular@example.com');
        $I->sendGet('/admin/user-conversation/list');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function replyWithoutAChosenMessageHasNoQuote(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777', 'telegramNotificationsEnabled' => false]);
        $conversation = $this->conversation($I, $user, 'mine@example.com', ['Old question', 'Latest question']);

        $this->reply($I, $conversation, 'We are on it');

        $I->seeResponseContains('The answer was sent');
        $I->assertSame(['777'], array_column(FakeTelegramSender::$sent, 'chatId'));
        $I->assertStringContainsString('We are on it', FakeTelegramSender::$sent[0]['text']);
        $I->assertSame("Message from support:\n\nWe are on it", FakeTelegramSender::$sent[0]['text']);

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'mine@example.com']);
        $I->assertSame(1, $stored->countOutgoing());
        $I->assertSame(UserMessageStatus::Sent, $stored->getMessages()[2]->getStatus());
        $I->assertNull($stored->getMessages()[2]->getReplyTo());
    }

    public function replyCanBeAboutAChosenMessage(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'mine@example.com', ['Old question', 'Latest question']);
        $oldId        = (string) $I->grabEntityFromRepository(UserConversation::class, ['email' => 'mine@example.com'])->getMessages()[0]->getId();

        $this->reply($I, $conversation, 'About the old one', $oldId);

        $I->assertSame("Reply to your message \"Old question\":\n\nAbout the old one", FakeTelegramSender::$sent[0]['text']);
        $I->assertStringNotContainsString('Latest question', FakeTelegramSender::$sent[0]['text']);
    }

    public function replyFormIsHiddenWithoutLinkedChat(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $visitor = $this->conversation($I, null, 'visitor@example.com', ['Hello']);
        $noChat  = $this->conversation($I, UserFactory::createUser(), 'nochat@example.com', ['Hello again']);

        $I->sendGet('/admin/user-conversation/' . $visitor->getId() . '/show');
        $I->dontSeeResponseContains('name="text"');
        $I->seeResponseContains('not a registered user');
        $I->seeResponseContains('visitor@example.com');

        $I->sendGet('/admin/user-conversation/' . $noChat->getId() . '/show');
        $I->dontSeeResponseContains('name="text"');
        $I->seeResponseContains('has not connected the Telegram bot');
    }

    public function replyWithoutLinkedChatIsRefusedAndNothingIsStored(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $noChat = $this->conversation($I, UserFactory::createUser(), 'nochat@example.com', ['Hello again']);

        // the form is not shown, so the token is taken from a conversation that has one
        $other = $this->conversation($I, UserFactory::createUser(['telegramChatId' => '5']), 'other@example.com', ['Other']);
        $I->sendGet('/admin/user-conversation/' . $other->getId() . '/show');
        $token = $this->token($I);

        $I->sendPost('/admin/user-conversation/' . $noChat->getId() . '/reply', ['text' => 'Hi', '_token' => $token]);

        $I->seeResponseContains('cannot be answered through Telegram');
        $I->assertSame([], FakeTelegramSender::$sent);
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'nochat@example.com']);
        $I->assertSame(0, $stored->countOutgoing());
    }

    public function telegramFailureShowsErrorAndStoresAFailedMessage(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user                     = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation             = $this->conversation($I, $user, 'mine@example.com', ['Please help']);
        FakeTelegramSender::$down = true;

        $this->reply($I, $conversation, 'We are on it');

        $I->seeResponseContains('The answer could not be sent');
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'mine@example.com']);
        $I->assertSame(UserMessageStatus::Failed, $stored->getMessages()[1]->getStatus());
        $I->assertSame([], FakeTelegramSender::$sent);
    }

    public function replyNeedsTheCsrfToken(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'mine@example.com', ['Please help']);

        $I->sendPost('/admin/user-conversation/' . $conversation->getId() . '/reply', ['text' => 'We are on it', '_token' => 'wrong']);

        $I->assertSame([], FakeTelegramSender::$sent);
    }

    public function userListLinksToTheConversationOfTheUser(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'writer@example.com']);
        $this->conversation($I, $user, 'writer@example.com', ['Hello', 'Hello again']);

        $I->sendGet('/admin/user-regular/list');

        $I->seeResponseContains('Conversation (2)');
    }

    public function deletingTheUserKeepsTheirConversation(ApiTester $I): void
    {
        $user = UserFactory::createUser(['email' => 'leaving@example.com']);
        $this->conversation($I, $user, 'mine@example.com', ['Still here']);

        $manager = $I->grabService('doctrine')->getManager();
        $manager->remove($manager->find(User::class, $user->getId()));
        $manager->flush();
        $manager->clear();

        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'mine@example.com']);
        $I->assertNull($stored->getUser());
        $I->assertSame('Still here', $stored->getMessages()[0]->getText());
    }

    public function usersListOffersToStartAConversationOnlyWhereItIsPossible(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $reachable = UserFactory::createUser(['email' => 'reachable@example.com', 'telegramChatId' => '777']);
        $noChat    = UserFactory::createUser(['email' => 'nochat@example.com']);
        $talking   = UserFactory::createUser(['email' => 'talking@example.com', 'telegramChatId' => '888']);
        $this->conversation($I, $talking, 'talking@example.com', ['Hello']);

        $I->sendGet('/admin/user-regular/list');

        // no nested form (the list is inside the batch form of Sonata): the button has its own formaction
        $I->seeResponseContains('formaction="/admin/user-conversation/start"');
        $I->dontSeeResponseContains('action="/admin/user-conversation/start"><');
        $I->seeResponseContains('name="user_id" value="' . $reachable->getId() . '"');
        $I->dontSeeResponseContains('name="user_id" value="' . $noChat->getId() . '"');
        $I->dontSeeResponseContains('name="user_id" value="' . $talking->getId() . '"');
        $I->seeResponseContains('Conversation (1)');
    }

    public function adminsListOffersItToo(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $colleague = UserFactory::createAdmin(['email' => 'colleague@example.com', 'telegramChatId' => '999']);

        $I->sendGet('/admin/user-admin/list');

        $I->seeResponseContains('name="user_id" value="' . $colleague->getId() . '"');
    }

    public function startOpensTheThreadOfAnEmptyConversation(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'reachable@example.com', 'firstName' => 'Rea', 'lastName' => 'Chable', 'telegramChatId' => '777']);

        // the redirect to the thread is followed
        $this->start($I, $user);

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContains('reachable@example.com');
        $I->seeResponseContains('name="text"');
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'reachable@example.com']);
        $I->assertSame([], $stored->getMessages());
        $I->assertSame('Rea Chable', $stored->getName());
        $I->assertSame((string) $user->getId(), (string) $stored->getUser()?->getId());

        // the first message of the admin is an answer in that conversation
        $this->reply($I, $stored, 'Hello from us');
        $I->seeResponseContains('The answer was sent');
        $I->assertSame(['777'], array_column(FakeTelegramSender::$sent, 'chatId'));
    }

    public function startingTwiceKeepsOneConversation(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'reachable@example.com', 'telegramChatId' => '777']);

        $this->start($I, $user);
        $this->start($I, $user);

        $I->assertCount(1, $I->grabEntitiesFromRepository(UserConversation::class, ['email' => 'reachable@example.com']));
    }

    public function startIsRefusedWithoutALinkedChat(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'nochat@example.com']);

        $this->start($I, $user, token: $this->usersListToken($I));

        $I->seeResponseContains('has not connected the Telegram bot');
        $I->dontSeeInRepository(UserConversation::class, ['email' => 'nochat@example.com']);
    }

    public function startNeedsTheCsrfTokenAndAnAdmin(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user = UserFactory::createUser(['email' => 'reachable@example.com', 'telegramChatId' => '777']);

        $this->start($I, $user, token: 'wrong');

        $I->dontSeeInRepository(UserConversation::class, ['email' => 'reachable@example.com']);

        $I->amGoingTo('start as a regular user');
        $token = $this->usersListToken($I);
        UserFactory::createUser(['email' => 'regular@example.com']);
        $this->login($I, 'regular@example.com');
        $I->stopFollowingRedirects();
        $this->start($I, $user, token: $token);

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->dontSeeInRepository(UserConversation::class, ['email' => 'reachable@example.com']);
    }

    public function aSingleMessageCanBeDeletedFromTheThread(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one', 'Question two']);
        $stored       = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'writer@example.com']);
        $second       = $stored->getMessages()[1];

        $I->sendGet('/admin/user-conversation/' . $stored->getId() . '/show');
        $I->seeResponseContains('href="/admin/user-message/' . $second->getId() . '/delete"');

        $this->confirmDelete($I, '/admin/user-message/' . $second->getId() . '/delete');

        $I->sendGet('/admin/user-conversation/' . $stored->getId() . '/show');
        $I->seeResponseContains('Question one');
        $I->dontSeeResponseContains('Question two');
        $I->seeInRepository(UserConversation::class, ['email' => 'writer@example.com']);
        $left = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'writer@example.com']);
        $I->assertCount(1, $left->getMessages());
        $I->assertEquals($left->getMessages()[0]->getCreatedAt()?->format('c'), $left->getLastMessageAt()?->format('c'));
    }

    public function deletingAMessageFromTheFlatListKeepsTheOthersAndTheirReplyLinks(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $user         = UserFactory::createUser(['telegramChatId' => '777']);
        $conversation = $this->conversation($I, $user, 'writer@example.com', ['Question one']);
        $this->reply($I, $conversation, 'Answer one', (string) $conversation->getMessages()[0]->getId());
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'writer@example.com']);

        $I->sendGet('/admin/user-message/list');
        $I->seeResponseContains('/admin/user-message/' . $stored->getMessages()[0]->getId() . '/delete');

        // the question the answer is about goes: the answer stays, without the link
        $this->confirmDelete($I, '/admin/user-message/' . $stored->getMessages()[0]->getId() . '/delete');

        $left = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'writer@example.com']);
        $I->assertCount(1, $left->getMessages());
        $I->assertSame('Answer one', $left->getMessages()[0]->getText());
        $I->assertNull($left->getMessages()[0]->getReplyTo());
    }

    public function aConversationCanBeDeletedWithItsMessages(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->conversation($I, null, 'gone@example.com', ['Bye', 'Bye again']);
        $this->conversation($I, null, 'stays@example.com', ['Still here']);
        $gone = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'gone@example.com']);

        $I->sendGet('/admin/user-conversation/list');
        $I->seeResponseContains('/admin/user-conversation/' . $gone->getId() . '/delete');

        $this->confirmDelete($I, '/admin/user-conversation/' . $gone->getId() . '/delete');

        $I->dontSeeInRepository(UserConversation::class, ['email' => 'gone@example.com']);
        $I->dontSeeInRepository(UserMessage::class, ['text' => 'Bye']);
        $I->dontSeeInRepository(UserMessage::class, ['text' => 'Bye again']);
        $I->seeInRepository(UserMessage::class, ['text' => 'Still here']);
    }

    public function deleteNeedsTheConfirmationToken(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->conversation($I, null, 'keep@example.com', ['Keep me']);
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'keep@example.com']);

        $I->sendPost('/admin/user-conversation/' . $stored->getId() . '/delete', ['_method' => 'DELETE', '_sonata_csrf_token' => 'wrong']);

        $I->seeInRepository(UserConversation::class, ['email' => 'keep@example.com']);
    }

    public function aRegularUserCannotDelete(ApiTester $I): void
    {
        $this->conversation($I, null, 'keep@example.com', ['Keep me']);
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'keep@example.com']);
        UserFactory::createUser(['email' => 'regular@example.com']);
        $this->login($I, 'regular@example.com');
        $I->stopFollowingRedirects();

        $I->sendGet('/admin/user-conversation/' . $stored->getId() . '/delete');

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->seeInRepository(UserConversation::class, ['email' => 'keep@example.com']);
    }

    public function listsOfferTheBatchDelete(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->conversation($I, null, 'a@example.com', ['One']);

        foreach (['/admin/user-conversation/list', '/admin/user-message/list'] as $list) {
            $I->sendGet($list);
            $I->seeResponseContains('name="all_elements"');
            $I->seeResponseContains('name="idx[]"');
            $I->seeResponseContains('value="delete"');
        }
    }

    public function selectedMessagesAreDeletedInOneGoAndTheirConversationsStayInOrder(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->conversation($I, null, 'batch@example.com', ['First', 'Second', 'Third']);
        $this->conversation($I, null, 'other@example.com', ['Untouched']);
        $stored = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'batch@example.com']);
        $ids    = [(string) $stored->getMessages()[1]->getId(), (string) $stored->getMessages()[2]->getId()];

        $this->batchDelete($I, '/admin/user-message/batch', $ids);

        $I->dontSeeInRepository(UserMessage::class, ['text' => 'Second']);
        $I->dontSeeInRepository(UserMessage::class, ['text' => 'Third']);
        $I->seeInRepository(UserMessage::class, ['text' => 'First']);
        $I->seeInRepository(UserMessage::class, ['text' => 'Untouched']);
        $left = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'batch@example.com']);
        $I->assertCount(1, $left->getMessages());
        $I->assertEquals($left->getMessages()[0]->getCreatedAt()?->format('c'), $left->getLastMessageAt()?->format('c'));
    }

    public function selectedConversationsAreDeletedInOneGo(ApiTester $I): void
    {
        $this->loginAsAdmin($I);
        $this->conversation($I, null, 'one@example.com', ['Hello one']);
        $this->conversation($I, null, 'two@example.com', ['Hello two']);
        $this->conversation($I, null, 'keep@example.com', ['Keep']);
        $one = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'one@example.com']);
        $two = $I->grabEntityFromRepository(UserConversation::class, ['email' => 'two@example.com']);

        $this->batchDelete($I, '/admin/user-conversation/batch', [(string) $one->getId(), (string) $two->getId()]);

        $I->dontSeeInRepository(UserConversation::class, ['email' => 'one@example.com']);
        $I->dontSeeInRepository(UserConversation::class, ['email' => 'two@example.com']);
        $I->dontSeeInRepository(UserMessage::class, ['text' => 'Hello one']);
        $I->seeInRepository(UserConversation::class, ['email' => 'keep@example.com']);
    }

    /**
     * @param list<string> $ids
     */
    private function batchDelete(ApiTester $I, string $url, array $ids): void
    {
        $list = str_replace('/batch', '/list', $url);
        $I->sendGet($list);
        $I->assertSame(1, preg_match('~name="_sonata_csrf_token" value="([^"]+)"~', $I->grabResponse(), $matches));
        $fields = ['action' => 'delete', 'idx' => $ids, 'all_elements' => '', '_sonata_csrf_token' => $matches[1]];

        // the first answer asks to confirm, the second one does it
        $I->sendPost($url, $fields);
        $I->sendPost($url, $fields + ['confirmation' => 'ok']);
    }

    /**
     * Sonata asks first (a page with the token), then deletes on the confirmation.
     */
    private function confirmDelete(ApiTester $I, string $url): void
    {
        $I->sendGet($url);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->assertSame(1, preg_match('~name="_sonata_csrf_token" value="([^"]+)"~', $I->grabResponse(), $matches));
        $I->sendPost($url, ['_method' => 'DELETE', '_sonata_csrf_token' => $matches[1]]);
    }

    private function start(ApiTester $I, User $user, ?string $token = null): void
    {
        $I->sendPost('/admin/user-conversation/start', ['user_id' => (string) $user->getId(), '_token' => $token ?? $this->usersListToken($I)]);
    }

    private function usersListToken(ApiTester $I): string
    {
        // the form, and with it the token, is on the list only for a user the bot can write to
        UserFactory::createAdmin(['email' => 'token-source-' . random_int(1000, 9999) . '@example.com', 'telegramChatId' => '1']);
        $I->sendGet('/admin/user-admin/list');

        return $this->token($I);
    }

    private function loginAsAdmin(ApiTester $I): void
    {
        UserFactory::createAdmin(['email' => 'admin@example.com']);

        $this->login($I, 'admin@example.com');
    }

    private function login(ApiTester $I, string $email): void
    {
        $I->haveHttpHeader('Content-Type', 'application/x-www-form-urlencoded');
        $I->sendPost('/admin/login-check', ['_username' => $email, '_password' => 'password']);
    }

    private function reply(ApiTester $I, UserConversation $conversation, string $text, string $about = ''): void
    {
        $I->sendGet('/admin/user-conversation/' . $conversation->getId() . '/show');
        $token = $this->token($I);

        // the redirect back to the page is followed: the response is the page with the flash message
        $I->sendPost('/admin/user-conversation/' . $conversation->getId() . '/reply', ['text' => $text, 'in_reply_to' => $about, '_token' => $token]);
    }

    private function token(ApiTester $I): string
    {
        preg_match('~name="_token" value="([^"]+)"~', $I->grabResponse(), $matches);

        return $matches[1] ?? '';
    }

    /**
     * @param list<string> $texts incoming messages, oldest first
     */
    private function conversation(ApiTester $I, ?User $user, string $email, array $texts): UserConversation
    {
        $conversation = UserConversation::open($user, 'Sender', $email, null);
        $minute       = 0;

        foreach ($texts as $text) {
            $conversation->receive($text, 'Sender', $email, null, new DateTimeImmutable('2026-12-21 10:00:00 +' . $minute++ . ' minutes'));
        }

        $I->haveInRepository($conversation);

        return $conversation;
    }
}
