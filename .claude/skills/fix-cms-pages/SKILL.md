---
name: fix-cms-pages
description: Use when the pages or FAQs of the external CMS have to be listed, drafted, checked, updated, translated or prepared for the CSV import - "which pages does the CMS need", "fix the pages", "add a page", "update the page /auth/login", "fix the FAQs", "translate the pages", "prepare the CMS import file", after a feature, route, limit, account flow or text changed. One page or all pages.
---

# fix-cms-pages

Keep the CMS pages in step with what the application does, in every language of `LOCALES` (`.env`). The files are drafts that a person copies into the external CMS by hand: nothing here changes the live site.

| What | Where |
|---|---|
| The list of pages (index) | `docs/cms-pages/README.md` |
| The source draft of a page, `DEFAULT_LOCALE` (`en_GB`) | `docs/cms-pages/en_GB/<slug>.md` (the homepage is `homepage.md`) |
| A translation | `docs/cms-pages/<locale>/<slug>.md`, same file name |
| The list of FAQs (index) | `docs/cms-faq/README.md` (one row per page; the FAQ slug is the slug of its page) |
| A FAQ draft | `docs/cms-faq/<locale>/<slug>.md`, `en_GB` is the source, same rules as for pages |
| Import files | `docs/cms-import/pages_<locale>.csv`, `docs/cms-import/faq_<locale>.csv` (generated, never edited by hand) |
| The CMS importer (read only) | `/home/vitaly/workspace/www/nastiksot-vps/cms-admin.local`: `src/Service/Page/PageCsv.php`, `src/Service/Faq/FaqItemCsv.php`, `src/MessageHandler/Command/Site/ImportSiteFaqItemsHandler.php`; `/add-dir` it only if the importer itself has to change |

## 1. Pick the scope and the action

Run the status first; it reads the index, `LOCALES` and git, and changes nothing:

```bash
python3 .claude/skills/fix-cms-pages/scripts/pages.py                  # all pages, per language: ok / missing / stale
python3 .claude/skills/fix-cms-pages/scripts/pages.py <slug or /uri>   # one page, e.g. auth-login or /auth/login
python3 .claude/skills/fix-cms-pages/scripts/pages.py --faq [slug or /uri]   # the same for the FAQ drafts
```

| Request | Scope | Action |
|---|---|---|
| fix, update, check, list the pages; no page named | all pages | **action-1** |
| create or update **one** page | a single page | **action-2** (new) or **action-3** (existing) |
| translate the pages | all pages or one | **action-4** |
| list, check, create, update or translate the FAQs | all FAQs, or one page's | **action-5** |
| prepare the CMS import file | all pages / FAQs, or one | **action-6** |

**A single page (or FAQ) needs a slug or a URI.** If the request names none, ask for it and wait; do not pick one. Accept either form: the script resolves `/auth/login` to `auth-login` and `/` to `homepage`. The script exit code 1 means the page is not in the index: it is a new page (action-2) or a typo, say which. When only one page is asked for, touch only that page's files in every language and only its row of the index.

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

1. Get the slug or URI (see step 1). Stop and say so if `docs/cms-pages/en_GB/<slug>.md` exists (that is action-3), or the slug is a route of the app that asks for no CMS page.
2. If the purpose of the page is not clear from the slug and the code, use `superpowers:brainstorming` to ask.
3. Write `docs/cms-pages/en_GB/<slug>.md` in the draft format and add its index row.
4. Translate it (action-4).

## action-3: update one page

1. Get the slug or URI (see step 1). Read the draft and the facts that concern that page only.
2. Make the change the user asked for, or check the page against the facts when no change was named. Keep what is still true.
3. Translate the changed page (action-4), then update its index row if its purpose, access or URL changed.

## action-4: translate

Languages are `LOCALES` of `.env` without `DEFAULT_LOCALE`. A page needs translating when the script shows `missing` or `stale` for a language, or when you just changed its `en_GB` draft. Translate with the rules of step 3 of the `fix-translations` skill (what stays, what is translated, glossary, meta limits, and the language prefix of the links: `/uk-ua/auth/login` in a `uk_UA` draft); do not repeat them here. Words the application shows on screen (button and menu names) are copied from `translations/web.<locale>.yaml`, so the page and the screen agree. `en_GB` is the source: never change it to suit a translation.

## action-5: FAQs

A FAQ belongs to a page of the index and its **slug is the slug of the page**. The page shows it through the FAQ embed (the template is `FAQ_EMBED` in `export_csv.py`) in its `sub_content` field, never in `content`. The draft format is [docs/cms-faq/en_GB/vacancies.md](../../../docs/cms-faq/en_GB/vacancies.md): `# FAQ: <title>`, a field table (`page`, `slug`, `title`), then one `## <question>` with an `html` block (`p`, `ul`, `a`, `strong`; no Vuetify tags) per question.

1. Run `pages.py --faq` (all) or `pages.py --faq <slug or /uri>` (one; ask for the slug or URI if none was named).
2. Missing `en_GB` draft: write 3 to 5 questions that users really ask on that screen. Every answer needs code or a draft behind it (see the facts table of `docs/cms-faq/README.md`); a claim you cannot confirm is left out or marked `<!-- TODO -->` and reported. The page draft holds no FAQ tag; add the row to `docs/cms-faq/README.md`.
3. Existing draft: check each answer against the facts, keep what is still true.
4. Translate what changed as in action-4 (names of buttons and screens from `translations/web.<locale>.yaml`).
5. A page that only a link opens (`auth-reset-password`) and the `article-*` pages get no FAQ.

## action-6: CSV import files

The CMS imports one language per file; the format and the rules are in the "Importing" sections of `docs/cms-pages/README.md` and `docs/cms-faq/README.md`.

1. Make sure the drafts are final (actions 1 to 5) and `pages.py` shows nothing `stale` or `missing`.
2. Pages: `python3 .claude/skills/fix-cms-pages/scripts/export_csv.py pages [slug or /uri]` writes `docs/cms-import/pages_<locale>.csv`. A page with a FAQ draft in that language gets the FAQ embed in `sub_content`. Read the warnings (sitemap values) and report them.
3. FAQs: `python3 .claude/skills/fix-cms-pages/scripts/export_csv.py faq [slug or /uri]` writes `docs/cms-import/faq_<locale>.csv`: columns `slug, faq_title, position, active, question, answer` (no `id`): `slug` = page slug, one row per question, `position` from 1. The importer finds the FAQ by `slug` and the question by `position`, and creates what is missing only from the `en_GB` file.
4. A validation error stops the script and writes nothing: fix the draft, never the CSV.
5. Tell the user the import order: the FAQs first (`en_GB`, then `uk_UA`, `ru_UA`), then the pages in the same order; the homepage flag and `og_image` stay manual.
6. If the importer of the CMS has to change, ask for `/add-dir /home/vitaly/workspace/www/nastiksot-vps/cms-admin.local`, and do not commit there.

## Index format

| Page | Slug | URL | Access | Purpose | Draft | Translations |
|---|---|---|---|---|---|---|

`Draft` is a link to the `en_GB` file, or `missing`. `Translations` links one file per other language, `[uk_UA](uk_UA/<slug>.md), [ru_UA](ru_UA/<slug>.md)`, only for files that exist; `-` when none does or the page has no draft. The purpose stays in English.

## Draft format

Follow [docs/cms-pages/en_GB/about-us.md](../../../docs/cms-pages/en_GB/about-us.md): `# Title`, one paragraph saying what the page is for, `## CMS fields` (slug, type, isHomepage, title, metaTitle up to 60 characters, metaDescription up to 160, metaKeywords, ogTitle, ogDescription, ogImage, indexed, sitemap, sources), `## content` with one `html` block, `## Notes for editors`.

- Login-only pages: `indexed` is `false`.
- App pages (`vacancies`, `auth-profile`, ...): a short help text, because it sits under the application's own screen.
- Content rules (no `{{ }}`, Vuetify tags, site-relative links) are in [docs/cms-pages/README.md](../../../docs/cms-pages/README.md).

## Finish

Use `superpowers:verification-before-completion`:

```bash
python3 .claude/skills/fix-cms-pages/scripts/pages.py     # nothing stale or missing for the pages you worked on
python3 .claude/skills/fix-translations/scripts/check.py  # section D: same structure in every language, meta lengths, no "{{"
python3 .claude/skills/fix-cms-pages/scripts/pages.py --faq  # the same for the FAQ drafts
python3 -m unittest discover -s .claude/skills/fix-cms-pages/scripts -p 'test_*.py'   # the scripts themselves
```

When a draft changed, rebuild the import files (action-6) so they match. Every slug from the code is in the index, every link in the index and the drafts resolves, no `{{` in any `html` block. Report what changed per page and language, the missing pages and the open TODOs, and remind the user that the CMS has to be edited by hand (each translation entered as that language's version of the same slug) and its cache cleared (README, "CMS content cache"). Commit and push only when the user asks.
