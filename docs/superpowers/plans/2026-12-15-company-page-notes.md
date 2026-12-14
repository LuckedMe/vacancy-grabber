# Company Page Notes Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/companies` looks and behaves like `/vacancies` on phone and desktop, with company notes in the list.

**Architecture:** The company collection returns `notes_count`. The company note list, form and create dialog move from the Vacancies page into a shared folder with their own Pinia store, keyed by company id. `CompanyPage.vue` follows the layout of `VacancyPage.vue` and uses them.

**Tech Stack:** Symfony 8.1, Doctrine ORM, Codeception 5, Vue 3 / Vuetify / Pinia.

**Spec:** `docs/superpowers/specs/2026-12-15-company-page-notes-design.md`

## Global Constraints

- `notes_count`: the current user's notes on the company that have no vacancy; `0` without notes. No schema change.
- No change to the filter bar, the Notes page, the company note API or the columns.
- Stacked rows below 850px, description on the full width, cells aligned to the top, tonal buttons with icons that wrap.
- Button labels, in order: `Vacancies`, `All Notes`, `Add Company Note`, `Latest Notes: n`, `Notes: n`.
- Keep the `VacancyNote...` model and factory classes.
- No commits: the project commits only when asked.
- Run commands in Docker (`docker compose exec -T ...`).
- Before this work the `api` suite has one known failure, `CmsNavigationCest:headerBarRendersTheCmsMainNavigation`; leave it.

## Review Focus

- Deleting a company's last note while its row is expanded or its dialog is open: the list goes, the count shows 0, both buttons are disabled.
- Adding a note while the row is expanded: the list shows it without a page reload.
- Deleting in the `Notes` dialog: the dialog stays on the same company and its count updates.
- Cancelling `Add Company Note`, then opening it for another company: the note goes to the second company.
- 390px with a long company name and all five buttons: no sideways scrolling.

---

### Task 1: `notes_count` in the company collection

**Files:**
- Modify: `src/Application/Company/DTO/CompanyInfoDTO.php`, `src/Application/Company/DTOFactory/CompanyInfoDTOFactory.php`, `src/Application/Company/MessageHandler/Query/GetCompanyCollectionHandler.php`
- Modify: `tests/_data/schemas/company/company.collection.json`
- Test: `tests/Suite/Api/Company/CollectionCest.php`

**Interfaces:**
- Consumes: `NoteRepository::countByCompanyIds(?Uuid $userId, array $companyIds): array` (`[companyId => ['total' => n]]`, already excludes vacancy notes).
- Produces: `CompanyInfoDTOFactory::fromEntity(Company $entity, int $notesCount = 0): CompanyInfoDTO`; JSON key `notes_count` (integer) on every collection item.

- [x] **Step 1: Write the failing test** `collectionCountsOwnCompanyNotes`. Arrange two companies (`CompanyFactory`) and a logged-in user. On the first company store: two own company notes, one company note of another user, one own vacancy note attached to the company (build them as `CompanyNoteCest::storeNote` does). The second has none. `GET /api/companies`, then assert by company id that `notes_count` is `2` and `0`.
- [x] **Step 2:** Add `notes_count` (`"type": "integer"`) to the schema's `properties` and `required`.
- [x] **Step 3: Run** `docker compose exec -T php-fpm ./vendor/bin/codecept run api Company/CollectionCest`. Expected: FAIL, no `notes_count`.
- [x] **Step 4: Implement.** DTO property `int $notesCount`, `#[SerializedName('notes_count')]`, group `company_collection` only. The handler counts once for the whole page, skipping the call when the page is empty, as `GetVacancyCollectionHandler` does; cast the total to `int`.
- [x] **Step 5: Run** the same command. Expected: PASS.

### Task 2: Move company notes into a shared folder

**Files:**
- Create in `assets/js/component/general/company-notes/`: `store.ts`, `CompanyNotesList.vue`, `CompanyNoteForm.vue`, `CompanyNoteCreateDialog.vue`
- Delete from `assets/js/page/vacancy-page/component/`: `vacancy-item-notes/VacancyItemCompanyNotesList.vue`, `form/VacancyItemCompanyNoteForm.vue`, `dialog/VacancyItemCompanyNoteCreateDialog.vue`
- Modify: `assets/js/page/vacancy-page/store.ts`, `component/VacancyPage.vue`, `component/dialog/VacancyItemNoteListDialog.vue`

**Interfaces:**
- Produces: `useCompanyNotesStore` (id `company-notes-store`) with `loading` and `loadCompanyNoteCollection`, `loadCompanyNoteDetails`, `createCompanyNote`, `updateCompanyNote`, `patchCompanyNote`, `deleteCompanyNote`, signatures and loading behaviour as in the vacancy store today.
- Produces: `<company-notes-list :company-id="string" @deleted>`.
- Produces: `<company-note-create-dialog v-model:dialog="boolean" :company-id="string" @confirmed @canceled>`.
- `CompanyNoteForm.vue` keeps the props `id` (company id), `noteId` and its events.

- [x] **Step 1:** Move the three components and the six store functions. Change only imports, the store used and the `item: VacancyInfo` prop, which becomes `companyId: string`. Keep the list's style block. The create success message becomes "Company note was successfully added".
- [x] **Step 2:** Point `VacancyPage.vue` and `VacancyItemNoteListDialog.vue` at the new components, passing `entry.companyId` / `item.companyId`; remove the six functions from the vacancy store.
- [x] **Step 3: Run** `make yarn-lint && make yarn-type-check`, then `grep -rn "VacancyItemCompanyNote\|vacancy-item-company-note" assets/js`. Expected: both pass; grep prints nothing.
- [x] **Step 4:** Browser check on `/vacancies` (local demo user, Selenium container, script in `tests/_output/`): add, edit and delete a company note from the expanded row and from the `Notes` dialog, at 390, 820 and 1440px. Expected: each succeeds; the counts update; no sideways scrolling; no test note is left.

### Task 3: Company page layout and note actions

**Files:**
- Create: `assets/js/page/company-page/component/dialog/CompanyNotesDialog.vue`
- Modify: `assets/js/page/company-page/component/CompanyPage.vue`
- Modify: `assets/js/model/company/CompanyInfo.ts`, `assets/js/model-factory/company/CompanyInfoFactory.ts`

**Interfaces:**
- Consumes: `notes_count` (Task 1); `company-notes-list` and `company-note-create-dialog` (Task 2).
- Produces: `CompanyInfo.notesCount: number` (last constructor argument, required in the Yup schema).
- Produces: `<company-notes-dialog v-model:dialog="boolean" :item="CompanyInfo" @deleted @canceled>`, built like `VacancyItemNoteListDialog.vue`, title `Company Notes`.

- [x] **Step 1:** Write the browser check for `/companies` at 390, 820 and 1440px: the five labels in order; `Latest Notes: 0` and `Notes: 0` disabled; rows stacked at 390 and 820, a table at 1440; `scrollWidth <= clientWidth`; every case in Review Focus. Run it. Expected: FAIL, no `Add Company Note`.
- [x] **Step 2:** Add `notesCount` to the model and factory.
- [x] **Step 3:** Layout in `CompanyPage.vue`, copying from `VacancyPage.vue`: `stacked` (`width < 850`) instead of `xs`, `cellProps` with classes `company-cell-<key>`, table class `company-table`, the stacked `<style>` rule for `.company-cell-description`, `flex-wrap` on the actions when stacked. Remove the commented-out templates.
- [x] **Step 4:** Buttons and notes: `item-value="id"`, expanded rows with `company-notes-list` (rendered only while `notesCount > 0`, `:key="entry.notesCount"`, `:colspan="columns.length"`), both dialogs. Icons: `Vacancies` `mdiBriefcase`, `All Notes` `mdiNoteMultiple`, the rest as on Vacancies. After a create or delete, reload the collection, and give an open dialog the reloaded company, as the watcher in `VacancyPage.vue` does.
- [x] **Step 5: Run** the browser check. Expected: all pass. Look at the screenshots, then delete the script and the test notes.
- [x] **Step 6: Final check:** `make lint`, `make yarn-lint`, `docker compose exec -T php-fpm ./vendor/bin/codecept run unit`, `docker compose exec -T php-fpm php -d memory_limit=-1 ./vendor/bin/codecept run api`, `bash .claude/skills/ddd-structure/scripts/check.sh`. Expected: all pass except the known failure.
