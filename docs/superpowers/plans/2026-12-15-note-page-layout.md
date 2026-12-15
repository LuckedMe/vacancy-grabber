# Note Page Layout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/notes` looks and behaves like the other list pages on phone and desktop.

**Architecture:** `NotePage.vue` gets the layout of `CompanyPage.vue`: one description column with company, note text and buttons, with the two dates beside it. Store, filters and API stay as they are.

**Tech Stack:** Vue 3, Vuetify 4, Pinia.

**Spec:** `docs/superpowers/specs/2026-12-15-note-page-layout-design.md`

## Global Constraints

- Only `assets/js/page/note-page/component/NotePage.vue` changes.
- Stacked rows below 850px, description on the full width, cells aligned to the top, tonal buttons with icons that wrap.
- Columns: `Note Description` (key `description`, not sortable), `Noted At` (key `noted_at`), `Created At` (key `created_at`); the two dates sortable as the API allows.
- Buttons `Vacancies` and `Company Notes`, only for a note with a company.
- No commits unless asked.
- The browser check uses the demo user (`demo@example.com` / `demo`, `https://vacancy-grabber.local`), creates its own company notes through `/api/companies/{id}/notes` and deletes them at the end.

## Review Focus

- A note with a 200-character word or URL, or a company name like it, at 390px and 850px: no sideways scrolling of the page or the table.
- A note without a company: no company name, no buttons, no empty link.
- A note with a company that has no site: the name is plain text.
- A long note of many lines: the whole text shows and the dates stay at the top.
- Sorting by `Noted At` with notes whose dates differ from their creation order: rows follow the noted date.

---

### Task 1: Description column layout

**Files:**
- Modify: `assets/js/page/note-page/component/NotePage.vue`
- Test: browser script in `tests/_output/` (git-ignored, deleted afterwards); the project has no frontend test runner.

**Interfaces:**
- Consumes: `NoteInfo` (`companyId`, `companyName`, `companyUrl`, `description`, `notedAt`, `createdAt`), `AppHtml`.
- Produces: table class `note-table`, cell classes `note-cell-<key>`.

- [x] **Step 1: Write the browser check** at 390, 850 and 1440px: three columns; rows stacked below 850px; description cell `vertical-align: top`; company, text and both buttons with icons in it; no overflow of `document.documentElement` or `.note-table .v-table__wrapper`; `Vacancies` and `Company Notes` hrefs carry `company=<id>`; sorting by each date header orders the rows; plus every case in Review Focus (for "without a company" rewrite the `/api/notes` response in the browser).
- [x] **Step 2: Run it.** Expected: FAIL, no `.note-table`.
- [x] **Step 3: Implement** after `CompanyPage.vue`: `stacked` (`width < 850`) replaces `xs`; `cellProps`; `#item.description` holds the whole row content; add `#item.noted_at` with `formatDateTime(entry.notedAt)`; the `company` and `actions` slots go away; the same `<style>` rules with `note-` names.
  - Company name, then `app-html` in a block with `min-width: 0` and `overflow-wrap: anywhere` (the block covers both).
  - Actions rendered with `v-if="entry.companyId"`. Icons: `Vacancies` `mdiBriefcase`, `Company Notes` `mdiNoteMultiple`.
- [x] **Step 4: Run the check.** Expected: all pass. Look at the screenshots, then delete the script and the test notes.
- [x] **Step 5: Run** `make yarn-lint && make yarn-type-check`. Expected: both pass with no warnings.
