# Laravel Ukraine source grabber: design

## Context

The app grabs vacancies from DOU and Djinni only. Add a third grabber for laravelukraine.com, so a user can add a source such as
`https://laravelukraine.com/jobs/format-remote/employment-full-time/tech-symfony` and get its vacancies like any other.

**Branch:** `source-grabber-laravelukraine` (from `main`). Commit only when asked.

## Design (spec)

**Site facts (checked 2027-01-01):** the list is server-rendered HTML (no JS or token needed), 8 vacancies on the URL above, longer lists page with `?page=N`, a page past the end has no cards. robots.txt allows these addresses.

**Approaches:**
- **A. List page only (chosen by the user):** description is the short Ukrainian summary on the card. One request per page, same as DOU.
- B. Also open each vacancy page (JSON-LD `JobPosting`) for the full text. One more request plus 3 s per vacancy. Rejected.

**Field mapping**, one card = `article[data-track-kind="vacancy"][data-track-section="listing"]`:

| `GrabbedVacancy` | From the card |
|---|---|
| `externalId` | number in `wire:key="vacancy-1112"` |
| `url` | `data-card-link` |
| `title` | `h2 a` |
| `description` | the summary `p` next to the `h2` |
| `salary` | text of the `span` holding `i.fa-sack-dollar` (e.g. `₴25 000-127 000`), else `null` |
| company name | `span[data-company-chip]`, else `company: null` |
| company url | `https://laravelukraine.com/companies/<slug>`, slug from the chip link's `/company-<slug>`, else `null` |

Not in scope: database migration (`grabber` is `VARCHAR`), demo user sources, full descriptions, other job sites.

Enum case: `LaravelUkraine = 'laravel-ukraine'`, shown as `Laravel Ukraine`.
