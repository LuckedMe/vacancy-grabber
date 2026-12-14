# Shared List Filters Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan.

**Goal:** all five list pages use one filter bar.

**Architecture:** `component/general/list-filters/ListFilters.vue` holds what `VacancyPageFilters.vue` does now. Each `<Page>PageFilters.vue` only loads its option lists, defines its groups and passes its store.

**Spec:** docs/superpowers/specs/2026-12-14-list-filters-design.md

## Global Constraints

- No store, API or URL parameter change; the pages keep listening to `filters:submit`, `filters:update`, `filters:reset` (and `create:button`).
- Behaviour of the Vacancies bar stays as it is.

## Review Focus

- A page with no filters (Companies): no `Filters` button, search and `Clear all` still work.
- `/notes?company=<id>` (the link on the Companies page): chip shows the company name.
- A validation error on a hidden field opens the panel.
- 390px: no sideways scrolling, also with the long Grab logs button.

## Task 1: Shared bar, used by Vacancies

**Files:** create `assets/js/component/general/list-filters/{ListFilters.vue,types.ts}`; modify `VacancyPageFilters.vue`.

**Interfaces:** `ListFilters` props `filters: object`, `errors: ErrorValidation`, `loading: boolean`, `total: number | null`, `groups: FilterGroup[]`; emits `submit`, `update`, `reset`; slot `actions`. `FilterGroup = {title: string, fields: FilterField[]}`, `FilterField = {key: string, label: string, chip?: string, items?: {value: string, title: string}[]}` (no `items`: a date).

- [ ] Browser check for all five pages at 390, 820, 1440px; run it: FAIL on the four old pages.
- [ ] Move the bar into `ListFilters.vue`.

## Task 2: Notes, Companies, Sources, Grab logs

**Files:** the four `*PageFilters.vue` and `*Page.vue` (top block only).

- [ ] Rewrite the wrappers, replace the expansion panels, move the Grab logs button into the `actions` slot.
- [ ] Browser check passes; `make yarn-lint`, `make yarn-type-check`; look at the screenshots. No commit unless asked.
