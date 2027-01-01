# FAQs for the CMS pages

Drafts of the FAQs of the CMS pages. **The slug of a FAQ is the slug of its page.** A page shows its FAQ through the FAQ embed in its `sub_content` field; the page CSV import fills it (see [docs/cms-pages](../cms-pages/README.md)).

| Page | en_GB | uk_UA | ru_UA | FAQ slug |
|---|---|---|---|---|
| Homepage | [homepage](en_GB/homepage.md) | [homepage](uk_UA/homepage.md) | [homepage](ru_UA/homepage.md) | `homepage` |
| Sign up | [auth-register](en_GB/auth-register.md) | [auth-register](uk_UA/auth-register.md) | [auth-register](ru_UA/auth-register.md) | `auth-register` |
| Log in | [auth-login](en_GB/auth-login.md) | [auth-login](uk_UA/auth-login.md) | [auth-login](ru_UA/auth-login.md) | `auth-login` |
| Forgot password | [auth-forgot-password](en_GB/auth-forgot-password.md) | [auth-forgot-password](uk_UA/auth-forgot-password.md) | [auth-forgot-password](ru_UA/auth-forgot-password.md) | `auth-forgot-password` |
| Profile | [auth-profile](en_GB/auth-profile.md) | [auth-profile](uk_UA/auth-profile.md) | [auth-profile](ru_UA/auth-profile.md) | `auth-profile` |
| Contact us | [contact-us](en_GB/contact-us.md) | [contact-us](uk_UA/contact-us.md) | [contact-us](ru_UA/contact-us.md) | `contact-us` |
| Vacancies | [vacancies](en_GB/vacancies.md) | [vacancies](uk_UA/vacancies.md) | [vacancies](ru_UA/vacancies.md) | `vacancies` |
| Sources | [sources](en_GB/sources.md) | [sources](uk_UA/sources.md) | [sources](ru_UA/sources.md) | `sources` |
| Dashboard | [dashboard](en_GB/dashboard.md) | [dashboard](uk_UA/dashboard.md) | [dashboard](ru_UA/dashboard.md) | `dashboard` |
| About us | [about-us](en_GB/about-us.md) | [about-us](uk_UA/about-us.md) | [about-us](ru_UA/about-us.md) | `about-us` |
| Sitemap | [sitemap](en_GB/sitemap.md) | [sitemap](uk_UA/sitemap.md) | [sitemap](ru_UA/sitemap.md) | `sitemap` |
| Notes | [notes](en_GB/notes.md) | [notes](uk_UA/notes.md) | [notes](ru_UA/notes.md) | `notes` |
| Companies | [companies](en_GB/companies.md) | [companies](uk_UA/companies.md) | [companies](ru_UA/companies.md) | `companies` |
| Grab logs | [grab-logs](en_GB/grab-logs.md) | [grab-logs](uk_UA/grab-logs.md) | [grab-logs](ru_UA/grab-logs.md) | `grab-logs` |

## Entering a FAQ

By CSV import (below), or by hand: in the CMS create a FAQ with the `slug` of its page and the `title` of the draft, and one item per question (the question is its title, the HTML block its content); enter each language as that language version of the same FAQ. Put the FAQ embed of the CMS editor, with this FAQ selected, into the `sub_content` of the page.

Answers are plain HTML (`p`, `ul`, `a`, `strong`): they are printed with `v-html`, so Vuetify tags and components do not work in them.

## Importing

The CMS imports FAQ items from a CSV file: `slug;faq_title;position;active;question;answer`, one file per language (no `id` column). A row is found by `slug` (the slug of the page) and `position`; the FAQ and the question are created when they do not exist, but only from the `en_GB` file, and updated when they do. In another language a missing FAQ or question is an error, so import `en_GB` first. Two questions of a FAQ at one position are an error. Nothing is deleted.

```bash
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py faq              # all FAQs, a file per language
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py faq /vacancies   # one FAQ
```

1. The files are `docs/cms-import/faq_<locale>.csv`; they are checked first (the same questions in every language, a question up to 255 characters, no `{{`); one error and nothing is written.
2. Import before the pages. In the FAQ list pick the language (`?tl=`) and use **Import CSV** with `;` / `"` as the delimiter and enclosure. Import `en_GB` first: it creates the FAQs and items, `uk_UA` and `ru_UA` add their texts to them.
3. Import the pages next ([docs/cms-pages](../cms-pages/README.md)): their `sub_content` holds the FAQ embed of the FAQ with the same slug. Clear the CMS cache afterwards.

## Facts in the answers

Recheck the answers when one of these changes, or when the server overrides it (`.env.prod.local`, crontab).

| Fact | Source |
|---|---|
| Hourly grabs from 08:00 to 20:00; demo account recreated every night | [docs/crontab.md](../crontab.md) |
| Demo account `demo@example.com` / `demo` | `app-dev:create-demo-user` command |
| 2 grabs per 15 minutes per user (web and bot) | `RATE_LIMIT_GRAB_*` in `.env` |
| Laravel Ukraine can not be grabbed: the site refuses the server, its sources are inactive | `migrations/2027/Version20270101194029.php`, `isActivationLocked` in `assets/js/page/source-page/types/itemsGrabberOptions.ts` |
| Password of at least 8 characters | `RegisterRequest`, `ResetPasswordRequest` |
| Reset link: 30 minutes, once, 3 per hour; Telegram connect link: 15 minutes, once | `User` entity, `config/packages/rate_limiter.yaml` |
| Sign-up limit per address, one hour window | `config/packages/rate_limiter.yaml` |
| Scheduled report only with notifications on and something new or changed | `GrabAllSourcesConsoleCommand` |
| A change of title, salary or description writes a note and marks the vacancy not viewed | `VacancySynchronizer` |
| Contact form: name, email and message required, Telegram optional | `ContactUsRequest` |
