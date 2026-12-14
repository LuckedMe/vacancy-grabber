---
name: fix-frontend-view
description: Use when a page of the web app looks wrong or cramped on a phone, tablet or desktop, or the frontend views have to be checked or brought in line with what the application does - "fix the mobile view", "it breaks on desktop", horizontal scrolling, overlapping or cut-off elements, after a screen got new fields or columns.
---

# fix-frontend-view

Make the Vue screens usable at phone (390px), tablet (820px) and desktop (1440px) width. Judge from screenshots, not from the code: code that looks responsive often is not.

## Scope

- Fix layout and usability: overflow, cramped or cut-off content, overlap, touch targets, wasted space, missing states, fields or actions the feature has and the screen lacks.
- Keep the design, the features and the API as they are. A redesign or a new feature goes through `superpowers:brainstorming` first.
- Fix only the pages asked for. With no page named, check all of them, report, and ask which to fix first.

## Pages

| Path | Code |
|---|---|
| `/`, `/<slug>` | `assets/js/page/homepage-page`, `page/cms-page`, `component/cms-page`, `component/cms-embed` |
| `/auth/login`, `/auth/register`, `/auth/forgot-password`, `/auth/reset-password`, `/auth/profile` | `assets/js/page/<name>-page` |
| `/dashboard`, `/vacancies`, `/sources`, `/notes`, `/companies`, `/grab-logs` (login) | `assets/js/page/<name>-page` |
| top bar and menu (every page) | `assets/js/component/general/app-header` |

Page text comes from the CMS, not from this code: fix it in the drafts with `fix-cms-pages`. The Sonata admin and the Twig layout are not Vue screens; change them only when asked.

## Look

| Target | Address | What is allowed |
|---|---|---|
| `local` (default) | <https://vacancy-grabber.local/> (the script uses plain HTTP inside Docker) | change the code, take screenshots |
| `live` | <https://vacancy-grabber.lucked.me/> | screenshots only: log in and look, click nothing that changes data |

Both have the public demo account `demo@example.com` / `demo` (recreated every night on live). The dev stack must be up for either target. Images go to `tests/_output/views/<target>/` (git-ignored).

```bash
docker compose exec -T php-fpm php .claude/skills/fix-frontend-view/scripts/screenshots.php /auth/login /contact-us

# pages behind the login
docker compose exec -T -e VIEW_EMAIL=demo@example.com -e VIEW_PASSWORD=demo php-fpm \
  php .claude/skills/fix-frontend-view/scripts/screenshots.php /vacancies /sources

# the production site
docker compose exec -T -e VIEW_TARGET=live -e VIEW_EMAIL=demo@example.com -e VIEW_PASSWORD=demo php-fpm \
  php .claude/skills/fix-frontend-view/scripts/screenshots.php /vacancies
```

Do not log in as the demo user when looking at `/auth/login` or `/auth/register`: a logged-in visitor is redirected, so take those without `VIEW_EMAIL`.

The script prints per page and size `ok`, `scrolls sideways: ...` (a box such as a table) or `OVERFLOW ...` (the whole page). **Open every image**: `ok` says nothing about overlap, truncation or an unreadable layout.

Dialogs, menus and forms that open on click are not in the screenshots. Check them by hand or say they were not checked. If a list is empty the picture proves little: say which data was missing.

The live site shows the last deploy, not the working tree: compare it with local to tell what still has to be deployed.

## Fix

1. Take screenshots **before**, and write down each problem with page and size.
2. Read the component. Use Vuetify's tools, in this order: grid props (`cols`, `sm`, `md`), display classes (`d-none d-md-flex`), component props (`density`, `mobile`, `mobile-breakpoint` on data tables), then `useDisplay()`; custom CSS last.
3. A wide table becomes stacked cards or fewer columns on phones; no action may become unreachable.
4. The `nodejs` container rebuilds on save. Wait for it (`make node-logs`), then take the screenshots again.
5. Compare all three sizes: a phone fix must not break the desktop.

## Finish

```bash
make yarn-lint
make yarn-type-check   # the webpack build does not check types
```

Use `superpowers:verification-before-completion`, then report per page: what was wrong, what changed, what the new screenshots show, and what was not checked. Write the same into `docs/pages/frontend-view-result.md` (replace the previous result). It is a report, not a CMS page draft.
