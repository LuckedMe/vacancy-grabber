# Grab logs page: list-page layout

## Intent

`/grab-logs` should look and behave like the other list pages on phone and desktop.

**Not in scope:** the filter bar with its `All None Viewed Vacancies` button, the API, new data.

## Approaches

| | Row | Trade-off |
|---|---|---|
| **A (chosen)** | a description column with source and button; the counters and date as columns | keeps sorting by the counters |
| B | everything in one column | closer to Companies, loses sorting by the counters |

## Design

```
desktop
 Grab Log Description      Company Created  Vacancy Created  Vacancy Updated  Created At
 Djinni                                  2               15                4  2026-12-14
 [See Grabbed Vacancies]

phone
 Grab Log Description
 Djinni
 [See Grabbed Vacancies]
 Company Created                                                           2
 Vacancy Created                                                          15
 Vacancy Updated                                                           4
 Created At                                                       2026-12-14
```

- Only `GrabLogPage.vue` changes.
- As on the other list pages: stacked rows below 850px with the description on the full width, cells aligned to the top,
  a tonal button with an icon that wraps.
- `See Grabbed Vacancies` is shown again, with the link it has in the code: the not yet viewed vacancies created on the
  day of the log, from all sources.
- A long source name breaks instead of widening the page.
- Sorting by `Company Created`, `Vacancy Created` and `Created At` stays.

## Checks

- `make yarn-lint`, `make yarn-type-check`.
- Browser, at 390, 850 and 1440px: rows stacked below 850px; cells aligned to the top; no sideways scrolling, also in the
  table itself and with a long source name; the button leads to the vacancies of the log's day; sorting works.
