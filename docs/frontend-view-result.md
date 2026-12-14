# Frontend view check

Result of `/fix-frontend-view`, 2026-12-14. Local site, with the navigation changes that were not yet committed. Sizes: phone 390px, tablet 820px, desktop 1440px; public pages as a guest, the others as the demo user.

No page scrolls sideways or overflows.

## Fixed

| Page | Size | Problem | Fix |
|---|---|---|---|
| `/vacancies` and the other list pages | all | the page scrolled to the table as it opened, so "Filters" started above the screen | scroll to the table only when its top is already above the view (`ScrollUtils.ts`) |

## Fixed in the drafts, to paste into the CMS

| Page | Size | Problem | Draft |
|---|---|---|---|
| `/` | all | card title "Notes on vacancies and companies" cut off | `docs/pages/homepage.md` |
| `/` | phone | the text of the blue top block touches its edges | `docs/pages/homepage.md` |
| `/auth/register` | all | the top bar says "How sign-up works" | `docs/pages/auth-register.md`: `title` is "Sign up" |

## Open

| Page | Size | Problem | Where to fix |
|---|---|---|---|
| `/dashboard`, `/vacancies`, `/sources`, `/notes`, `/companies`, `/grab-logs` | all | the top bar has no title: it comes from the CMS page, and the local CMS has none for them | new CMS pages, or a fallback title in the code |
| burger menu | all | the application's links under the divider have no icons and are not aligned with the CMS items above | code (`HeaderNavigationExtension`, `navigation-drawer.html.twig`) |

## Checks

`vue-tsc` and ESLint pass.

## Not checked

The live site, dialogs, the account menu on the right, menus other than the burger menu, the expanded notes of a vacancy and a filled notes list (the demo account has no notes). Article images and the `article-2 Slug` link from the earlier check were not looked at again.
