# Dashboard Last 30 Days Chart Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a "Last 30 Days Resume Sent" chart to the Dashboard under "Vacancy Status", and rename that one to "All-Time Daily Resume Sent".

**Architecture:** `DashboardResumeSentDaily.vue` gets a `title` and an optional `days` prop, and `DashboardPage.vue` uses it twice with the daily entries it already loads.

**Tech Stack:** Vue 3, Vuetify 4, `vue3-apexcharts`.

**Spec:** `docs/superpowers/specs/2026-12-15-dashboard-last-30-days-chart-design.md`

## Global Constraints

- Only the two files below change; no backend or API change.
- Card titles, exact: `Last 30 Days Resume Sent` (under `Vacancy Status`), `All-Time Daily Resume Sent` (last).
- Titles inside the charts, exact: `Resume Sent, Last 30 Days` and `All-Time Resume Sent by Day`.
- Empty texts, exact: `No resumes sent in the last 30 days.` and `No resumes sent yet.`
- 30 days means today and the 29 days before.
- The project has no frontend test runner: the test is a temporary browser script in `tests/_output/` (git-ignored, deleted afterwards). It answers `/api/dashboards/*` itself and writes nothing to the database.
- Commit only when asked.

## Review Focus

- History of 1 or 2 days: the 30-day chart still spans 30 days.
- Resumes sent only more than 30 days ago: the 30-day card shows its empty text, the all-time chart is drawn.
- A resume sent 29 days ago is in the 30-day chart, one sent 30 days ago is not.
- Two charts from one component: each keeps its own data and title, no duplicate HTML `id`.
- 390px: no sideways scrolling; value labels on in the 30-day chart, off in the all-time chart.

---

### Task 1: Last 30 days chart

**Files:**
- Modify: `assets/js/page/dashboard-page/component/dashboard/DashboardResumeSentDaily.vue`
- Modify: `assets/js/page/dashboard-page/component/DashboardPage.vue`
- Test: browser script in `tests/_output/browser/`

**Interfaces:**
- Consumes: `ResumeSentDashboardInfo[]` (`date`, `resumeSent`), one entry per day, oldest first, ending today.
- Produces: `DashboardResumeSentDaily` props `title: string` (required), `days?: number`, `items`, `height`.

- [x] **Step 1: Write the browser check** at 390 and 1440px, time zone `Europe/Kyiv`, asserting for each case:
  - card titles in order: `Vacancy Status`, `Last 30 Days Resume Sent`, `Monthly Resume Sent`, `All-Time Daily Resume Sent`; the two chart titles;
  - 400 days of history: the 30-day axis has no label older than 29 days ago, the all-time axis does;
  - 2 days of history: the 30-day axis starts 29 days ago;
  - sends only 29 days ago → 30-day chart drawn; only 30 days ago → `No resumes sent in the last 30 days.` and the all-time chart drawn;
  - nothing sent ever → both empty texts and `No resumes sent yet.` in the monthly card;
  - no duplicate `id` among the chart wrappers; no page overflow; at 390px data labels exist in the 30-day chart and not in the all-time one.
- [x] **Step 2: Run it.** Expected: FAIL, no card `Last 30 Days Resume Sent`.
- [x] **Step 3: Implement** in `DashboardResumeSentDaily.vue`:
  - `shownItems`: `days ? items.slice(-days) : items`; series, y maximum and axis start use it.
  - axis start: `days ?? 14` days up to the last entry, set only when the first shown entry is later (the existing `shortHistoryStart` rule with a variable length).
  - phone `responsive` options: hide the toolbar as now; turn data labels off only when `days` is not set.
  - `title.text` from the prop; the wrapper's `id` and its style selector become a class.
- [x] **Step 4: Implement** in `DashboardPage.vue`: add the card under `Vacancy Status` with `:days="30"`; rename the existing card; `nothingSentRecently` checks the last 30 entries, after loading only, like `nothingSent`.
- [x] **Step 5: Run the check.** Expected: all pass. Look at the screenshots, then delete the script.
- [x] **Step 6: Run** `make yarn-lint && make yarn-type-check`. Expected: both pass with no warnings.
