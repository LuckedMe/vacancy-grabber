# User messages Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Store Contact Us messages in the database, link them to users, list them in the admin area and answer them through the app's Telegram bot.

**Architecture:** A new `UserMessage` module in the four DDD layers (Domain entities and repository port, Application reply command/handler, Doctrine XML mapping and repository, Sonata admin). `SendContactMessageHandler` saves the message first; the admin reply is a command over the `MessageBus`.

**Tech Stack:** Symfony 8.2, PHP 8.4, Doctrine ORM (XML mapping), Sonata Admin, Messenger, Codeception 5. Everything runs in Docker (`docker compose exec -T php-fpm ...`).

**Spec:** `docs/superpowers/specs/2026-12-21-user-messages-design.md`

> **Step 2 (same day):** the message + replies model below was reshaped into one conversation per user with messages in both directions, see "Step 2" in the spec. `UserMessageReply`, `ReplyToUserMessageHandler` and the single-message admin described here no longer exist.

## Global Constraints

- Domain is framework-free except `Symfony\Component\Uid\Uuid`; no Doctrine attributes, mapping in `src/Infrastructure/Doctrine/Mapping/UserMessage.Entity.UserMessage.orm.xml` and `UserMessageReply.Entity.UserMessageReply.orm.xml`.
- Handlers implement `CommandHandlerInterface`; controllers and admin actions use `App\Application\Shared\Bus\MessageBus`, never Symfony's bus.
- Business errors: `App\Application\Exception\Validation\ValidationFailedException`.
- Migrations only via `doctrine:migrations:diff`, formatted with `/fix-migrations`, then `make migrate`; never `schema:update`.
- Tests: Codeception (`*Test` unit, `*Cest` api/web), Telegram only through `tests/Support/Fake/FakeTelegramSender`.
- Texts in all `LOCALES` (`en_GB`, `uk_UA`, `ru_UA`); admin texts in `admin-messages.<locale>.yaml`, bot texts in `translations/telegram.<locale>.yaml`.
- Registration and profile are not changed.
- Commit only when the user asks.

## Review Focus

- Visitor sends the form with a **valid JWT of a deactivated/deleted user**: message stored with `user = null`, no 500.
- Captcha fails or the limiter rejects: **nothing is stored**.
- Telegram send to admins fails: message **stays stored**, `deliveredToAdmins = false`, visitor still gets the 422.
- Reply to a message whose user has **no linked chat** or whose message has **no user**: nothing is sent, admin sees the reason, no `sent` reply row.
- Telegram rejects the reply (`RuntimeException`): a `failed` reply row with the error is stored, admin sees an error flash, no 500.
- Deleting a user keeps their messages (`user_id` becomes null) and removes nothing else.
- A message text with `<`/`&` characters is shown escaped in admin and sent as plain text to Telegram.

---

### Task 1: Domain, mapping, repository, migration

**Files:**
- Create: `src/Domain/UserMessage/Entity/UserMessage.php`, `src/Domain/UserMessage/Entity/UserMessageReply.php`, `src/Domain/UserMessage/Entity/UserMessageReplyStatus.php`
- Create: `src/Domain/UserMessage/Repository/UserMessageRepository.php` (no criteria class: Sonata queries the entity directly)
- Create: `src/Infrastructure/Doctrine/Mapping/UserMessage.Entity.UserMessage.orm.xml`, `...UserMessageReply.orm.xml`
- Create: `src/Infrastructure/Doctrine/Repository/UserMessageDoctrineRepository.php`
- Modify: `src/Domain/User/Entity/User.php` (inverse `messages` collection), `src/Infrastructure/Doctrine/Mapping/User.Entity.User.orm.xml` (`one-to-many` to `UserMessage`, `mapped-by="user"`)
- Create: `migrations/Version<timestamp>.php` (generated)
- Test: `tests/Suite/Unit/Domain/UserMessage/UserMessageTest.php`

**Interfaces:**
- Produces:
  - `UserMessage::submit(?User $user, string $name, string $email, string $message, ?string $telegramUsername): self` (`deliveredToAdmins` starts `false`)
  - `UserMessage::markDelivered(): void`, getters `getUser(): ?User`, `getName()`, `getEmail()`, `getMessage()`, `getTelegramUsername()`, `isDeliveredToAdmins(): bool`, `getReplies(): list<UserMessageReply>`
  - `UserMessage::canBeAnswered(): bool` (true when `user !== null` and its `getTelegramChatId() !== null`)
  - `UserMessage::reply(?User $admin, string $text): UserMessageReply` (status `Sent`), `UserMessage::failedReply(?User $admin, string $text, string $error): UserMessageReply`
  - `enum UserMessageReplyStatus: string { case Sent = 'sent'; case Failed = 'failed'; }`
  - `interface UserMessageRepository { save(UserMessage): void; findOneById(Uuid): ?UserMessage; countByUserId(Uuid): int; }` (use the `FindOneById` port and `SaveRepositoryTrait`/`FindOneByIdTrait` like `NoteDoctrineRepository`)

- [ ] **Step 1: Write the failing test** `UserMessageTest` (unit, `Codeception\Test\Unit`): `submitStartsUndelivered`, `canBeAnsweredNeedsUserWithChat` (no user: false; user without chat: false; user after `changeTelegramChatId('1')`: true), `replyAddsToHistory` (`reply()` then `getReplies()` has one `Sent` item; `failedReply()` stores the error).
- [ ] **Step 2: Run** `docker compose exec -T php-fpm ./vendor/bin/codecept run unit Domain/UserMessage/UserMessageTest.php`. Expected: FAIL, class not found.
- [ ] **Step 3: Implement the entities and enum** as in Interfaces; both extend `AbstractEntity`; `replies` is a `Doctrine\Common\Collections\Collection`, handled as `Company::notes` is (follow that class).
- [ ] **Step 4: Run the test.** Expected: PASS.
- [ ] **Step 5: Write the XML mappings** following `Note.Entity.Note.orm.xml`: `user_messages` (indexes `fk_user_id`, `idx_created_at`, `idx_delivered_to_admins`; `user` many-to-one `ON DELETE SET NULL`; `replies` one-to-many `mapped-by="message"`, cascade persist, `order-by createdAt ASC`), `user_message_replies` (`message` many-to-one `ON DELETE CASCADE`, `admin` many-to-one `SET NULL`, `status` string length 10 enum-mapped). Add `messages` one-to-many to the `User` mapping and a `getMessages()` getter on `User`.
- [ ] **Step 6: Implement `UserMessageDoctrineRepository`** (`ServiceEntityRepository`, traits as in `NoteDoctrineRepository`) and the port; autoconfiguration registers it, run `docker compose exec -T php-fpm php bin/console lint:container`.
- [ ] **Step 7: Generate the migration**: `docker compose exec -T php-fpm php bin/console doctrine:migrations:diff`, format with `/fix-migrations`, then `make migrate`. Expected: both databases migrate; `doctrine:schema:validate` reports mapping OK.
- [ ] **Step 8: Run** `bash .claude/skills/ddd-structure/scripts/check.sh`. Expected: exit 0.

### Task 2: Contact Us stores the message

**Files:**
- Modify: `src/Application/User/Message/Command/SendContactMessageCommand.php` (add `public ?Uuid $userId = null` last)
- Modify: `src/Application/User/Message/Command/PostContactCommand.php` (no change needed unless tracing; skip)
- Modify: `src/Application/User/MessageHandler/Command/SendContactMessageHandler.php`
- Modify: `src/Presentation/Shared/Controller/Api/Cms/ContactUsController.php`
- Test: `tests/Suite/Unit/Application/User/SendContactMessageHandlerTest.php`, `tests/Suite/Api/User/ContactUsCest.php`

**Interfaces:**
- Consumes: `UserMessage::submit`, `markDelivered`, `UserMessageRepository::save`, `UserRepository::findOneById(Uuid)`.
- Produces: handler constructor gains `UserMessageRepository $userMessageRepository`; behaviour: captcha → limiter → `submit` + `save` → Telegram `send()` → `markDelivered` + `save` when delivered → `PostContactCommand` (only if delivered, as today) → else the existing `NOT_SENT` failure.

- [ ] **Step 1: Write failing unit tests** in `SendContactMessageHandlerTest` (follow its existing setup): `storesMessageBeforeSending` (user found by `userId` is attached; row saved with `deliveredToAdmins=false` before the sender is called), `marksDeliveredWhenAnAdminGotIt`, `keepsMessageWhenNobodyGotIt` (saved, `deliveredToAdmins` false, `ValidationFailedException` thrown), `storesNothingWhenCaptchaFails`, `storesNothingWhenLimited`, `unknownUserIdStoresNullUser`.
- [ ] **Step 2: Run** `... codecept run unit Application/User/SendContactMessageHandlerTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the handler change per Interfaces: `$user = $command->userId !== null ? $this->userRepository->findOneById($command->userId) : null;` (a missing user gives null).
- [ ] **Step 4: Controller:** add `#[CurrentUser] ?User $user = null` to `__invoke` and pass `userId: $user?->getId()`. The `api` firewall is stateless JWT, so the route stays `PUBLIC_ACCESS` and the user is filled when a valid Bearer token is sent.
- [ ] **Step 5: Write failing API tests** in `ContactUsCest` (random `REMOTE_ADDR` as in `_before`): `anonymousMessageIsStoredWithoutUser` (assert with `$I->seeInRepository`/`grabEntityFromRepository` for `UserMessage`, `user` null), `loggedInMessageIsLinkedToUser` (send the JWT the other Cests use), `failedDeliveryKeepsTheMessage` (fake sender without admins: 422 and the row exists with `deliveredToAdmins` false).
- [ ] **Step 6: Run** `docker compose exec -T php-fpm ./vendor/bin/codecept run api User/ContactUsCest` and the unit file. Expected: PASS.

### Task 3: Reply command and handler

**Files:**
- Create: `src/Application/UserMessage/Message/Command/ReplyToUserMessageCommand.php`, `src/Application/UserMessage/MessageHandler/Command/ReplyToUserMessageHandler.php`
- Modify: `translations/telegram.en_GB.yaml`, `.uk_UA.yaml`, `.ru_UA.yaml` (key `USER_MESSAGE.REPLY` with `%reply%` and `%original%`)
- Modify: `tests/Support/Fake/FakeTelegramSender.php` only if it cannot yet be told to throw (check its API first)
- Test: `tests/Suite/Unit/Application/UserMessage/ReplyToUserMessageHandlerTest.php`

**Interfaces:**
- Produces: `final readonly class ReplyToUserMessageCommand { __construct(public Uuid $messageId, public ?Uuid $adminId, public string $text) }`; the handler returns nothing and throws `ValidationFailedException` (path `text`) when the message is missing, cannot be answered, or Telegram fails (after storing the `failed` reply).
- Consumes: `UserMessageRepository`, `UserRepository::findOneById` for the admin, `TelegramSender::send(string $chatId, string $text)`, `TranslatorInterface` with the **user's** `getLocale()`, domain `telegram`.

- [ ] **Step 1: Write failing tests**: `sendsToTheLinkedChatAndStoresSentReply` (sender got `chatId` and a text containing the reply and the quoted first line of the original, even with `telegramNotificationsEnabled = false`), `refusesAMessageWithoutUser`, `refusesAUserWithoutChat` (neither sends nor stores a reply), `storesFailedReplyWhenTelegramThrows` (`failedReply` with the error, then `ValidationFailedException`), `rejectsBlankText`.
- [ ] **Step 2: Run** the test file. Expected: FAIL.
- [ ] **Step 3: Implement** the handler (plain text, no markup; reply text trimmed, max 3500 enforced by the admin form; save through `UserMessageRepository::save`). Add the three translations.
- [ ] **Step 4: Run** the test file and `docker compose exec -T php-fpm ./vendor/bin/codecept run unit`. Expected: PASS.

### Task 4: Admin list, filters, per-user view

**Files:**
- Create: `src/Presentation/UserMessage/Admin/UserMessageAdmin.php`, `src/Presentation/UserMessage/Controller/Admin/UserMessageAdminCrudController.php`
- Create: `src/Presentation/UserMessage/Resources/config/{admin,translation,twig,services}.yaml`, `Resources/translations/admin-messages.{en_GB,uk_UA,ru_UA}.yaml`, `Resources/templates/admin/CRUD/list__message.html.twig`
- Modify: `src/Presentation/User/Admin/AbstractUserAdmin.php` (a "Messages" list action/link and count) plus its translations
- Test: `tests/Suite/Web/AdminUserMessageCest.php`

**Interfaces:**
- Consumes: the `NoteAdmin` pattern (`AbstractAdmin`, `ConfigureAdminFullTrait`, `ConfigureListFieldUserTrait`, `ConfigureFilterAutocompleteUserTrait`); copy the three `Resources/config` files from `src/Presentation/Note/Resources/config` renaming `note` to `user_message`, twig namespace `user_message_templates`, menu label `MENU.USER_MESSAGE`.
- Produces: admin code `admin.user_message`, routes `list` and `show` only (override `configureRoutes` to remove `create`, `edit`, `delete`, `batch`); user filter query parameter `filter[user][value]`.

- [ ] **Step 1: Write failing web tests** (admin login as in existing admin tests, if none exist copy the login helper from the Acceptance/Web suites): `adminSeesAllMessages`, `userFilterShowsOnlyThatUsersMessages`, `anonymousAndRegularUsersCannotOpenTheList` (redirect to login / 403), `messageTextIsEscaped` (a stored `<b>x</b>` appears as `&lt;b&gt;x&lt;/b&gt;`).
- [ ] **Step 2: Run** `docker compose exec -T php-fpm ./vendor/bin/codecept run web AdminUserMessageCest`. Expected: FAIL.
- [ ] **Step 3: Implement the admin** list fields (created at, user, name, email, telegram username, excerpt via the template, delivered, replies count), filters (user, email, `deliveredToAdmins`, created-at range), default sort `createdAt DESC`.
- [ ] **Step 4: User screens:** add a link "Messages (N)" opening `admin.user_message` list with the user filter set to that user (use `$this->getConfigurationPool()->getAdminByAdminCode(...)->generateUrl('list', ['filter' => ...])`).
- [ ] **Step 5: Run** the Cest, `bin/console lint:container`, `bin/console lint:twig src/Presentation/UserMessage`. Expected: PASS.

### Task 5: Show page and reply action

**Files:**
- Create: `src/Presentation/UserMessage/Resources/templates/admin/CRUD/show.html.twig`
- Modify: `UserMessageAdmin.php` (`configureShowFields`, a custom `reply` route), `UserMessageAdminCrudController.php` (`replyAction`), admin translations
- Create: `src/Presentation/UserMessage/Admin/ReplyFormType.php` (one textarea `text`, `NotBlank`, `Length(max: 4000)`)
- Test: `tests/Suite/Web/AdminUserMessageCest.php`

**Interfaces:**
- Consumes: `ReplyToUserMessageCommand`, `MessageBus::handleCommand`, `UserMessage::canBeAnswered()`, `getReplies()`.
- Produces: route `admin.user_message.reply` (POST, CSRF protected); `ValidationFailedException` is shown as an error flash, success as a success flash, both redirect back to `show`.

- [ ] **Step 1: Write failing web tests**: `showPageListsReplyHistory`, `replyIsSentThroughTheBot` (user with chat; `FakeTelegramSender` holds the message; a `Sent` row exists), `replyFormIsHiddenWithoutLinkedChat` (page shows the reason, the email and the Telegram username, no form), `telegramFailureShowsErrorAndStoresFailedReply`, `replyRequiresAdmin`.
- [ ] **Step 2: Run** the Cest. Expected: FAIL.
- [ ] **Step 3: Implement** the show page (full message, sender data, replies table with status and error, form or reason), the reply route, and `replyAction` calling the bus with `adminId` from the current user.
- [ ] **Step 4: Run** `docker compose exec -T php-fpm ./vendor/bin/codecept run web AdminUserMessageCest`. Expected: PASS.
- [ ] **Step 5: Translations:** run `/fix-translations` for the new admin keys and `USER_MESSAGE.REPLY`; expected: no missing keys.

### Task 6: Docs and final checks

**Files:**
- Modify: `docs/superpowers/specs/2026-12-10-contact-us-page-design.md` (non-goals and a History line pointing to the new design), `README.md` (admin section: "User messages"), `docs/cms-pages/` only if a page says messages are not stored (`/fix-cms-pages`)

- [ ] **Step 1:** Update the docs as listed.
- [ ] **Step 2:** Run `make lint`, `bash .claude/skills/ddd-structure/scripts/check.sh`, `docker compose exec -T php-fpm ./vendor/bin/codecept run unit`, `run api`, `run web`. Expected: all green.
- [ ] **Step 3:** Manual check from the plan's Verification: submit `/contact-us` logged out and logged in, open the admin list, filter by user, reply to a user with a linked chat; look for errors in `var/log/dev/dev.log`.
