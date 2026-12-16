# FAQs for the CMS pages

Drafts of the FAQs to create in the CMS by hand. A page shows one with `<faq faq-id="…"></faq>`; the drafts in [docs/pages](../pages/README.md) already hold the tag with a `TODO-<slug>` id.

| Page | en_GB | uk_UA | ru_UA | CMS FAQ id |
|---|---|---|---|---|
| Homepage | [homepage](en_GB/homepage.md) | [homepage](uk_UA/homepage.md) | [homepage](ru_UA/homepage.md) | TODO |
| Sign up | [auth-register](en_GB/auth-register.md) | [auth-register](uk_UA/auth-register.md) | [auth-register](ru_UA/auth-register.md) | TODO |
| Log in | [auth-login](en_GB/auth-login.md) | [auth-login](uk_UA/auth-login.md) | [auth-login](ru_UA/auth-login.md) | TODO |
| Forgot password | [auth-forgot-password](en_GB/auth-forgot-password.md) | [auth-forgot-password](uk_UA/auth-forgot-password.md) | [auth-forgot-password](ru_UA/auth-forgot-password.md) | TODO |
| Profile | [auth-profile](en_GB/auth-profile.md) | [auth-profile](uk_UA/auth-profile.md) | [auth-profile](ru_UA/auth-profile.md) | TODO |
| Contact us | [contact-us](en_GB/contact-us.md) | [contact-us](uk_UA/contact-us.md) | [contact-us](ru_UA/contact-us.md) | TODO |
| Vacancies | [vacancies](en_GB/vacancies.md) | [vacancies](uk_UA/vacancies.md) | [vacancies](ru_UA/vacancies.md) | TODO |
| Sources | [sources](en_GB/sources.md) | [sources](uk_UA/sources.md) | [sources](ru_UA/sources.md) | TODO |
| Dashboard | [dashboard](en_GB/dashboard.md) | [dashboard](uk_UA/dashboard.md) | [dashboard](ru_UA/dashboard.md) | TODO |

## Entering a FAQ

1. The live site must be deployed with the FAQ feature (`/api/cms/faqs/<id>`); without it the tag shows nothing.
2. In the CMS create a FAQ with the `title`, and one item per question: the question is its title, the HTML block its content. Enter each language as that language version of the same FAQ.
3. Replace `TODO-<slug>` in the page content with the id of the FAQ (letters, digits, `-` and `_`, at most 64), and write the id in the table above.
4. Save the page, open its source in the CMS and check that the editor kept the `<faq>` tag and its `faq-id`.

Answers are plain HTML (`p`, `ul`, `a`, `strong`): they are printed with `v-html`, so Vuetify tags and components do not work in them.

## Facts in the answers

Recheck the answers when one of these changes, or when the server overrides it (`.env.prod.local`, crontab).

| Fact | Source |
|---|---|
| Hourly grabs from 08:00 to 20:00; demo account recreated every night | [docs/crontab.md](../crontab.md) |
| Demo account `demo@example.com` / `demo` | `app-dev:create-demo-user` command |
| 2 grabs per 15 minutes per user (web and bot) | `RATE_LIMIT_GRAB_*` in `.env` |
| Password of at least 8 characters | `RegisterRequest`, `ResetPasswordRequest` |
| Reset link: 30 minutes, once, 3 per hour; Telegram connect link: 15 minutes, once | `User` entity, `config/packages/rate_limiter.yaml` |
| Sign-up limit per address, one hour window | `config/packages/rate_limiter.yaml` |
| Scheduled report only with notifications on and something new or changed | `GrabAllSourcesConsoleCommand` |
| A change of title, salary or description writes a note and marks the vacancy not viewed | `VacancySynchronizer` |
| Contact form: name, email and message required, Telegram optional | `ContactUsRequest` |
