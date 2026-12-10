# Contact us page Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A public contact form, protected by Turnstile, that sends the message to all admins and supervisors in Telegram.

**Architecture:** Mirrors the sign-up feature inside the User module: API controller + request, a synchronous command handler, a Twig page with a Vue component. Nothing is stored.

**Tech Stack:** Symfony 8.1, Messenger command bus, Vue 3 / Vuetify / Pinia, Codeception.

**Spec:** `docs/superpowers/specs/2026-12-10-contact-us-page-design.md`

## Global Constraints

- Routes: `GET /contact-us` = `web.contact_us`; `POST /api/contact-us` = `api.contact_us`. Both public.
- Required: `name` (max 100), `email` (valid, max 180), `message` (max 2000), `captcha_token`.
- Rate limit: 5 per hour per IP (limiter `contact_us`).
- Telegram text, plain: `Contact us message\nFrom: <name> <<email>>\n\n<message>`.
- Sent during the request. Success when at least one recipient got it, else HTTP 422. Each failed send is logged.
- No commit unless the user asks.

## Review Focus

- A message containing `<`, `>` or line breaks arrives unchanged (not stripped as HTML).
- Whitespace-only fields are refused as blank.
- A logged-in visitor can use the page and sees name and email prefilled.
- After an error the typed text stays and the captcha can be solved again.

---

### Task 1: Send the message (handler)

**Files:**
- Create: `src/Application/User/Message/Command/SendContactMessageCommand.php`
- Create: `src/Application/User/MessageHandler/Command/SendContactMessageHandler.php`
- Modify: `config/packages/rate_limiter.yaml`, `src/Presentation/User/Resources/translations/validators.en_GB.yaml`
- Test: `tests/Suite/Unit/Application/User/SendContactMessageHandlerTest.php`

**Interfaces:**
- Produces: `SendContactMessageCommand(string $name, string $email, string $message, string $captchaToken, ?string $ip)`; translation keys `CONTACT.TOO_MANY`, `CONTACT.NOT_SENT`.

- [ ] Write failing tests: `testEveryRecipientGetsTheMessageAsTyped` (two recipients, exact text with `<b>` and a newline in the message); `testOneFailingChatStillSucceeds`; `testNobodyReachedFails` (all sends throw → `ValidationFailedException`); `testBotOffFails`; `testNoRecipientsFails`; `testCaptchaFailureSendsNothing`.
- [ ] Run `docker compose exec -T php-fpm php -d pcov.enabled=0 ./vendor/bin/codecept run unit Application/User/SendContactMessageHandlerTest.php`. Expected: FAIL, class not found.
- [ ] Implement the handler: captcha, then limiter, then send to `UserRepository::findAllAdminsWithTelegramChat()` through `TelegramSender`; errors on path `captcha_token` like `RegisterUserHandler::fail`.
- [ ] Run again. Expected: PASS.

### Task 2: API and page routes

**Files:**
- Create: `src/Presentation/User/ControllerRequest/Api/ContactUsRequest.php`, `src/Presentation/User/Controller/Api/ContactUsController.php`, `src/Presentation/User/Controller/Web/ContactUsController.php`, `src/Presentation/User/Resources/templates/web/contact-us.html.twig`
- Modify: `config/packages/security.yaml` (public `^/api/contact-us` before `^/api`, public `^/contact-us` before `^/`)
- Test: `tests/Suite/Api/User/ContactUsCest.php`

**Interfaces:**
- Consumes: `SendContactMessageCommand`.
- Produces: JSON body `{name, email, message, captcha_token}`; 201 `[]`; component `<contact-us-page site-key name email>`.

- [ ] Write failing API tests (random `REMOTE_ADDR` like `RegisterCest`, replace `TelegramSender` in the container): `messageIsSent` (201, text received); `blankFieldsFailed` (whitespace-only name, email, message → 422 on each); `tooLongMessageFailed`; `captchaFailureSendsNothing`; `nobodyReachedFailed`; `sixthMessageWithinAnHourIsRefused`; `pageIsPublic`; `pageIsPrefilledForALoggedInUser`.
- [ ] Run `docker compose exec -T php-fpm php -d pcov.enabled=0 -d memory_limit=-1 ./vendor/bin/codecept run api User/ContactUsCest.php`. Expected: FAIL (404).
- [ ] Implement request (TrimModifier on all; StripTagsModifier on name only), both controllers, template, access rules.
- [ ] Run again. Expected: PASS.

### Task 3: Vue page and links

**Files:**
- Create: `assets/js/page/contact-us-page/{entry.point.ts,store.ts,component/ContactUsPage.vue}`
- Modify: `assets/js/module/RouteGenerator.ts` (`contactUs()`), `assets/js/page/homepage-page/HomepagePage.vue`, `assets/js/page/login-page/component/LoginPage.vue`, `README.md`

**Interfaces:**
- Consumes: `api.contact_us`, props `siteKey`, `name`, `email`.

- [ ] Build the page on the pattern of `RegisterPage.vue`; message is a `v-textarea` with a 2000 counter; success replaces the form with a thank-you alert.
- [ ] Add the links and the README line.
- [ ] Build assets. Expected: compiles without errors.
- [ ] Check in a real browser with a temporary acceptance test: open `/contact-us` from the homepage link, submit, see the result; delete the test afterwards.
- [ ] Run unit, api and `composer run lint`. Expected: all pass (lint may report files this work did not touch).
