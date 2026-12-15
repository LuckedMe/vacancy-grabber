# Grab Log Page Layout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/grab-logs` looks and behaves like the other list pages on phone and desktop.

**Architecture:** `GrabLogPage.vue` gets a description column with the source and the restored `See Grabbed Vacancies` button; the counters and date stay as columns. Store, filters and API stay as they are.

**Tech Stack:** Vue 3, Vuetify 4, Pinia.

**Spec:** `docs/superpowers/specs/2026-12-15-grab-log-page-layout-design.md`

## Global Constraints

- Only `assets/js/page/grab-log-page/component/GrabLogPage.vue` changes.
- Stacked rows below 850px, description on the full width, cells aligned to the top, a tonal button with an icon that wraps.
- Columns: `Grab Log Description` (key `description`, not sortable), `Company Created`, `Vacancy Created`, `Vacancy Updated`, `Created At` (keys as now).
- The button keeps its current link: `web.vacancy` with `startDay`, `endDay` (the log's day) and `viewed=0`.
- No commits unless asked.
- The browser check uses the demo user (`demo@example.com` / `demo`, `https://vacancy-grabber.local`) and starts no grab.

## Review Focus

- A 200-character source name at 390px and 850px: no sideways scrolling of the page or the table.
- A log with no source: the cell shows the button and no `null`.
- A counter of 0: shows `0`, not an empty cell.
- A log without a date: no button, rather than a link to all unviewed vacancies.
- `All None Viewed Vacancies` in the filter bar still works and fits at 390px.

---

### Task 1: Description column and button

**Files:**
- Modify: `assets/js/page/grab-log-page/component/GrabLogPage.vue`
- Test: browser script in `tests/_output/` (git-ignored, deleted afterwards); the project has no frontend test runner.

**Interfaces:**
- Consumes: `GrabLogInfo` (`source`, `createdAt`, three counters), `filterUrlParams`, `formatDateUrl`.
- Produces: table class `grab-log-table`, cell classes `grab-log-cell-<key>`.

- [x] **Step 1: Write the browser check** at 390, 850 and 1440px: five columns; rows stacked below 850px; description cell `vertical-align: top` with the source and one button with an icon; the button's `href` holds `start_day`, `end_day` of the row's date and `viewed=0`; no overflow of `document.documentElement` or `.grab-log-table .v-table__wrapper`; sorting by both counters and the date; plus every case in Review Focus (for "no source", "no date", "0" and the long name rewrite the `/api/grab-logs` response in the browser).
- [x] **Step 2: Run it.** Expected: FAIL, no `.grab-log-table`.
- [x] **Step 3: Implement** as on the other list pages: `stacked` (`width < 850`) replaces `xs`; `cellProps`; `#item.description` holds source and button; the `source` and `actions` slots and the commented headers go away; `item-value="id"`; the same `<style>` rules with `grab-log-` names.
  - Source in a block with `min-width: 0` and `overflow-wrap: anywhere`.
  - Button rendered with `v-if="item.createdAt"`, icon `mdiBriefcase`.
- [x] **Step 4: Run the check.** Expected: all pass. Look at the screenshots, then delete the script.
- [x] **Step 5: Run** `make yarn-lint && make yarn-type-check`. Expected: both pass with no warnings.
