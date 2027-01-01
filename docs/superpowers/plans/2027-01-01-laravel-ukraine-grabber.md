# SourceGrabber LaravelUkraine: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans (recommended here) or superpowers:subagent-driven-development, with superpowers:test-driven-development.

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

## Global constraints

- Enum case `LaravelUkraine = 'laravel-ukraine'`, shown as `Laravel Ukraine`.
- Grabber lives in `src/Infrastructure/SourceGrabber`, extends `AbstractSourceGrabber`, uses `HttpClientInterface`, `cleanText()` and `GRAB_DELAY`. It is tagged automatically (`config/services.yaml`), so `TaggedGrabberProvider` needs no change.
- Tests are Codeception and never reach the real site (`MockHttpClient`, as in `DjinniSourceGrabberTest`).
- Everything runs in Docker (`docker compose exec -T php-fpm ...`); the stack must be up.

## Review focus

1. Card without salary or company: imported with `null`, no exception from `DomCrawler` on an empty node.
2. Source URL with a query, `#fragment` or its own `page=`: pages are still requested correctly.
3. Source with no vacancies: `[]`, one request.
4. Pagination that shows only a window of page links: all pages are read, and the loop always ends (cap 20).
5. Changed site markup / a card without `wire:key`: `externalId` is `null`, so the importer skips it instead of duplicating.

## Task 0: branch and documents

- [ ] `git switch -c source-grabber-laravelukraine`
- [ ] Save the Design section to `docs/superpowers/specs/2027-01-01-laravel-ukraine-grabber-design.md` and this plan to `docs/superpowers/plans/2027-01-01-laravel-ukraine-grabber.md`.

## Task 1: the grabber

**Files:**
- Modify: `src/Domain/Source/Entity/SourceGrabber.php` (new case)
- Create: `src/Infrastructure/SourceGrabber/LaravelUkraineSourceGrabber.php`
- Create: `tests/Suite/Unit/Infrastructure/LaravelUkraineSourceGrabberTest.php`
- Create: `tests/_data/laravel-ukraine/listing.html` (2-3 cards cut from the real page with their real markup: one with salary, one without, one without a company)

**Interfaces** (same shape as `DjinniSourceGrabber`):
`const SourceGrabber GRABBER = SourceGrabber::LaravelUkraine`, `grab(string $url): array`, `grabPage(string $url, int $page): array`, `parseVacancy(Crawler $node): GrabbedVacancy`, `parseCompany(Crawler $node): ?GrabbedCompany`.

- [ ] Write failing tests:
  - `testCardIsParsed`: `externalId === '1112'`, `url === 'https://laravelukraine.com/jobs/truelabel-senior-php-software-engineer'`, `title === 'Senior PHP Software Engineer'`, description starts with `Шукаємо Senior PHP-розробника`, `company->name === 'TrueLabel'`, `company->url === 'https://laravelukraine.com/companies/truelabel'`.
  - `testSalaryAndCompanyAreOptional`: salary `₴25 000-127 000` on one card, `null` on another; `company === null` on the card without a chip.
  - `testPageNumberIsAddedToTheSourceUrl` (data provider): plain URL → `...?page=2`; `?x=1` → `?x=1&page=2`; `#jobs` dropped; existing `page=5` replaced.
  - `testAllPagesAreRead`: page 1 links to `?page=2`, page 2 has no `page=3` link → exactly 2 requests, results of both.
  - `testEmptyListIsOneRequest`: `[]`, 1 request.
- [ ] Run `docker compose exec -T php-fpm ./vendor/bin/codecept run unit Infrastructure/LaravelUkraineSourceGrabberTest`; expect FAIL (class missing).
- [ ] Implement. Page 1 is requested without `page`; after page N, go on only while the page has cards, links to `page=N+1`, and N < 20. `sleep(self::GRAB_DELAY)` after each request.
- [ ] Run the tests again; expect PASS.

## Task 2: choosing the grabber (app, API, admin)

**Files:**
- Modify: `assets/js/page/source-page/types/itemsGrabberOptions.ts` (`{value: 'laravel-ukraine', title: 'Laravel Ukraine'}`)
- Modify: `tests/Suite/Api/Source/OptionalGrabberCest.php`

The API validation (`#[EnumValues(SourceGrabber::class)]`) and `SourceAdmin` read the enum, so they need no change.

- [ ] Add an API test: PUT a source with `grabber: 'laravel-ukraine'` → 200 and the same value in the response.
- [ ] Add the Vue option.
- [ ] Run `codecept run api Source` and `make yarn-type-check`; expect PASS.

## Task 3: texts and docs

**Files:** `README.md` (intro, features, "add a source", architecture table), `docs/cms-pages/`, `docs/cms-faq/`, `docs/cms-import/`

- [ ] README: name Laravel Ukraine next to Djinni and DOU; say that only the short summary is saved.
- [ ] CMS drafts: update the job board lists and the "which boards" answers with the `/fix-cms-pages` skill, then translate (`/fix-translations`) and rebuild the CSV files. The live CMS changes only when you import those files.

## Verification

- [ ] `codecept run unit`, `codecept run api`, `make lint`, `bash .claude/skills/ddd-structure/scripts/check.sh` all pass.
- [ ] Live check in the dev app: add a source with the URL from Context and the grabber Laravel Ukraine, grab it. Expect about as many vacancies as the site shows, with title, summary, company and link.
- [ ] Grab it again: no duplicates and no "vacancy was changed" notes.
