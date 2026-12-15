# Source page: Companies-style layout

## Intent

`/sources` should look and behave like `/companies` and `/vacancies` on phone and desktop.

**Not in scope:** the filter bar, the dialogs, the API, new data or actions.

## Approaches

| | Row | Trade-off |
|---|---|---|
| **A (chosen)** | one description column with switch, name, URL and all buttons; the two dates beside it | same look as the other list pages; sorting by `Active` loses its header |
| B | the six columns kept, with stacking, alignment and icons added | smaller change, looks unlike the other pages |

## Design

```
desktop
 Source Description                                      Last Grabbed At   Created At
 [on/off]  Unity remote                                  2026-12-14        2026-12-01
           https://djinni.co/jobs/...
 [Grab] [Edit] [Delete]

phone
 Source Description
 [on/off]
 Unity remote
 https://djinni.co/jobs/...
 [Grab] [Edit] [Delete]
 Last Grabbed At                 2026-12-14
 Created At                      2026-12-01
```

- Only `SourcePage.vue` changes.
- As on Companies: stacked rows below 850px with the description on the full width, cells aligned to the top, tonal
  buttons with icons that wrap.
- The switch sits beside the name on a wide screen and above it when stacked, as the viewed switch does on Vacancies.
- The name links to the source. The URL is shown under it, also as a link, and breaks anywhere so that a long one does
  not widen the page.
- `Grab` stays disabled for an inactive source. The switch and the three buttons open the same dialogs as now.
- The description column keeps the key `name`, so sorting by name keeps working.
- Sorting by `Created At` stays. Sorting by `Active` is removed from the header and from `Sort by` on phones.

## Checks

- `make yarn-lint`, `make yarn-type-check`.
- Browser, at 390, 850 and 1440px: rows stacked below 850px; cells aligned to the top; no sideways scrolling, also in
  the table itself and with a long name and URL; `Grab` disabled for an inactive source; every dialog opens for the
  right row and cancelling restores the switch; sorting by name works.
