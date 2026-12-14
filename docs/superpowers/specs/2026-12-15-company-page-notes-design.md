# Company page: Vacancies-style layout and company notes

## Intent

`/companies` should look and behave like `/vacancies` on phone and desktop, and let the user add and read company notes
right in the list.

**Not in scope:** vacancy notes on this page, changes to the filter bar, the Notes page or the company note API, new
columns.

## Approaches

| | Where the note screens come from | Trade-off |
|---|---|---|
| **A (chosen)** | moved into a shared folder used by both pages | one copy; the Vacancies page changes and needs rechecking |
| B | imported from the Vacancies page as they are | few changes, but the Companies page would pass a fake vacancy and use another page's store |
| C | copied into the Companies page | Vacancies untouched, two copies of about 400 lines |

## Design

### Backend

- `GET` company collection returns `notes_count` for every company: the current user's notes on the company that have no
  vacancy, from the existing `NoteRepository::countByCompanyIds()`. A company without notes has `0`.
- Only the collection changes. No schema change.

### Shared company notes: `assets/js/component/general/company-notes/`

- The company note list, form and create dialog move here from the Vacancies page, with a small store holding the company
  note API calls. They take a company id, not a vacancy. The company note calls leave the Vacancies store.
- The Vacancies page uses them and behaves as before.

### Companies page

```
desktop
 Company Description                                                     Created At
 Acme Inc                                                                2026-12-01
 [Vacancies] [All Notes] [+ Add Company Note] [v Latest Notes: 3] [= Notes: 3]

phone
 Company Description
 Acme Inc
 [Vacancies] [All Notes]
 [+ Add Company Note]
 [v Latest Notes: 3] [= Notes: 3]
 Created At                  2026-12-01
```

- As on Vacancies: stacked rows below 850px with the description on the full width, cells aligned to the top, tonal
  buttons with icons that wrap.
- `Notes` becomes `All Notes` and still opens the Notes page.
- `Add Company Note` opens the create dialog. `Latest Notes` expands the company note list under the row. `Notes` opens
  the same list in a dialog. The last two are disabled at 0.
- Adding or deleting a note updates the counts without a page reload.

## Left to the builder

- Keep the existing note model and factory classes (`VacancyNote...`), although company notes now live outside the
  vacancy page.

## Checks

- API test: `notes_count` ignores another user's notes and notes that have a vacancy.
- `make lint`, `make yarn-lint`, `make yarn-type-check`, `api` and `unit` suites.
- Browser, at 390, 820 and 1440px, on both pages: add, edit and delete a company note; no sideways scrolling.
