# CMS page drafts: homepage, contact-us, about-us

## Context

The public pages of Vacancy Grabber come from the external CMS (`lucked-me/cms-client-bundle`):
- `/` is the page the CMS marks as `isHomepage` (the fake CMS in tests uses slug `home`).
- `/<slug>` is served by `CmsController` (`web.cms`), which renders `src/Presentation/Resources/templates/web/cms/page/page.html.twig`.

The user wants ready-to-paste content for three pages, written from what the project really does, and saved in `docs/pages/` so it can be entered in the CMS. Only docs are written; no code changes.

## Facts the copy is built on (from README, code)

- **Sources:** a source is a Djinni or DOU search URL. Grabbing imports new vacancies and updates the changed ones. A user can start up to 2 grabs per 15 minutes (`RATE_LIMIT_GRAB_*`), and cron also grabs on a schedule.
- **Vacancy tracking:** status, viewed flag, resume sent date, deadline, notes on the vacancy and on the company, companies list, grab log per run.
- **Dashboard:** vacancy status chart, plus monthly and daily resume-sent charts.
- **Telegram:**
  - a report after every grab
  - a bot with `/start`, `/grab` and `/contact`
  - password reset through Telegram
- **Accounts:** sign-up at `/auth/register` needs admin approval, and there is a profile page. A demo account `demo@example.com` / `demo` is recreated daily on the live server.
- **Contact us:**
  - the form is embedded as `<contact-us-form></contact-us-form>`
  - Turnstile CAPTCHA, and 30 messages per hour per IP
  - logged-in users get their name, email and Telegram username prefilled
  - the message goes to the admins in Telegram and is saved in the CMS

## CMS fields per page (`PageDetailsDTO`)

`slug`, `type` (page), `isHomepage`, `title`, `content` (HTML), `sources` (HTML), `relatedArticlesTitle`, `metaTitle`, `metaKeywords`, `metaDescription`, `ogTitle`, `ogDescription`, `ogImage`, `indexed`, sitemap frequency/priority.

## How the content is rendered

`content` is output with `|raw` inside `#app`, and Vue compiles it at runtime. So the content can use Vuetify tags (`v-row`, `v-card`, `v-btn`) and embed components such as `<contact-us-form>`. It must not contain `{{ }}`, which Vue would evaluate.

## Files to create

| File | Content |
|---|---|
| `docs/pages/README.md` | Index: the list of CMS pages with slug, purpose and links to the files below, plus authoring rules: `{{ }}` is forbidden, embeddable components, and which fields are required. |
| `docs/pages/homepage.md` | Field table (slug `home`, `isHomepage: true`, meta/OG texts) and `content` HTML. |
| `docs/pages/contact-us.md` | Field table (slug `contact-us`) and `content` HTML with `<contact-us-form>`. |
| `docs/pages/about-us.md` | Field table (slug `about-us`) and `content` HTML. |

Each page file has the same structure:
1. Purpose and URL.
2. A CMS fields table with the proposed values: title, metaTitle (≤ 60 characters), metaDescription (≤ 160 characters), keywords, OG title and description, indexed, sitemap priority.
3. The `content` block as an `html` code block, ready to paste.
4. `sources`, left empty unless needed.
5. Notes for editors.

### homepage content (outline)
- **Hero:** "Stop refreshing job boards" with a one-line value statement, plus "Sign up" (`/auth/register`) and "Try the demo" (`/login`, with the demo credentials) buttons.
- **How it works:** 3 steps:
  1. add a Djinni/DOU search URL as a source
  2. vacancies are grabbed on schedule or on demand
  3. track them and get Telegram reports
- **Feature cards:** sources and grabbing, vacancy tracking (status, resume sent, deadline), notes on vacancies and companies, dashboard, Telegram bot and reports, grab log.
- **Supported job boards:** Djinni and DOU.
- **Call to action:** sign up (needs admin approval), plus a link to `/contact-us`.

### contact-us content (outline)
- A short intro covering what to write about: questions, access requests, bug reports, new job board requests.
- `<contact-us-form></contact-us-form>`.
- What happens next: the message reaches the admins in Telegram, and logged-in users get their details prefilled.
- An alternative channel: the Telegram bot `/start`.

### about-us content (outline)
- The problem: job hunting across several boards, and losing track of where a resume was sent.
- What Vacancy Grabber is: a personal vacancy tracker, with the feature summary.
- How it works under the hood: scheduled grabbing, Telegram reports, rate limits to be polite to the job boards.
- Principles: your data stays in your account, accounts are approved by an admin, and it is open about which sources it uses.
- Call to action: links to sign up, the demo and contact-us.

No invented facts: no company name, team, founding date, prices or user counts. Spots that need the owner's details are marked with `<!-- TODO: ... -->` comments in the HTML, so they stay invisible on the site if left in.

## Out of scope

- Adding the pages to the header navigation or a footer.
- Creating the pages in the CMS itself; the user pastes the drafts there.
- Committing (only on request).

## Verification

- `ls docs/pages`: 4 files.
- Check that every URL in the drafts exists: `docker compose exec -T php-fpm php bin/console debug:router | grep -E "auth/register|/login"`.
- Check that no draft contains `{{` (`grep -n "{{" docs/pages/*.md` is empty).
- Optional preview: render the HTML through the fake CMS in a web test, or paste it into the CMS on dev.
