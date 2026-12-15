# Note page: Companies-style layout

## Intent

`/notes` should look and behave like the other list pages on phone and desktop.

**Not in scope:** editing or deleting notes, the filter bar, the API.

## Approaches

| | Row | Trade-off |
|---|---|---|
| **A (chosen)** | one description column with company, note text and buttons; the two dates beside it | layout only, one file |
| B | the same plus `Edit` and `Delete` on each note | company and vacancy notes handled separately, possibly backend work |

## Design

```
desktop
 Note Description                                        Noted At       Created At
 Acme Inc                                                2026-12-14     2026-12-14
 Called back, interview on Friday.
 [Vacancies] [Company Notes]

phone
 Note Description
 Acme Inc
 Called back, interview on Friday.
 [Vacancies] [Company Notes]
 Noted At                  2026-12-14
 Created At                2026-12-14
```

- Only `NotePage.vue` changes.
- As on the other list pages: stacked rows below 850px with the description on the full width, cells aligned to the top,
  tonal buttons with icons that wrap.
- The company name links to its site when there is one.
- A long word or URL, in the company name or the note, breaks instead of widening the page.
- `Notes` is renamed `Company Notes`. It and `Vacancies` open the lists filtered by the company, as now. A note without a
  company shows no company name and no buttons.
- `Noted At` is a new column, sortable, showing the date the API already returns. Sorting by `Created At` stays.

## Checks

- `make yarn-lint`, `make yarn-type-check`.
- Browser, at 390, 850 and 1440px: rows stacked below 850px; cells aligned to the top; no sideways scrolling, also in the
  table itself and with a long unbroken word in a note; buttons lead to the filtered lists; sorting by both dates works.
