# Frontend view check

Result of `/fix-frontend-view`, 2026-12-14. A report, not a CMS page draft. Sizes: phone 390px, tablet 820px, desktop 1440px; signed in as the demo user.

## Fixed

| Page | Size | Problem | Fix |
|---|---|---|---|
| CMS pages with related articles | all | articles shown as raw JSON, page about 9000px wide | cards with title, short description and "Read more" |
| `/vacancies` | phone, tablet | table about 1217px wide, scrolled sideways | stacked rows below 1280px, with "Sort by" |
| `/sources`, `/companies`, `/grab-logs`, `/notes` | phone | table scrolled sideways | stacked rows below 600px |
| list pages | phone | "Filters" box narrower than the screen | full width, the button under it |
| `/dashboard` | phone | chart toolbar over the chart title | no toolbar below 600px |
| CMS pages and articles | phone | 20% of the width lost to side margins | full width below 600px (also uncuts the "Telegram username" label on `/contact-us`) |

## Live site

Checked on <https://vacancy-grabber.lucked.me/> with screenshots only, before the fixes were deployed: it had the table, filter, chart and margin problems above. Its `/about-us` has no related articles, so the JSON did not show there.

## Open

- Article images do not load: the CMS sends paths that exist only on the CMS host. The cards leave such an image out; the single article page shows a broken one.
- The local CMS has an article with the slug `article-2 Slug` (with a space): its "Read more" answers 404. Correct it in the CMS.
- Vacancies scrolls to the table when it opens, so on a phone the "Filters" box starts above the screen.

## Not checked

Dialogs and menus that open on click, the expanded notes of a vacancy and a filled notes list (the demo account has no notes).
