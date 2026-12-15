---
name: fix-cms-pages
description: Use when the CMS page drafts in docs/pages have to be listed, checked or updated against the current project, or a new page for the external CMS is needed - "fix the pages", "which pages does the CMS need", "add a page", after a feature, route, limit or account flow changed.
---

# fix-cms-pages

Keep `docs/pages` in step with what the application does. The files are drafts that a person copies into the external CMS by hand: nothing here changes the live site.

Result of every run: an up-to-date index in `docs/pages/README.md` and, per drafted page, one `docs/pages/<locale>/<slug>.md` per language folder, `en_GB` is the source (the homepage is `homepage.md`).

## Pick the action

| Request | Action |
|---|---|
| fix, update, check, list the pages (or no detail given) | **action-1: fix existing pages** |
| add or draft a new page | **action-2: add a page** |

## Collect the facts (both actions)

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

Every claim in a draft ("you get a message", "once an hour", a button's target) needs code behind it. A claim you cannot confirm is removed or marked `<!-- TODO: ... -->`, and reported.

## action-1: fix existing pages

1. Compare the index with the slugs in the code. It lists **every** page the app asks the CMS for, with or without a draft.
2. Check each draft line by line against the facts: slug, links, button targets, features, numbers, component tags.
3. Fix what is wrong. Keep the author's wording and structure where it is still true.
4. Do not create drafts for pages that have none: list them as missing and offer action-2.

## action-2: add a page

1. **Ask for the page slug** if the request does not give it, and wait. Do not pick one.
2. Stop and say so if `docs/pages/en_GB/<slug>.md` exists (that is action-1), or the slug is a route of the app that asks for no CMS page.
3. If the purpose of the page is not clear from the slug and the code, use `superpowers:brainstorming` to ask.
4. Write `docs/pages/en_GB/<slug>.md` in the draft format and add its index row.

## Index format

| Page | Slug | URL | Access | Purpose | Draft |
|---|---|---|---|---|---|

`Draft` is a link to the file, or `missing`.

## Draft format

Follow [docs/pages/en_GB/about-us.md](../../../docs/pages/en_GB/about-us.md): `# Title`, one paragraph saying what the page is for, `## CMS fields` (slug, type, isHomepage, title, metaTitle up to 60 characters, metaDescription up to 160, metaKeywords, ogTitle, ogDescription, ogImage, indexed, sitemap, sources), `## content` with one `html` block, `## Notes for editors`.

- Login-only pages: `indexed` is `false`.
- App pages (`vacancies`, `auth-profile`, ...): a short help text, because it sits under the application's own screen.
- Content rules (no `{{ }}`, Vuetify tags, site-relative links) are in [docs/pages/README.md](../../../docs/pages/README.md).

## Finish

Use `superpowers:verification-before-completion`: every slug from the code is in the index, every draft link resolves, no `{{` in any `html` block, meta lengths within limits. Report what changed, the missing pages and the open TODOs, and remind the user that the CMS has to be edited by hand and its cache cleared (README, "CMS content cache").
