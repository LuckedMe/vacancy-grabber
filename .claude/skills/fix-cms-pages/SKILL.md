---
name: fix-cms-pages
description: Use when the pages of the external CMS have to be listed, drafted, checked, updated or translated - "which pages does the CMS need", "fix the pages", "add a page", "update the page /auth/login", "translate the pages", after a feature, route, limit, account flow or text changed. One page or all pages.
---

# fix-cms-pages

Keep the CMS pages in step with what the application does, in every language of `LOCALES` (`.env`). The files are drafts that a person copies into the external CMS by hand: nothing here changes the live site.

| What | Where |
|---|---|
| The list of pages (index) | `docs/pages/README.md` |
| The source draft of a page, `DEFAULT_LOCALE` (`en_GB`) | `docs/pages/en_GB/<slug>.md` (the homepage is `homepage.md`) |
| A translation | `docs/pages/<locale>/<slug>.md`, same file name |

## 1. Pick the scope and the action

Run the status first; it reads the index, `LOCALES` and git, and changes nothing:

```bash
python3 .claude/skills/fix-cms-pages/scripts/pages.py                  # all pages, per language: ok / missing / stale
python3 .claude/skills/fix-cms-pages/scripts/pages.py <slug or /uri>   # one page, e.g. auth-login or /auth/login
```

| Request | Scope | Action |
|---|---|---|
| fix, update, check, list the pages; no page named | all pages | **action-1** |
| create or update **one** page | a single page | **action-2** (new) or **action-3** (existing) |
| translate the pages | all pages or one | **action-4** |

**A single page needs a slug or a URI.** If the request names none, ask for it and wait; do not pick one. Accept either form: the script resolves `/auth/login` to `auth-login` and `/` to `homepage`. The script exit code 1 means the page is not in the index: it is a new page (action-2) or a typo, say which. When only one page is asked for, touch only that page's files in every language and only its row of the index.

## 2. Collect the facts (every action)

Read them from the code every time; drafts and docs go stale.

| Fact | Source |
|---|---|
| Slugs the app asks for | `grep -rn "getPage(" src/Presentation` |
| Any other `/<slug>` | `src/Presentation/Shared/Controller/Web/CmsController.php` |
| Public or login-only | `access_control` in `config/packages/security.yaml` |
| Where the CMS content appears | the page's Twig template (app pages show it under the Vue component) |
| Components usable in content | the `define CMS Embed Components` block in `assets/js/helper/createApp.ts` |
| Limits and lifetimes | `config/packages/rate_limiter.yaml`, `.env`, entity constants |
| What a user is told, and by whom | the message handlers in `src/Application` |
| Names of buttons and screens as the user sees them | `translations/web.<locale>.yaml` and `telegram.<locale>.yaml` |

Every claim in a draft ("you get a message", "once an hour", a button's target) needs code behind it. A claim you cannot confirm is removed or marked `<!-- TODO: ... -->`, and reported.

## action-1: fix all existing pages

1. Compare the index with the slugs in the code. It lists **every** page the app asks the CMS for, with or without a draft; add a row for a page that is missing, remove one the app no longer asks for.
2. Check each `en_GB` draft line by line against the facts: slug, links, button targets, features, numbers, component tags.
3. Fix what is wrong. Keep the author's wording and structure where it is still true.
4. Do not create drafts for pages that have none: list them as missing and offer action-2.
5. Every draft you changed has translations to refresh: continue with action-4 for those pages.

## action-2: create a page

1. Get the slug or URI (see step 1). Stop and say so if `docs/pages/en_GB/<slug>.md` exists (that is action-3), or the slug is a route of the app that asks for no CMS page.
2. If the purpose of the page is not clear from the slug and the code, use `superpowers:brainstorming` to ask.
3. Write `docs/pages/en_GB/<slug>.md` in the draft format and add its index row.
4. Translate it (action-4).

## action-3: update one page

1. Get the slug or URI (see step 1). Read the draft and the facts that concern that page only.
2. Make the change the user asked for, or check the page against the facts when no change was named. Keep what is still true.
3. Translate the changed page (action-4), then update its index row if its purpose, access or URL changed.

## action-4: translate

Languages are `LOCALES` of `.env` without `DEFAULT_LOCALE`. A page needs translating when the script shows `missing` or `stale` for a language, or when you just changed its `en_GB` draft. Translate with the rules of step 3 of the `fix-translations` skill (what stays, what is translated, glossary, meta limits, and the language prefix of the links: `/uk-ua/auth/login` in a `uk_UA` draft); do not repeat them here. Words the application shows on screen (button and menu names) are copied from `translations/web.<locale>.yaml`, so the page and the screen agree. `en_GB` is the source: never change it to suit a translation.

## Index format

| Page | Slug | URL | Access | Purpose | Draft | Translations |
|---|---|---|---|---|---|---|

`Draft` is a link to the `en_GB` file, or `missing`. `Translations` links one file per other language, `[uk_UA](uk_UA/<slug>.md), [ru_UA](ru_UA/<slug>.md)`, only for files that exist; `-` when none does or the page has no draft. The purpose stays in English.

## Draft format

Follow [docs/pages/en_GB/about-us.md](../../../docs/pages/en_GB/about-us.md): `# Title`, one paragraph saying what the page is for, `## CMS fields` (slug, type, isHomepage, title, metaTitle up to 60 characters, metaDescription up to 160, metaKeywords, ogTitle, ogDescription, ogImage, indexed, sitemap, sources), `## content` with one `html` block, `## Notes for editors`.

- Login-only pages: `indexed` is `false`.
- App pages (`vacancies`, `auth-profile`, ...): a short help text, because it sits under the application's own screen.
- Content rules (no `{{ }}`, Vuetify tags, site-relative links) are in [docs/pages/README.md](../../../docs/pages/README.md).

## Finish

Use `superpowers:verification-before-completion`:

```bash
python3 .claude/skills/fix-cms-pages/scripts/pages.py     # nothing stale or missing for the pages you worked on
python3 .claude/skills/fix-translations/scripts/check.py  # section D: same structure in every language, meta lengths, no "{{"
```

Every slug from the code is in the index, every link in the index and the drafts resolves, no `{{` in any `html` block. Report what changed per page and language, the missing pages and the open TODOs, and remind the user that the CMS has to be edited by hand (each translation entered as that language's version of the same slug) and its cache cleared (README, "CMS content cache"). Commit and push only when the user asks.
