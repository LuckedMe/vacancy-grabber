# User multiply locales: implementation plan

**Spec:** docs/superpowers/specs/2026-12-15-multiply-locales-design.md

## Context

The site is English only. Each user should see it in their own language: `en_GB` (default), `uk_UA` or `ru_UA`.
The CMS (`cms-admin.local`) already serves all three from `Accept-Language`, but the client bundle always sends one
fixed language and caches without it. The app's own texts are hardcoded English and `translations/` holds `en_GB` only.

Branch: `multiply-locales`. Env: `DEFAULT_LOCALE=en_GB`, `LOCALES=["en_GB","uk_UA","ru_UA"]`.

## Decisions

Yours:
- Translate everything: CMS pages and menu, Vue screens, Twig, server messages, Telegram.
- I write the `uk_UA` and `ru_UA` texts. The DeepL command (`deeplcom/deepl-php`) comes later, not in this plan.
- Guests: a language menu in the top bar, else the browser language, else `en_GB`.
- Vue texts live in `translations/web.<locale>.yaml` and are loaded from a public API by `createApp`.

Mine (change if wrong):
- `users.locale` is `NOT NULL DEFAULT 'en_GB'`; a new sign-up gets the language they were browsing in.
- A signed-in user using the top-bar menu saves it to their profile.
- The CMS bundle gets a locale provider and caches per language (not a workaround inside the app).
- The admin interface stays English; admins only view and edit each user's locale.
- The Telegram command menu (`/grab`, ...) stays in the default language: the bot bundle sets it without a language.
- Unlinked Telegram chats get `DEFAULT_LOCALE`.

## Which language applies

Route `_locale` → signed-in user's saved locale → cookie `locale` → first `Accept-Language` in `LOCALES` →
`DEFAULT_LOCALE`. The admin's content switcher (session `_locale`) applies only to `/admin` and `/api/admin`.

## Constraints

- Project rules in `docs/AGENTS.md`: all commands in Docker, DDD layers, Codeception, no `schema:update`.
- Unsupported or malformed locale input never errors: it falls back to the default.
- `en_GB` wording stays exactly as it is today.
- Every task: failing test first, then code, then `unit` + `api` + `web`, `make lint`, `make yarn-lint`,
  `make yarn-type-check`, DDD check; commit on the branch.

## Review focus

1. `uk_UA`/`ru_UA` plurals (1, 2, 5, 21 days or minutes) use the right form, in PHP and Vue.
2. A CMS page cached in one language is never served in another.
3. A Telegram keyboard sent before a language change still works.
4. A page without a CMS translation, or a failed translations request, still shows readable text.
5. API clients that send no `locale` on `PUT /api/profile` keep the stored value.

---

## Task 0: branch and documents

Create `multiply-locales`; copy the design above to `docs/superpowers/specs/2026-12-15-multiply-locales-design.md`
and this plan to `docs/superpowers/plans/2026-12-15-multiply-locales.md`.

## Task 1: locales, user field, resolution

- `.env`, `.env.test`, `.env.prod.dist`, README table: `DEFAULT_LOCALE`, `LOCALES`.
- `config/services.yaml`: `default_locale: '%env(DEFAULT_LOCALE)%'`, `locales: '%env(json:LOCALES)%'`.
- New `App\Application\Shared\Locale\SupportedLocales`: `all(): array`, `default(): string`,
  `resolve(?string ...$candidates): string` (first supported one, else default).
- `User::getLocale()/changeLocale()`, XML mapping, migration (`migrations:diff`, `/fix-migrations`, `make migrate`);
  sign-up handler stores the request's locale.
- `LocaleSubscriber` (priority 20) resolves guests; a second listener after the firewall (priority below 8) applies
  the signed-in user's locale. `SecurityUser` exposes it.
- Tests: unit for `resolve`; api: saved locale beats `Accept-Language`; `*`, `de_DE` give the default.

## Task 2: profile, `/api/auth/me`, admin

- `MeDTO`, `ProfileDTO` and their factories: `locale`. `UpdateProfileRequest`/`Command`/`Handler`: optional `locale`
  (`Assert\Choice` over `SupportedLocales`, `null` keeps it). New `PUT /api/profile/locale` for the top-bar menu.
- Vue: `Me`, `Profile`, their factories; language select in `AuthProfileForm.vue`, page reloads after a change.
- `AbstractUserAdmin`: list column, filter, form `ChoiceType` (covers the supervisor, admin and regular lists).
  Register `changeLocale` in `Presentation/Shared/Admin/EntityFieldMap.php`; labels in `admin-messages.en_GB.yaml`.
- Tests: `MeCest`, `ProfileCest` (change, omit, invalid gives 422); admin edit saves the locale.

## Task 3: CMS content per language

In `/home/vitaly/workspace/www/nastiksot-vps/cms-client-bundle` (needs `/add-dir`):
- `LocaleProviderInterface::getLocale(): string`; default implementation returns the configured `locale`,
  so other projects behave as before.
- `SiteService`, `PageService`, `BannerService`, `ContactsService`: send `Accept-Language` per request and put the
  locale in every cache key. Tests in the bundle: two locales give two requests and two cache entries.
- **Pushing the bundle to GitHub needs your OK.** Then `composer update lucked-me/cms-client-bundle`.

In the app: implement the provider with the current translator locale. Extend `FakeCmsHttpClient` to answer by
`Accept-Language`. Test: the same page with `uk_UA` and `en_GB` returns different titles and menu.

## Task 4: server messages and Telegram

- Move hardcoded user-facing PHP strings to `translations/` (grep exceptions, violations, flashes).
  `TooManyRequestsMessage` becomes translated plural keys, one per limit, instead of an English noun.
- `SendPasswordResetLinkHandler`, `GrabSourceHandler`, `GrabAllSourcesConsoleCommand`: translate with the
  recipient's locale. `NotifyAdminsOfSignUpHandler`, `SendContactMessageHandler`: translate per admin, in the loop.
- Bot controllers: set the linked user's locale before replying; match keyboard button text against every locale.
- Tests: extend `TelegramMessagesTest`, `TelegramBotTextsTest` with a `uk_UA` user, including an old `en_GB` button.

## Task 5: translations API and loading

- `GET /api/translations/{locale}` (public in `security.yaml`, unsupported locale gives 404): the `web` domain as
  nested JSON, placeholders in vue-i18n `{name}` style, with cache headers.
- `VueI18n.ts`: `loadLocale()` and Slavic plural rules for `uk`, `ru`. `createApp.ts`: await it next to
  `RouteGenerator.loadRoutes()`; keep the last good copy in `localStorage` for when the request fails.
- Same locale for Vuetify (`vuetify/locale` `uk`, `ru`), dayjs (awaited) and ApexCharts (`ua`, `ru`).
- `base.html.twig`: `data-locales`. Top-bar language menu (`component/general/app-header`): sets cookie `locale`,
  saves to the profile when signed in, reloads.
- Tests: api for the endpoint; browser check that the page mounts when it fails.

## Task 6: move screen texts (largest)

One commit per area: header and navigation extensions; auth forms and profile; vacancies; sources and grab logs;
companies and notes; dashboard; contact, CMS components and Twig templates.

Pattern: `label="First name"` → `:label="t('PROFILE.FIRST_NAME')"` with the key in `web.en_GB.yaml`.
Guard test: every `t('KEY')` in `assets/js` exists in `web.en_GB.yaml`.

## Task 7: Ukrainian and Russian

- `uk_UA` and `ru_UA` files for `web`, `messages`, `security`, `telegram`, `validators`.
- Guard test: each has the same keys and placeholders as `en_GB`, and the right number of plural forms.
- README: how languages work and how to add one.

## Verification

- All suites and checks above on the branch.
- Browser, each language, phone and desktop widths: guest menu, sign in, profile change, every list page and the
  dashboard; no raw keys, no overflow from longer words (`/fix-frontend-view`).
- Admin: change a user's locale in all three lists, then check `/api/auth/me`.
- Local CMS (`https://cms-admin.local`) with a translated page and menu item, and an untranslated page.
- Telegram: covered by tests; one real message per language is yours to try.

## Before deploying (not part of this plan)

Merge, push and deploy only when you ask. The server's `.env.prod.local` needs `DEFAULT_LOCALE` and `LOCALES`,
the migration runs, and the production CMS needs the translated content.

## Execution

Recommended: **native** (superpowers:executing-plans), since the tasks build on each other, with one fresh
reviewer at the end. Alternative: subagent-driven, one agent per task.
