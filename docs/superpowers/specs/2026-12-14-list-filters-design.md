# One filter bar for all list pages

## Why

The Notes, Companies, Sources and Grab logs pages still have the closed filter panel that the Vacancies page dropped (see 2026-12-14-vacancy-filters-design.md).

## Approaches

- **Copy the Vacancies component four times**: quick to start, but every fix would be made five times.
- **One shared filter bar used by all five pages** (chosen).

## Design

The bar has the search (always visible), `Filters (n)`, the page's action button, the total number of rows, a removable chip per active filter and `Clear all`.

| Page | Behind `Filters` | Action button |
|---|---|---|
| Vacancies | Vacancy, Created, Resume and Deadline groups, as before | Create |
| Notes | Company | none |
| Companies | nothing, so no `Filters` button | none |
| Sources | Is Active?, From, To (both were labelled "Start Day") | Create |
| Grab logs | Source, Created At From, Created At To | All None Viewed Vacancies |

With one group there are no group headings and no phone accordion.

## Constraints

Tables, stores, API and URL parameters stay as they are.
