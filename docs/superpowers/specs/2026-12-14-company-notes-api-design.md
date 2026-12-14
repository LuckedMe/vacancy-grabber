# Company notes API

Approved 2026-12-14.

## Intent

A user keeps notes about a company, not only about one vacancy. The web app already has the "Add Company Note" button, form and store calls; the API behind them is missing.

## Goals

- Six endpoints for the signed-in user's notes on a company: create, list, details, PUT, PATCH, delete.
- Controllers in `src/Presentation/Vacancy/Controller/Api/CompanyNote`, modelled on `Api/Note`.
- Edit and Delete work in the company notes list of the notes dialog.

Non-goals: no schema change, no change to the vacancy note API or to who may see companies.

## Approaches

1. **`/api/companies/{id}/notes`, `{id}` = company (chosen).** The URL names what the id is, and it is what `store.ts` sends.
2. `/api/vacancies/{id}/company-notes`, company taken from the vacancy. Needs the frontend changed and fails for vacancies without a company.

## Design

- Route names `api.vacancy.company_note.{post,collection,details,put,patch,delete}`, all exposed to JS. `store.ts` uses `api.company.note.details`; it is renamed.
- A company note is a `Note` with that company and no vacancy (`Note::forCompany()`).
- Commands, queries, handlers in `Application/Vacancy`; new `CompanyNoteVoter`. Request classes and `VacancyNoteDTO` / `VacancyNoteCollectionDTO` are reused.
- Any signed-in user may add a note to any company (companies are shared). A note is found only by its author; a note of another user, of another company or of a vacancy is 404, as the vacancy note API does it.
- API tests first.
