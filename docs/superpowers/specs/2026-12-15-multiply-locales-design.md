# User multiply locales: design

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

