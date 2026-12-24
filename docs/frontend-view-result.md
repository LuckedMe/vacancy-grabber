# Frontend view check

Result of `/fix-frontend-view`, 2026-12-24: `/vacancies` only, four requested changes. Local site, demo user, at 390, 820 and 1440px.

No page overflow or sideways scroll at any of the three sizes.

## Fixed

| Where | Size | Problem | Fix |
|---|---|---|---|
| vacancy description, stacked layout | phone, tablet | "externalId" and "salary" ran on in one line with the company and source | one span for both, on its own line under the company and source (`d-block` when stacked) |
| vacancy buttons | phone | the table scrolled sideways (376px in 326px), text and buttons cut off: the button pairs could not wrap | `flex-wrap` on the pairs; a button that does not fit goes to the next line |
| "viewed" switch | all | the switch had no label | "Viewed" before it, on the same line |

The desktop screenshot still shows externalId and salary in one line with the company.

Not checked: dialogs and menus.
