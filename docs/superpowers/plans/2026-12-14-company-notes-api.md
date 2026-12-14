# Company Notes API Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** REST endpoints for a user's notes on a company, used by the web app's company note form and list.

**Architecture:** Mirror the vacancy note slice (controller -> command/query -> handler -> voter -> `NoteRepository`) with a company id in place of the vacancy id. A company note is a `Note` with a company and no vacancy.

**Tech Stack:** Symfony 8.1, Doctrine ORM, Messenger bus, Codeception 5, Vue 3 / Pinia.

**Spec:** `docs/superpowers/specs/2026-12-14-company-notes-api-design.md`

## Global Constraints

- Path `/api/companies/{id}/notes[/{noteId}]`, both ids `Requirement::UUID`; route names `api.vacancy.company_note.{post,collection,details,put,patch,delete}`; `options: ['expose' => true]`.
- Controllers in `src/Presentation/Vacancy/Controller/Api/CompanyNote`, one `__invoke` each, `#[OA\...]` for every response code, as in `Api/Note`.
- No schema change. Reuse `CreateVacancyNoteRequest`, `UpdateVacancyNoteRequest`, `PatchVacancyNoteRequest`, `GetNoteCollectionRequest`, `VacancyNoteDTO`, `VacancyNoteCollectionDTO`, `VacancyNoteDTOFactory`.
- A note of another user, another company or a vacancy is 404. Unknown company is 404.
- No commits: the project commits only when asked. Keep the user's uncommitted changes.
- Test command: `docker compose exec -T php-fpm ./vendor/bin/codecept run api CompanyNote` (suite name is lower case).

## Review Focus

- PATCH with a property that is not `noted_at` or `description` (e.g. `user_id`): 422, not the 500 that an unmatched `match` gives.
- A vacancy note's id on a company route: 404, the note is unchanged.
- A description that is only HTML tags: 422, nothing stored.
- Unknown company id on create and on the collection: 404.
- Another user's note id on details, PUT, PATCH, DELETE: 404, the note is unchanged.

---

### Task 1: Create a company note

**Files:**
- Create: `tests/Factory/CompanyFactory.php`, `tests/Suite/Api/CompanyNote/CompanyNoteCest.php`
- Create: `src/Application/Vacancy/MessageHandler/Command/CreateVacancyCompanyNoteHandler.php`, `src/Application/Security/Voter/CompanyNoteVoter.php`
- Modify: `src/Application/Vacancy/Message/Command/CreateVacancyCompanyNoteCommand.php`, `src/Presentation/Vacancy/Controller/Api/CompanyNote/CreateVacancyCompanyNoteController.php`

**Interfaces:**
- Produces: `CompanyFactory` (Foundry, `instantiateWith(Instantiator::withConstructor()->alwaysForce())` as in `UserFactory`); `CompanyNoteVoter::{CREATE,LIST,VIEW,UPDATE,DELETE}` (values `COMPANY_NOTE_*`, same subject shape and rules as `VacancyNoteVoter`); `CreateVacancyCompanyNoteCommand(?Uuid $userId, Uuid $companyId, ?CarbonImmutable $notedAt, ?string $description)`; Cest helper `createNote(ApiTester $I, Uuid $companyId): string` returning the new note id.

- [ ] **Step 1: Write the failing tests** in `CompanyNoteCest`: `_before` creates a user and a company and logs in.
  - `createSuccess`: POST `{"noted_at":"2026-12-14","description":"<b>Fast</b> answer"}` -> 201; response `description` = `Fast answer`, `noted_at` starts `2026-12-14`; `notes` has a row with this company, this user, `vacancy` null.
  - `createUnauthorizedFailed`: 401. `createUnknownCompanyFailed`: random UUID -> 404. `createInvalidFailed`: `{}` -> 422; `{"noted_at":"2026-12-14","description":"<br>"}` -> 422, no row.
- [ ] **Step 2: Run them.** Expected: FAIL (the route is still `/api/vacancies/{id}/company-notes`).
- [ ] **Step 3: Implement.** Controller: route `api.vacancy.company_note.post`, `POST /api/companies/{id}/notes`, dispatches the company command, 201 with group `vacancy_note_details`. Handler: `CompanyRepository::findOneById` or `EntityNotFoundException` (`COMPANY.NOT_FOUND`, add the key to the `validators` translations if missing), voter `CREATE`, `Note::forCompany(...)`, `NoteRepository::save`, return `VacancyNoteDTO`.
- [ ] **Step 4: Run.** Expected: PASS.

### Task 2: List and read company notes

**Files:**
- Create: `Api/CompanyNote/GetVacancyCompanyNoteCollectionController.php`, `Api/CompanyNote/GetVacancyCompanyNoteDetailsController.php`
- Create: `Message/Query/GetVacancyCompanyNoteCollectionQuery.php`, `Message/Query/GetVacancyCompanyNoteDetailsQuery.php` and their handlers in `MessageHandler/Query/`
- Create: `src/Presentation/Vacancy/Factory/VacancyCompanyNoteCriteriaFactory.php`
- Modify: `src/Domain/Note/Repository/NoteCriteria.php`, `NoteRepository.php`, `src/Infrastructure/Doctrine/Repository/NoteDoctrineRepository.php`, the Cest

**Interfaces:**
- Consumes: Task 1.
- Produces: `NoteCriteria::$withoutVacancy` (`bool`, default `false`, adds `q.vacancy IS NULL`); `NoteRepository::findOneByUserIdAndNoteIdAndCompanyId(Uuid $userId, Uuid $noteId, Uuid $companyId): ?Note` (also without vacancy); `GetVacancyCompanyNoteDetailsQuery(?Uuid $userId, Uuid $companyId, Uuid $noteId)`; `fromCollectionRequest(?SecurityUser $user, Uuid $companyId, GetNoteCollectionRequest $request): NoteCriteria` (ignores `$request->company`, the path wins). The collection query has the same filters and `SORT_BY` as the vacancy one.

- [ ] **Step 1: Write the failing tests.**
  - `collectionSuccess`: own note on this company is listed; a note on another company, a vacancy note with this company set, and another user's note are not; `meta.paginator.total` = 1.
  - `collectionUnknownCompanyFailed`: 404.
  - `detailsSuccess`: 200 with `id`, `description`, `noted_at`. `detailsForeignFailed`: another user's note, another company's note and a vacancy note -> 404 each.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement** after the `Api/Note` controllers: routes `.collection` and `.details`, groups unchanged. The collection handler checks the company exists (404) before querying.
- [ ] **Step 4: Run.** Expected: PASS.

### Task 3: Update, patch and delete

**Files:**
- Create: `Api/CompanyNote/{Update,Patch,Delete}VacancyCompanyNoteController.php`, `Message/Command/{Update,Patch,Delete}VacancyCompanyNoteCommand.php` and their handlers
- Modify: the Cest

**Interfaces:**
- Consumes: `findOneByUserIdAndNoteIdAndCompanyId`, `CompanyNoteVoter`.
- Produces: the vacancy commands' constructors with `companyId` in place of `vacancyId`. Update and patch handlers return `VacancyNoteDTO`; delete returns `void` (204).

- [ ] **Step 1: Write the failing tests.**
  - `updateSuccess`: PUT new date and text -> 200, body has the new values.
  - `patchSuccess`: `{"properties":["description"],"description":"New"}` -> 200, `noted_at` unchanged.
  - `patchUnknownPropertyFailed`: `{"properties":["user_id"]}` -> 422.
  - `deleteSuccess`: 204, row gone.
  - `changeForeignFailed`: PUT, PATCH, DELETE on another user's note and on a vacancy note -> 404, row unchanged.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement** after the vacancy handlers; the patch handler rejects any property other than `notedAt` / `description` with `ValidationFailedException` before the `match`.
- [ ] **Step 4: Run** `codecept run api CompanyNote`, then `codecept run api` and `codecept run unit`, then `bash .claude/skills/ddd-structure/scripts/check.sh` and `make lint`. Expected: all pass.

### Task 4: Point the web app at the new routes

**Files:**
- Modify: `assets/js/page/vacancy-page/store.ts`, `assets/js/page/vacancy-page/component/vacancy-item-notes/VacancyItemCompanyNotesList.vue`

**Interfaces:**
- Consumes: route names from Tasks 1-3; store's `patchCompanyNote(companyId, noteId, data)`, `deleteCompanyNote(companyId, noteId)`.

- [ ] **Step 1:** In the store rename `api.company.note.details` to `api.vacancy.company_note.details`.
- [ ] **Step 2:** In the list call the company store actions with `props.item.companyId`; flash texts say "company note".
- [ ] **Step 3:** `make yarn-lint && make yarn-type-check`. Expected: pass.
- [ ] **Step 4:** In the browser (local demo user): add a company note, see it in the notes dialog, edit it, delete it, at 390px and 1440px. Expected: each succeeds; no test note is left.
