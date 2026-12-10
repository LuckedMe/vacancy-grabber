# Profile Page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A logged-in user can edit their name, email and Telegram settings at `/auth/profile`.

**Architecture:** `GET`/`PUT /api/profile` act on the current user through a query and a command handler in `Application/User`. A Twig page mounts a Vuetify form that calls them.

**Tech Stack:** Symfony 8.1, Messenger buses, Codeception API tests, Vue 3, Vuetify, Pinia.

**Spec:** `docs/superpowers/specs/2026-12-10-profile-page-design.md`

## Global Constraints

- No user ID in any profile URL or body: the user always comes from `#[CurrentUser] SecurityUser $user`.
- DDD layers: controllers and requests in `Presentation/User`, handlers and DTOs in `Application/User`, changes to a user only through `User` methods.
- JSON keys are snake_case. Validation errors are 422 with `errors.fields.<snake_case_name>` (throw `ValidationFailedException::fromArray([['path' => ..., 'message' => ...]])`).
- Messages are translation keys in `src/Presentation/User/Resources/translations/`.
- Not in scope: password change, Google Authenticator, roles, deleting the account.
- Do not commit: the user commits their own work. Leave changes in the working tree.
- Run tests with `docker compose exec -T php-fpm php -d pcov.enabled=0 -d memory_limit=-1 ./vendor/bin/codecept run api User`.

## Review Focus

1. Another user's Telegram username written differently (`@Name`, `https://t.me/name`, `name`) must be rejected.
2. Saving without changing email or username must work without a password and keep the chat linked.
3. Extra body fields (`id`, `roles`, `telegram_chat_id`, `telegram_phone`) must change nothing.
4. A wrong password on an email change must save nothing, including the other fields.
5. Blank or whitespace-only names and username must be stored as `null`.

---

### Task 1: Read the profile

**Files:**
- Create: `src/Application/User/DTO/ProfileDTO.php`
- Create: `src/Application/User/DTOFactory/ProfileDTOFactory.php`
- Create: `src/Application/User/Message/Query/GetProfileQuery.php`
- Create: `src/Application/User/MessageHandler/Query/GetProfileHandler.php`
- Create: `src/Presentation/User/Controller/Api/GetProfileController.php`
- Test: `tests/Suite/Api/User/ProfileCest.php`

**Interfaces:**
- Produces: `ProfileDTO(?string $firstName, ?string $lastName, string $email, ?string $telegramUsername, bool $telegramNotificationsEnabled, ?string $telegramPhone, bool $telegramChatLinked)`, serialization group `profile`.
- Produces: `ProfileDTOFactory::fromEntity(User $user): ProfileDTO`
- Produces: `GetProfileQuery(Uuid $userId)`; route `api.profile.get`, `GET /api/profile`, exposed to JS.

- [ ] **Step 1: Write the failing tests** (follow `tests/Suite/Api/Note/CollectionCest.php`; users via `UserFactory::createUser`, login via `$I->loginAsUser($email)`)

```php
public function getUnauthorizedFailed(ApiTester $I): void
{
    $I->assertJsonRequest(url: '/api/profile', method: 'GET', expectedCode: HttpCode::UNAUTHORIZED);
}

public function getReturnsOwnProfile(ApiTester $I): void
{
    UserFactory::createUser(['email' => 'other@example.com']);
    UserFactory::createUser([
        'email' => 'me@example.com', 'firstName' => 'Ann', 'lastName' => 'Lee',
        'telegramUsername' => 'ann_lee', 'telegramChatId' => '555',
    ]);
    $I->loginAsUser('me@example.com');
    $I->assertJsonRequest(url: '/api/profile', method: 'GET', expectedCode: HttpCode::OK);
    $I->seeResponseContainsJson([
        'first_name' => 'Ann', 'last_name' => 'Lee', 'email' => 'me@example.com',
        'telegram_username' => 'ann_lee', 'telegram_notifications_enabled' => false,
        'telegram_phone' => null, 'telegram_chat_linked' => true,
    ]);
    $I->dontSeeResponseContains('password');
    $I->dontSeeResponseContains('555');
}
```

- [ ] **Step 2: Run the tests.** Expected: FAIL, 404 for `/api/profile`.
- [ ] **Step 3: Implement the files above.** The controller follows `Presentation/Note/Controller/Api/PatchController.php`, including the OpenAPI attributes, with `ApiDocTag::AUTH`. Dispatch with `MessageBus::handleQuery`.
- [ ] **Step 4: Run the tests.** Expected: PASS.

### Task 2: Update the profile

**Files:**
- Create: `src/Presentation/User/ControllerRequest/Api/UpdateProfileRequest.php`
- Create: `src/Presentation/User/Controller/Api/UpdateProfileController.php`
- Create: `src/Application/User/Message/Command/UpdateProfileCommand.php`
- Create: `src/Application/User/MessageHandler/Command/UpdateProfileHandler.php`
- Create: `src/Domain/User/PasswordVerifier.php`
- Modify: `src/Infrastructure/Security/SymfonyPasswordHasher.php` (also implements `PasswordVerifier`)
- Modify: `src/Domain/User/Repository/UserRepository.php`, `src/Infrastructure/Doctrine/Repository/UserDoctrineRepository.php`
- Modify: `src/Presentation/User/Resources/translations/validators.en_GB.yaml`
- Test: `tests/Suite/Api/User/ProfileCest.php`

**Interfaces:**
- Consumes: `ProfileDTOFactory::fromEntity(User $user): ProfileDTO`
- Produces: `PasswordVerifier::verify(string $hashedPassword, string $plainPassword): bool`
- Produces: `UserRepository::findAllWithTelegramUsername(): array` (of `User`)
- Produces: `UpdateProfileCommand(Uuid $userId, ?string $firstName, ?string $lastName, string $email, ?string $telegramUsername, bool $telegramNotificationsEnabled, ?string $currentPassword)`, handled synchronously, returns `ProfileDTO`
- Produces: route `api.profile.update`, `PUT /api/profile`, body keys `first_name`, `last_name`, `email`, `telegram_username`, `telegram_notifications_enabled`, `current_password`

- [ ] **Step 1: Write the failing tests.** Each starts with a logged-in user `me@example.com` (password `password`, `telegramUsername` `ann_lee`, `telegramChatId` `555`) and a second user `other@example.com` with `telegramUsername` `bob`. A private helper `body(array $override = []): array` returns the user's current values merged with `$override`. "Reload" means reading the user from `UserFactory::repository()`.

| Test | Body override | Assertions |
|---|---|---|
| `updateUnauthorizedFailed` | no login | 401 |
| `updateNameSuccess` | `first_name: 'Anna'`, `telegram_notifications_enabled: true` | 200; both saved; chat id still `555` |
| `updateUnchangedKeepsChat` | none | 200; chat id `555`, no password needed |
| `updateBlankValuesBecomeNull` | `first_name: '  '`, `last_name: ''` | 200; both `null` |
| `updateIgnoresProtectedFields` | `roles: ['ROLE_ADMIN']`, `telegram_chat_id: '999'`, `telegram_phone: '+1'`, `id:` other user's id | 200; roles `['ROLE_USER']`, chat id `555`, phone `null`; other user unchanged |
| `updateEmailWithoutPasswordFailed` | `email: 'new@example.com'` | 422, `errors.fields.current_password` present; email unchanged |
| `updateEmailWrongPasswordFailed` | same, `current_password: 'wrong'`, `first_name: 'Anna'` | 422; email and first name unchanged |
| `updateEmailSuccess` | same, `current_password: 'password'` | 200; email saved |
| `updateEmailTakenFailed` | `email: 'other@example.com'`, correct password | 422, `errors.fields.email` |
| `updateEmailInvalidFailed` | `email: 'nope'` | 422, `errors.fields.email` |
| `updateTelegramUsernameTakenFailed` (data provider: `bob`, `@Bob`, `https://t.me/bob`) | `telegram_username` | 422, `errors.fields.telegram_username` |
| `updateTelegramUsernameUnlinksChat` | `telegram_username: 'ann_new'` | 200; chat id `null` |
| `updateTelegramUsernameClearedUnlinksChat` | `telegram_username: ''` | 200; username and chat id `null` |
| `updateTelegramUsernameSameAccountKeepsChat` | `telegram_username: '@Ann_Lee'` | 200; chat id `555` |

- [ ] **Step 2: Run the tests.** Expected: the new tests FAIL with 405.
- [ ] **Step 3: Implement the request.** `readonly class UpdateProfileRequest implements ControllerRequestInterface`; `TrimModifier` and `StripTagsModifier` on names and username; `email` has `NotBlank`, `Email`, `Length(max: 180)`; names and username `Length(max: 255)`; `current_password` is not trimmed.
- [ ] **Step 4: Implement the controller, command, verifier and repository method.**
- [ ] **Step 5: Implement the handler.** Order matters: run every check first, then change the entity, so a failure saves nothing.
  1. Email differs from the stored one (exact comparison): require `currentPassword` that passes `PasswordVerifier` (`PROFILE.CURRENT_PASSWORD_INVALID`, path `current_password`); reject if `findOneByIdentifier` returns a different user (`PROFILE.EMAIL_TAKEN`, path `email`).
  2. Compare Telegram usernames by `User::resolveTelegramUsername()`. If it changes to a non-null value that another user from `findAllWithTelegramUsername()` resolves to, reject (`PROFILE.TELEGRAM_USERNAME_TAKEN`, path `telegram_username`).
  3. Apply with `rename` (blank to `null`), `changeEmail`, `changeTelegramUsername`, `changeTelegramNotificationsEnabled`; if the resolved username changed, `changeTelegramChatId(null)`; `save`.
  4. If it changed to a non-null value, `handleCommand(new LinkTelegramUserCommand($user->getId()))`.
- [ ] **Step 6: Run the tests.** Expected: all PASS.

### Task 3: The page and menu link

**Files:**
- Create: `src/Presentation/User/Controller/Web/ProfileController.php`
- Create: `src/Presentation/User/Resources/templates/web/profile.html.twig`
- Modify: `src/Presentation/Shared/Twig/Navigation/UserNavigationExtension.php:15`
- Modify: `src/Presentation/User/Resources/translations/messages.en_GB.yaml`
- Create: `assets/js/page/profile-page/entry.point.ts`, `store.ts`, `component/ProfilePage.vue`
- Create: `assets/js/model/user/Profile.ts`, `assets/js/model-factory/user/ProfileFactory.ts`
- Test: `tests/Suite/Api/User/ProfilePageCest.php`

**Interfaces:**
- Consumes: routes `api.profile.get`, `api.profile.update` and their keys from Tasks 1 and 2.
- Produces: route `web.auth.profile`, `GET /auth/profile`, exposed; template `@user_templates/web/profile.html.twig` with `<profile-page></profile-page>`; webpack entry `js/page/profile-page`.

- [ ] **Step 1: Write the failing test**

```php
public function pageAnonymousRedirectsToLogin(ApiTester $I): void
{
    $I->stopFollowingRedirects();
    $I->sendGet('/auth/profile');
    $I->seeResponseCodeIs(HttpCode::FOUND);
    $I->seeHttpHeader('Location', '/auth/login');
}
```

- [ ] **Step 2: Run it.** Expected: FAIL, 404.
- [ ] **Step 3: Add the controller, template, `header_title` translation and menu route** (`'route' => 'web.auth.profile'`). Follow `Presentation/Note/Controller/Web/DefaultController.php` and `templates/web/login.html.twig`.
- [ ] **Step 4: Run it.** Expected: PASS. No `access_control` change is needed: `^/` already requires `ROLE_USER`.
- [ ] **Step 5: Add the model, factory and store.** `useProfilePageStore` with `loading`, `load()` (`HttpClient.get('api.profile.get')`) and `update(data)` (`HttpClient.put('api.profile.update', {}, data)`). Factory follows `ResumeSentDashboardInfoFactory.ts`.
- [ ] **Step 6: Build `ProfilePage.vue`** as laid out in the spec, following the form pattern in `vacancy-page/component/form/VacancyItemNoteForm.vue` (`processApiResponse`, `handleApiResponse`, `normalizeFormToRequest`, per-field `formRules`).
  - "Current password" shows only while the email differs from the loaded one.
  - Phone and chat status are read-only text; when no chat is linked, say to send `/start` to the bot.
  - After a successful save: if the email changed, set `window.location.href = RouteGenerator.generate('web.auth.logout', {}, true)`; otherwise reload the data and show "Profile saved".
- [ ] **Step 7: Verify.** `npx eslint assets/js/page/profile-page assets/js/model/user assets/js/model-factory/user` exits 0. The webpack watcher does not pick up a new entry file by itself: run `docker compose restart nodejs`, then confirm `public/assets/entrypoints.json` contains `js/page/profile-page`.
- [ ] **Step 8: Final check.** Run the User tests, then the whole `api` suite, and `docker compose exec -T php-fpm composer run lint`. Expected: tests PASS, no style errors in the new files.
