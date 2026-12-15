# Localized URLs Implementation Plan

> **Status: done.** All tasks were executed and merged into `main` (merge `d98b316`); the boxes are ticked. Where the build differs from the steps (routes read from the environment instead of a map in `routes.yaml`, `_route` instead of `_canonical_route`, one generic access pattern, a check command for the compiled routes), the spec's "As built" section is the record.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Every web page has one address per language: no prefix for `en_GB`, `/uk-ua` and `/ru-ua` in front for the others, and the URL decides the language.

**Architecture:** The web controllers are imported once in `config/routes.yaml` with a localized prefix map; Symfony builds a route per language (`<name>.<locale>`, `_locale` set, `_canonical_route` the plain name), and the PHP and FOS JS URL generators pick the variant of the current language. A pure class turns a locale into its prefix for code that may not use the router. `/` is the one adaptive address.

**Tech Stack:** Symfony 8.1 routing (localized routes), FOS JS Routing 3.6, Twig, Vue 3 / TypeScript, Codeception (unit, web, api).

**Spec:** `docs/superpowers/specs/2026-12-15-localized-urls-design.md`

## Global Constraints

- Prefix rule: default locale `''`; other locale `/` + lowercase with `_` replaced by `-` (`uk_UA` gives `/uk-ua`).
- The URL decides the language. The only redirect is `/` (a `locale` cookie, a saved profile language, else a first `Accept-Language` language in `LOCALES`, and only when it is not the default).
- Unprefixed and out of scope: `/api/...`, `/admin`, `/telegram/webhook`, `/lucked-me-cms-client/...`, `/auth/logout`.
- An unknown prefix (`/de-de`), uppercase (`/uk-UA`) or a bad URL is never a 500.
- Existing unprefixed API and web tests stay green unchanged.
- Project rules (`docs/AGENTS.md`): all commands in Docker, DDD layers (Application may not use the router), Codeception, `make lint`, `make yarn-lint`, `make yarn-type-check`, `bash .claude/skills/ddd-structure/scripts/check.sh`. Commit only when asked; end commit messages with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- Every task: failing test first, then code, then `codecept run unit`, `web`, `api` (api with `php -d memory_limit=-1`).

## Review Focus

1. Login works on `/auth/login` and `/uk-ua/auth/login` (the authenticator, the form post), and lands on the user's saved language.
2. `/de-de`, `/uk-UA`, `/uk-ua/` (slash), `/uk-ua/nope`: 404 or a clean redirect, never 500; `/uk-ua` is the Ukrainian home, not a CMS slug.
3. A guest on `/uk-ua/vacancies` is sent to `/uk-ua/auth/login`; on `/vacancies` to `/auth/login`.
4. A Ukrainian user's reset link is `<APP_URL>/uk-ua/auth/reset-password#<token>` and the form still reads the token after `#`.
5. A signed-in user whose saved language is `uk_UA` opening `/vacancies` sees English (URL decides) and an API error answer in the page language, not the saved one.

---

### Task 0: branch

- [x] `git switch -c localized-urls` (the spec is already in `docs/superpowers/specs/`, uncommitted: it comes along). Commit the spec and this plan.

### Task 1: the prefix rule

**Files:** Create `src/Application/Shared/Locale/LocalePathPrefix.php`, `tests/Suite/Unit/Application/Shared/Locale/LocalePathPrefixTest.php`. Modify `.env`-reading helper only if the guard test needs it (see `tests/Suite/Unit/Presentation/TranslationFilesTest.php`).

**Interfaces:**
- Produces: `final readonly class LocalePathPrefix` with `__construct(SupportedLocales $locales)`; `forLocale(string $locale): string`; `all(): array<string, string>` (locale => prefix); `localeOf(string $path): string` (the locale a path's prefix names, default locale when none).

- [x] **Step 1: tests.** `forLocale('en_GB')` is `''`, `forLocale('uk_UA')` is `/uk-ua`, `forLocale('xx_XX')` falls back to `''`; `all()` for `["en_GB","uk_UA","ru_UA"]`; `localeOf('/uk-ua/about-us')` is `uk_UA`, `localeOf('/about-us')` `en_GB`, `localeOf('/uk-ua')` `uk_UA`, `localeOf('/uk-uax')` `en_GB`. Guard test `RoutesCoverLocalesTest`: `config/routes.yaml` (parsed with `Symfony\Component\Yaml`) has a localized prefix map equal to `all()` for the `LOCALES` of `.env`, and `config/packages/security.yaml` `access_control` regexes contain every non-default prefix.
- [x] **Step 2:** run, expect FAIL (class missing). **Step 3:** implement the class (pure PHP, no Symfony besides `SupportedLocales`). **Step 4:** run the unit test, expect PASS except the guard (it passes after Tasks 2 and 4).
- [x] **Step 5:** commit.

### Task 2: localized routes

**Files:** Modify `config/routes.yaml`. Create `tests/Suite/Web/LocalizedUrlsCest.php`.

**Interfaces:** Produces route names `web.<x>.<locale>` with `_locale` and `_canonical_route`; `web.homepage` resolves to `/`, `/uk-ua`, `/ru-ua`.

- [x] **Step 1: tests** (`LocalizedUrlsCest`): `/about-us` answers 200 with `<html lang="en_GB"`; `/uk-ua/about-us` 200 `lang="uk_UA"`; `/uk-ua` and `/ru-ua` are homes in their language; with cookie `locale=uk_UA`, `/about-us` is still `en_GB` (URL decides); `/de-de/about-us`, `/uk-UA/about-us`, `/uk-ua/nope-slug-404` answer 404, never 500; `/auth/logout` stays one route.
- [x] **Step 2:** run, expect FAIL on the prefixed URLs.
- [x] **Step 3:** In `config/routes.yaml` import `src/Presentation/*/Controller/Web` (attribute) with `prefix: {en_GB: '', uk_UA: '/uk-ua', ru_UA: '/ru-ua'}`, keep every other controller on the plain import (exclude the Web directories from it), keep `cms_routes` last. `LogoutController` is imported separately without a prefix. Check with `bin/console debug:router` that `/uk-ua` is matched before `/{slug}` and that the route list has no duplicate paths. Check FOS exposes the variants: `bin/console fos:js-routing:dump --format=json --target=/tmp/routes.json` and look for `web.vacancy.uk_UA`.
- [x] **Step 4:** run `LocalizedUrlsCest` and the whole `web` and `api` suites, expect PASS. **Step 5:** commit.

### Task 3: `/` adapts, the cookie follows the URL

**Files:** Create `src/Presentation/Shared/EventSubscriber/RootLanguageSubscriber.php`, `CurrentLocaleCookieSubscriber.php`; modify `LocaleSubscriber` only if route priority needs it. Tests in `LocalizedUrlsCest`.

**Interfaces:** Consumes `SupportedLocales`, `LocalePathPrefix`, `Security`. Produces: `RootLanguageSubscriber` (kernel.request, below the firewall, only when `_canonical_route` is `web.homepage` and `_locale` is the default) and `CurrentLocaleCookieSubscriber` (kernel.response, web routes only, sets cookie `locale` when it differs).

- [x] **Step 1: tests:** `/` with cookie `locale=uk_UA` gives 302 to `/uk-ua`; cookie `en_GB` gives 200; no cookie and `Accept-Language: uk` gives 302 to `/uk-ua`; no signal gives 200; a signed-in user saved as `uk_UA` on `/` gives 302 (use the web test login helper); `/uk-ua` never redirects; a malformed cookie `locale[]=x` gives 200. `/uk-ua/about-us` sets cookie `locale=uk_UA`; `/about-us` with cookie `uk_UA` sets `en_GB`; `/api/...` sets no cookie; a 404 sets none.
- [x] **Step 2:** run, expect FAIL. **Step 3:** implement both subscribers; the cookie is not HttpOnly, `SameSite=Lax`, `path=/`, one year, like `rememberLocale` in `LocaleUtils.ts`.
- [x] **Step 4:** run web suite, expect PASS. **Step 5:** commit.

### Task 4: login, access rules, redirects

**Files:** Modify `src/Presentation/Shared/Security/Authenticator/MainAuthenticator.php`, `config/packages/security.yaml`, `LoginController`, `ForgotPasswordController`, `RegisterController` only if a test shows a wrong target. Tests in `LocalizedUrlsCest`.

- [x] **Step 1: tests:** guest on `/uk-ua/vacancies` is redirected to `/uk-ua/auth/login`, on `/vacancies` to `/auth/login`; `/uk-ua/contact-us`, `/uk-ua/auth/register`, `/ru-ua` are public for a guest; `/uk-ua/article-x` public; a form login posted to `/uk-ua/auth/login` authenticates (reuse the existing login test helper) and its `redirect` is the user's saved-language dashboard (`/uk-ua/dashboard` for a `uk_UA` user, `/dashboard` for `en_GB`).
- [x] **Step 2:** run, expect FAIL. **Step 3:** `supports()` checks `_canonical_route === 'web.auth.login'`; the success handler generates `web.dashboard` with `_locale` of the user; in `security.yaml` every literal path gets an optional prefix `^(/uk-ua|/ru-ua)?/...` (`^/$` becomes `^(/uk-ua|/ru-ua)?/?$`).
- [x] **Step 4:** run the web suite and `RoutesCoverLocalesTest`, expect PASS. **Step 5:** commit.

### Task 5: API language follows the page

**Files:** Modify `assets/js/module/HttpClient.ts`, `src/Presentation/Shared/EventSubscriber/LocaleSubscriber.php`. Test in `tests/Suite/Api/.../LocaleCest.php` (existing, see `Auth/LocaleCest`).

- [x] **Step 1: test:** an API request with a header (name your choice, e.g. `X-Locale: uk_UA`) and `Accept-Language: en` answers in Ukrainian; a signed-in user saved as `en_GB` with that header gets Ukrainian; an unsupported header value falls back to the old order; a request without it behaves as today.
- [x] **Step 2:** run, expect FAIL. **Step 3:** the subscriber ranks the header first for `/api` requests (not for admin); `HttpClient` adds the header with the language of `<html lang>` on every request.
- [x] **Step 4:** run api suite (`-d memory_limit=-1`), `make yarn-type-check`. **Step 5:** commit.

### Task 6: switching language and links in Vue

**Files:** Modify `templates/base.html.twig` (`data-locale-prefixes`), `config/packages/twig.yaml` (a global from `LocalePathPrefix::all()` or a Twig extension), `assets/js/utils/LocaleUtils.ts`, `assets/js/module/RouteGenerator.ts` (`homepage()` calls the nonexistent route `homepage`: use `web.homepage`).

**Interfaces:** Produces `localePrefixes(): Record<string,string>` and `swapLocalePrefix(pathname: string, from: string, to: string): string` in `LocaleUtils.ts`; `switchLocale` navigates to the swapped path, keeping query and hash, instead of `reload()`.

- [x] **Step 1: test** (web Cest): `<html>` carries `data-locale-prefixes` equal to `{"en_GB":"","uk_UA":"/uk-ua","ru_UA":"/ru-ua"}`; the app header links the page with that attribute. There is no JS unit test framework: the TS function is verified in Step 4.
- [x] **Step 2:** run, expect FAIL. **Step 3:** implement. `swapLocalePrefix('/uk-ua/vacancies', 'uk_UA', 'en_GB')` is `/vacancies`; `('/vacancies','en_GB','ru_UA')` is `/ru-ua/vacancies`; `('/uk-ua','uk_UA','en_GB')` is `/`.
- [x] **Step 4:** `make yarn-type-check`, `make yarn-lint`; with `/fix-frontend-view` switch the language on `/vacancies?status=1#x` and check the URL keeps query and hash, in a browser (say what was looked at). **Step 5:** commit.

### Task 7: hreflang and canonical

**Files:** Create `src/Presentation/Shared/Twig/LocalizedAlternatesExtension.php`; modify `src/Presentation/Resources/templates/web/cms/layout.cms.html.twig` and `templates/base.html.twig` (the `seo` block). Test in `LocalizedUrlsCest`.

**Interfaces:** Produces Twig function `localized_alternates()`: `array<locale, absolute url>` from `_canonical_route` and its route parameters, empty on a non-localized route.

- [x] **Step 1: test:** on `/uk-ua/about-us`: `<link rel="alternate" hreflang="en-GB" href=".../about-us">`, `hreflang="uk-UA"` `.../uk-ua/about-us`, `hreflang="ru-UA"`, `hreflang="x-default"` the English URL, and `<link rel="canonical">` is its own URL; `/auth/logout` and `/api/doc` have none.
- [x] **Step 2:** run, expect FAIL. **Step 3:** implement the function and the tags. **Step 4:** run web suite. **Step 5:** commit.

### Task 8: server-built links

**Files:** Modify `src/Application/User/MessageHandler/Command/SendPasswordResetLinkHandler.php`; test next to its existing test.

- [x] **Step 1: test:** a `uk_UA` user gets a Telegram text containing `<APP_URL>/uk-ua/auth/reset-password#<token>`; `en_GB` `<APP_URL>/auth/reset-password#<token>`. **Step 2:** FAIL. **Step 3:** use `LocalePathPrefix::forLocale($user->getLocale())`; `grep -rn defaultUri src` for any other link to the site and fix the same way. **Step 4:** run unit and api suites. **Step 5:** commit.

### Task 9: docs and drafts

**Files:** Modify `README.md` ("Languages", "Add a language": a URL table and the `routes.yaml` and `security.yaml` lines), `docs/AGENTS.md` (one line under "Presentation conventions"), `.claude/skills/fix-translations/SKILL.md` and `scripts/check.py` (section D), `.claude/skills/fix-cms-pages/SKILL.md`, all 14 pages in `docs/pages/uk_UA/` and `docs/pages/ru_UA/`.

- [x] **Step 1:** change `check.py` section D so that the site-relative links of a translated draft must equal the source's links with the language prefix added (`/` becomes `/uk-ua`); run it, expect FAIL on all 28 drafts.
- [x] **Step 2:** prefix the site-relative links in the 28 drafts (`href="/x"` and `](/x)` forms only; never `/grab`, which is a command in `<code>`); run `check.py`, expect exit 0.
- [x] **Step 3:** update the skill texts and README. **Step 4:** run `python3 .claude/skills/fix-translations/scripts/check.py`, `python3 .claude/skills/fix-cms-pages/scripts/pages.py`. **Step 5:** commit.

### Task 10: whole-system check

- [x] `make lint`, `make yarn-lint`, `make yarn-type-check`, the DDD check, unit, web, api.
- [x] `/fix-frontend-view` on `/`, `/uk-ua`, `/ru-ua/vacancies`, `/uk-ua/auth/login` at phone and desktop width: links keep the language, the menu and the language switch work, no raw keys. Say what was looked at.
- [x] Before deploying (not part of this plan): the live CMS texts for `uk_UA` and `ru_UA` must use the prefixed links; the server needs nothing new (no env var).
