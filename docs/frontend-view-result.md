# Frontend view check

Result of `/fix-frontend-view`, 2026-12-14: every dialog on `/vacancies` and `/sources`. Local site, demo user. Sizes: 360x640, 390x844, 844x390 (phone sideways), 820x1180, 1440x900.

All 13 dialogs that can be opened fit the screen, are centered and keep their buttons visible at every size.

## Fixed

| Where | Size | Problem | Fix |
|---|---|---|---|
| all dialogs | phone | cut off at the right edge, "Confirm" out of reach | sizing defaults in `AppConfirmDialog.vue` |
| all dialogs | tablet, desktop | narrow and left of the center | 640px wide, centered |
| dialogs with a long title | phone | title cut off with "..." | title wraps |
| create and edit vacancy, create and edit source, add note, add details | phone, phone sideways | little room for the form | full screen (`form` prop of `AppConfirmDialog`) |
| all dialog forms | all | form narrower than the dialog | width-limiting wrapper removed |
| vacancy, source and details forms | from 600px | long single column or uneven wrapping | short fields side by side |
| "Add Details" | all | note template links ran together, 20px high | one link per line, taller links |
| "Grab source" | all | stray backtick after the question | removed |

Short confirmations (delete, viewed, status, resume sent, grab, activate) stay as popups on phones.

## Note list dialog

The "Notes" button is enabled again, so this dialog was checked too: on phones the table was wider than the dialog and "Delete" was cut off. Notes are now stacked blocks below 600px (`VacancyItemVacancyNotesList.vue`).

## Open

From the previous check, not checked again: no top bar title on the login pages (no CMS page for them locally); burger menu links without icons and not aligned; drafts `docs/pages/homepage.md` and `auth-register.md` to paste into the CMS.

## Checks

`vue-tsc` and ESLint pass. Not checked: `VacancyItemNoteDialog` (not used anywhere), confirming or saving, validation messages, opened dropdowns and date pickers, real touch devices with the keyboard open.
