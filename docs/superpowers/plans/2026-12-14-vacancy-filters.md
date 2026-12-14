# Vacancy Filters Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan.

**Goal:** Search is always visible on `/vacancies`, the other filters sit behind a `Filters (n)` button, and active filters show as chips.

**Architecture:** `VacancyPageFilters.vue` owns the whole top block and is always mounted. One list of field definitions (key, label, type, options, group) drives both the panel and the chips. The store and the events to the page stay as they are.

**Tech Stack:** Vue 3, Vuetify 4, Pinia.

**Spec:** docs/superpowers/specs/2026-12-14-vacancy-filters-design.md

## Global Constraints

- Change only `VacancyPageFilters.vue` and the top of `VacancyPage.vue`; no store, API or URL parameter change.
- Groups: Vacancy (Status, Source, Company, Is Viewed?), Created (From, To), Resume (Is Resume Sent?, Sent From, Sent To), Deadline (Is Dead Line?, From, To).
- 4 fields to a row on desktop, 2 on a tablet; a phone (`xs`) shows group names and one open group.
- Chip text `Label: value`, e.g. `Company: BAZU`, `Created from: 2026-12-01`. `n` does not count the search text.
- No frontend unit test runner in the project: the test is a browser script (`tests/_output/`, git-ignored, deleted afterwards).

## Review Focus

- A URL that already has filters: chips show names, not ids, and the panel stays closed.
- A value the option list does not know (`?company=<unknown>`): the chip shows the raw value and can be closed.
- Clearing the search field with its ✕: the list reloads without the search.
- A server validation error on a panel field (`?startDay=abc`): the panel opens and shows it.
- 390px: no sideways scrolling, also with several chips.

## Task 1: Top bar, chips and panel

**Files:** Modify `assets/js/page/vacancy-page/component/VacancyPageFilters.vue`, `assets/js/page/vacancy-page/component/VacancyPage.vue:2-31`.

**Interfaces:** the component keeps its emits `filters:submit`, `filters:update`, `filters:reset`, `create:button`; it takes over the row count (`vacancyPageStore.paginator.total`).

- [ ] Step 1: write the browser check: at 390, 820 and 1440px the search field and `Filters` button are there while the panel is closed; set Status; chip `Status: Pending`, `Filters (1)`, `status` in the URL; close the chip; open a URL with filters; Clear all; search and clear it; the Review Focus cases.
- [ ] Step 2: run it. Expected: FAIL, no `Filters` button.
- [ ] Step 3: implement.
- [ ] Step 4: run the check (all pass), `make yarn-lint`, `make yarn-type-check`; look at the screenshots.
- [ ] No commit unless asked.
