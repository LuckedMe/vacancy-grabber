# Source Page Layout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/sources` looks and behaves like `/companies` and `/vacancies` on phone and desktop.

**Architecture:** `SourcePage.vue` gets the layout of `CompanyPage.vue`: one description column holding the switch, name, URL and buttons, with the two dates beside it. Store, filters and dialogs stay as they are.

**Tech Stack:** Vue 3, Vuetify 4, Pinia.

**Spec:** `docs/superpowers/specs/2026-12-15-source-page-layout-design.md`

## Global Constraints

- Only `assets/js/page/source-page/component/SourcePage.vue` changes.
- Stacked rows below 850px, description on the full width, cells aligned to the top, tonal buttons with icons that wrap.
- Columns: `Source Description` (key `name`), `Last Grabbed At` (not sortable), `Created At`.
- The description column keeps the key `name`: it is the field the API sorts by.
- No commits unless asked.
- The browser check uses the demo user (`demo@example.com` / `demo`, `https://vacancy-grabber.local`), never confirms `Grab` or `Delete`, and leaves the sources as it found them.

## Review Focus

- A long URL or name without spaces at 390px and 850px: no sideways scrolling of the page or the table.
- Cancelling the dialog the switch opens: the switch returns to its old position.
- Confirming it: `Grab` of that row follows the new state without a reload.
- After sorting by name, a button opens its dialog for the row it sits in.
- A source that was never grabbed: the date cell shows no `Invalid Date`.

---

### Task 1: Description column layout

**Files:**
- Modify: `assets/js/page/source-page/component/SourcePage.vue`
- Test: browser script in `tests/_output/` (git-ignored, deleted afterwards); the project has no frontend test runner.

**Interfaces:**
- Consumes: the existing `handleDialogActivator(action: string, activatorItem: SourceInfo | null)` and the five dialogs.
- Produces: table class `source-table`, cell classes `source-cell-<key>`.

- [x] **Step 1: Write the browser check** at 390, 850 and 1440px: three columns; rows stacked below 850px; description cell `vertical-align: top`; the row holds the switch, the name link, the URL link and `Grab`, `Edit`, `Delete` with icons; no overflow of `document.documentElement` or `.source-table .v-table__wrapper`, also after putting a 200-character unbroken string into the name and URL; sorting by name by header click (desktop) orders the rows; `Sort by` (390px) does not offer `Active`; plus every case in Review Focus.
- [x] **Step 2: Run it.** Expected: FAIL, no `.source-table`.
- [x] **Step 3: Implement** after `CompanyPage.vue`: `stacked` (`width < 850`) replaces `xs`; `cellProps`; `#item.name` holds the whole row content; the `url`, `active`, `action-grab` and `actions` slots and the commented header go away; `item-value="id"`; the same scoped-by-class `<style>` rules with `source-` names.
  - Switch and text: a flex row that wraps (`d-flex align-center ga-4` when not stacked, a plain block when stacked); name and URL stacked in one block with `min-width: 0` and `overflow-wrap: anywhere`.
  - Icons: `Grab` `mdiDownload`, `Edit` `mdiPencil`, `Delete` `mdiDelete`. `Grab` keeps colour `secondary` and `:disabled="!entry.active"`.
  - Dialogs get `sourcePageStore.items[index]` as today.
- [x] **Step 4: Run the check.** Expected: all pass. Look at the screenshots, then delete the script.
- [x] **Step 5: Run** `make yarn-lint && make yarn-type-check`. Expected: both pass with no warnings.
