# Contact us page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A public contact form, protected by Turnstile, that sends the message to all admins and supervisors in Telegram and keeps a copy in the CMS.

**Architecture:** A CMS page embeds a Vue form component; the form posts to a public API controller in `Presentation/Shared`, which dispatches a synchronous command handler (Telegram) that queues a second command (CMS copy). Nothing is stored in the app's database.

**Tech Stack:** Symfony 8.1, Messenger command bus, Vue 3 / Vuetify / Pinia, Codeception, lucked-me CMS client bundle.

**Spec:** `docs/superpowers/specs/2026-12-10-contact-us-page-design.md`

**Status (2026-12-12):** Tasks 1, 2 and 4 are done; unit (59 tests) and api (102 tests) suites pass. Lint passes. Open: the frontend build fails with project-wide TypeScript errors, and the browser check was not run.

## Global Constraints

- Routes: page = CMS page `web.cms` with slug `contact-us`; `POST /api/cms/contact-us` = `api.cms.contact_us`. Both public (`^/api/cms` access rule).
- Required: `name` (max 100), `email` (valid, max 180), `message` (max 2000), `captcha_token`. Optional: `telegram_username`.
- Rate limits: 15 messages per hour per IP after the CAPTCHA (limiter `contact_us`, 422); every request, 30 per hour per IP by default (limiter `contact_us_request`, env `RATE_LIMIT_CONTACT_US_*`, 429).
- Telegram text, plain: `Contact us message\nFrom: <name> <<email>>\n[Telegram: @<username>\n]\n<message>`.
- Telegram is sent during the request. Success when at least one recipient got it, else HTTP 422. Each failed send is logged. The CMS copy goes through the async queue and is retried on error.
- No commit unless the user asks.

## Review Focus

- A message containing `<`, `>` or line breaks arrives unchanged (not stripped as HTML).
- Whitespace-only fields are refused as blank.
- A logged-in visitor can use the page and sees name, email and Telegram username prefilled (read from the `data-user-*` attributes).
- After an error the typed text stays and the captcha can be solved again.

---

### Task 1: Send the message (handler)

**Files:**
- Create: `src/Application/User/Message/Command/SendContactMessageCommand.php`, `src/Application/User/Message/Command/PostContactCommand.php`
- Create: `src/Application/User/MessageHandler/Command/SendContactMessageHandler.php`, `src/Application/User/MessageHandler/Command/PostContactHandler.php`
- Modify: `config/packages/rate_limiter.yaml`, `src/Presentation/User/Resources/translations/validators.en_GB.yaml`
- Test: `tests/Suite/Unit/Application/User/SendContactMessageHandlerTest.php`, `tests/Suite/Unit/Application/User/PostContactHandlerTest.php`

**Interfaces:**
- Produces: `SendContactMessageCommand(name, email, message, captchaToken, ip, telegramUsername)`; `PostContactCommand(name, email, message, telegramUsername)` (async); translation keys `CONTACT.CAPTCHA_FAILED`, `CONTACT.TOO_MANY`, `CONTACT.NOT_SENT`, `CONTACT.TELEGRAM_USERNAME_INVALID`.

- [x] Write failing tests: `testEveryRecipientGetsTheMessageAsTyped`, `testTheContactIsQueuedForTheCms`, `testTelegramUsernameIsShownAsAMention`, `testOneFailingChatStillSucceeds`, `testNobodyReachedFails`, `testBotOffFails`, `testNoRecipientsFails`, `testCaptchaFailureSendsNothing`; `PostContactHandlerTest`: `testTheContactIsPostedToTheCms`, `testACmsErrorIsThrownSoTheMessageIsRetried`.
- [x] Implement the handler: captcha, then limiter, then send to `UserRepository::findAllAdminsWithTelegramChat()` through `TelegramSender`; errors on path `captcha_token` like `RegisterUserHandler::fail`; after a successful send dispatch `PostContactCommand` with `dispatchAfterCurrentBus`.
- [x] Implement `PostContactHandler`: post to the CMS contacts API with `throwException: true` so the worker retries.
- [x] Run `docker compose exec -T php-fpm ./vendor/bin/codecept run unit`. Expected: PASS (59 tests on 2026-12-12).

### Task 2: API route

**Files:**
- Create: `src/Presentation/Shared/ControllerRequest/ContactUsRequest.php`, `src/Presentation/Shared/Controller/Api/Cms/ContactUsController.php`
- Modify: `config/packages/security.yaml` (public `^/api/cms` before `^/api`)
- Test: `tests/Suite/Api/User/ContactUsCest.php`, `tests/Support/Fake/FakeCmsHttpClient.php`

**Interfaces:**
- Consumes: `SendContactMessageCommand`.
- Produces: JSON body `{name, email, telegram_username, message, captcha_token}`; 201 `[]`.

- [x] Write API tests (random `REMOTE_ADDR` like `RegisterCest`, fake `TelegramSender` and CMS HTTP client in the container): `messageIsSentToAdminsAndSupervisors`, `telegramUsernameIsSentWhenGiven`, `wrongTelegramUsernameFailed`, `blankFieldsFailed`, `tooLongMessageFailed`, `captchaFailureSendsNothing`, `nobodyReachedFailed`, `sixteenthMessageWithinAnHourIsRefused`.
- [x] Implement request (TrimModifier on all; StripTagsModifier on name only; Telegram username regex), controller, access rule.
- [x] Run `docker compose exec -T php-fpm ./vendor/bin/codecept run api User/ContactUsCest.php`. Expected: PASS.

### Task 3: First Vue page and links (superseded by Task 4)

The standalone page (`web.contact_us`, `src/Presentation/User/Controller/Web/ContactUsController.php`, `contact-us.html.twig`, `assets/js/page/contact-us-page/`) was built and later removed in Task 4. The links stay.

- [x] `RouteGenerator.contactUs()`; links on `HomepagePage.vue`, `LoginPage.vue` and `AppHeader.vue`; README line.

### Task 4: Move the page into the CMS

**Files:**
- Create: `assets/js/page/cms-page/cms-embed/contact-us-form/{ContactUsForm.vue,store.ts}`
- Modify: `assets/js/page/cms-page/entry.point.ts` (register `ContactUsForm` as an async component), `assets/js/page/cms-page/component/CmsPage.vue` (`inheritAttrs: false`, `v-bind="$attrs"` on the sheets), `src/Presentation/Resources/templates/web/cms/page.html.twig` (`data-turnstile-site-key`, `data-user-name`, `data-user-email`, `data-user-telegram-username`), `assets/js/module/RouteGenerator.ts` (`contactUs()` → `web.cms` slug `contact-us`)
- Delete: `src/Presentation/User/Controller/Web/ContactUsController.php`, `src/Presentation/User/Resources/templates/web/contact-us.html.twig`, `assets/js/page/contact-us-page/`
- Test: `tests/Suite/Api/User/ContactUsCest.php` (`pageIsPublic`, `pageIsPrefilledForALoggedInUser`), `tests/Support/Fake/FakeCmsHttpClient.php` (answers login, site and `pages/contact-us`), `.env.test` (`LUCKED_ME_CMS_CLIENT_CACHING=false`)

**Interfaces:**
- Consumes: `api.cms.contact_us`; the `data-*` attributes on `<cms-page>`.
- The CMS page `contact-us` must contain `<contact-us-form></contact-us-form>` in its content.

- [x] Embed the form: on mount read site key and user data with `closest('[data-turnstile-site-key]')` from the captcha element and write them into `formData`.
- [x] Remove the standalone page, its controller, template and assets.
- [x] Page tests check the embedded form, the site key and the `data-user-*` attributes; run `codecept run api`. Expected: PASS (102 tests on 2026-12-12).
- [ ] Build assets. Expected: compiles without errors. **Open:** `yarn dev` fails with 278 TypeScript errors across all pages (e.g. `Cannot find module '….vue'`); none are new from this work.
- [ ] Check in a real browser: open `/contact-us` from the homepage link, check the prefill for a logged-in user, submit, see the result.
- [x] Run `composer run lint`. Expected: pass (0 of 427 files to fix on 2026-12-12).
