# Vacancy filters: search always visible

## Why

Open, the filter panel is 1542px tall on a phone and 1074px on a tablet, Search is its last field, and a closed panel does not show which filters are active.

## Approaches

- **A. Tidy the panel** (better grid, Search first): smallest change, still a long form on a phone, active filters still hidden.
- **B. Search always visible, the rest behind a Filters button** (chosen): fixes all four problems and keeps the filtering logic.
- **C. Side drawer**: keeps the list visible on desktop, most work, unlike the other list pages.

## Design

**Top bar**, always visible: the search field (Enter or its search icon submits), a `Filters (n)` button, `Create`, and the total number of rows. `n` counts the active filters without the search text. On a phone the search field takes its own line.

**Chips** under the bar, one per active filter, with the label and the readable value (`Company: BAZU`, `Created from: 2026-12-01`). Closing a chip clears that filter and reloads. `Clear all` does what Reset does now.

**Filter panel**, closed by default, opened and closed by the button, in four groups:

| Group | Fields |
|---|---|
| Vacancy | Status, Source, Company, Is Viewed? |
| Created | From, To |
| Resume | Is Resume Sent?, Sent From, Sent To |
| Deadline | Is Dead Line?, From, To |

Desktop shows all groups, four fields to a row; a tablet two to a row; a phone shows the group names and opens one at a time. Fields apply on change, as now. A validation error on a field in the closed panel opens it.

## Constraints and non-goals

- Only `VacancyPageFilters.vue` and the top of `VacancyPage.vue` change. No change to the store, the API, the URL parameters or what the filters do.
- The other list pages (Notes, Companies, Sources, Grab logs) stay as they are for now.

## Check

`make yarn-lint`, `make yarn-type-check`, and in the browser at 390, 820 and 1440px: search, open the panel, set a filter, remove its chip, clear all, open a URL that already has filters.
