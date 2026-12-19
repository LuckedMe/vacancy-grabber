# CMS pages

The pages the site asks the external CMS for (`lucked-me/cms-client-bundle`), and drafts to enter there by hand. `/` shows the page `homepage`, the list screens and the dashboard show their page under their own content, the `/auth/...` screens show their page with the form placed inside it, and `/<slug>` shows any other page (`CmsController`, route `web.cms`, template `src/Presentation/Resources/templates/web/cms/page/page.html.twig`).

| Page | Slug | URL | Access | Purpose | Draft | Translations |
|---|---|---|---|---|---|---|
| Homepage | `homepage` (marked as homepage) | `/` | public | What the product does, how it works, sign up / demo | [homepage.md](en_GB/homepage.md) | [uk_UA](uk_UA/homepage.md), [ru_UA](ru_UA/homepage.md) |
| About us | `about-us` | `/about-us` | public | Why the project exists and how it works | [about-us.md](en_GB/about-us.md) | [uk_UA](uk_UA/about-us.md), [ru_UA](ru_UA/about-us.md) |
| Contact us | `contact-us` | `/contact-us` | public | The contact form | [contact-us.md](en_GB/contact-us.md) | [uk_UA](uk_UA/contact-us.md), [ru_UA](ru_UA/contact-us.md) |
| Sitemap | `sitemap` | `/sitemap` | public | Tree of the site's pages | [sitemap.md](en_GB/sitemap.md) | [uk_UA](uk_UA/sitemap.md), [ru_UA](ru_UA/sitemap.md) |
| Log in | `auth-login` | `/auth/login` | public | Login form, demo account, way to sign up | [auth-login.md](en_GB/auth-login.md) | [uk_UA](uk_UA/auth-login.md), [ru_UA](ru_UA/auth-login.md) |
| Sign up | `auth-register` | `/auth/register` | public | Sign-up form and its steps: approval by an admin | [auth-register.md](en_GB/auth-register.md) | [uk_UA](uk_UA/auth-register.md), [ru_UA](ru_UA/auth-register.md) |
| Forgot password | `auth-forgot-password` | `/auth/forgot-password` | public | Reset link form: the link comes through Telegram | [auth-forgot-password.md](en_GB/auth-forgot-password.md) | [uk_UA](uk_UA/auth-forgot-password.md), [ru_UA](ru_UA/auth-forgot-password.md) |
| New password | `auth-reset-password` | `/auth/reset-password` | public (with a link) | New password form | [auth-reset-password.md](en_GB/auth-reset-password.md) | [uk_UA](uk_UA/auth-reset-password.md), [ru_UA](ru_UA/auth-reset-password.md) |
| Profile | `auth-profile` | `/auth/profile` | login | Profile form, Telegram linking and notifications | [auth-profile.md](en_GB/auth-profile.md) | [uk_UA](uk_UA/auth-profile.md), [ru_UA](ru_UA/auth-profile.md) |
| Dashboard | `dashboard` | `/dashboard` | login | Help for the charts | [dashboard.md](en_GB/dashboard.md) | [uk_UA](uk_UA/dashboard.md), [ru_UA](ru_UA/dashboard.md) |
| Vacancies | `vacancies` | `/vacancies` | login | Help for statuses, filters and notes | [vacancies.md](en_GB/vacancies.md) | [uk_UA](uk_UA/vacancies.md), [ru_UA](ru_UA/vacancies.md) |
| Sources | `sources` | `/sources` | login | How to add a search URL and grab it | [sources.md](en_GB/sources.md) | [uk_UA](uk_UA/sources.md), [ru_UA](ru_UA/sources.md) |
| Notes | `notes` | `/notes` | login | Help for notes | [notes.md](en_GB/notes.md) | [uk_UA](uk_UA/notes.md), [ru_UA](ru_UA/notes.md) |
| Companies | `companies` | `/companies` | login | Help for companies and their notes | [companies.md](en_GB/companies.md) | [uk_UA](uk_UA/companies.md), [ru_UA](ru_UA/companies.md) |
| Grab logs | `grab-logs` | `/grab-logs` | login | What a grab log shows | [grab-logs.md](en_GB/grab-logs.md) | [uk_UA](uk_UA/grab-logs.md), [ru_UA](ru_UA/grab-logs.md) |
| Articles | `article-*` | `/article-*` | public | Optional articles, type `article` | none needed | - |

An application screen still works while its page is missing, only without the text; a `/<slug>` address without a page answers 404.

The drafts live in one folder per language: `en_GB/` is the source text, a translation of a page goes to `uk_UA/<slug>.md` or `ru_UA/<slug>.md` with the same file name. The CMS serves the language asked for in `Accept-Language`, so enter each translation as that language's version of the same page (same slug).

This list and the drafts are maintained with the `/fix-cms-pages` skill.

## Importing

The CMS admin imports pages from a CSV file: one file per language, `;` as the delimiter, `"` as the enclosure, UTF-8 with BOM. Build the files from the drafts:

```bash
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py pages              # all pages
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py pages /auth/login  # one page
```

They are written to `docs/cms-import/pages_<locale>.csv` (one file per language: the CMS imports one language at a time) and checked first (lengths of the meta fields, no `{{`, sitemap values); one error and nothing is written.

1. In the CMS page list pick the language (`?tl=`) and use **Import**. Import `en_GB` first: only that file creates new slugs, in `uk_UA` and `ru_UA` an unknown slug is an error.
2. Every row is written with `active` = `1`, so imported pages are active at once; deactivate one in the list if it is not ready.
3. The CSV has no homepage and no `og_image`: mark `homepage` as the homepage and add images by hand.
4. Import the FAQs first ([docs/cms-faq](../cms-faq/README.md)). A page with a FAQ draft gets the FAQ embed of the CMS (`data-faq-slug` = the slug of the page) in its `sub_content` column; the `content` never holds it.
5. Clear the CMS cache (README, "CMS content cache").

## Authoring rules

- **Content is a Vue template.** `page.content` is printed with `|raw` inside the Vue app (`#app`) and compiled in the browser. Vuetify tags (`v-row`, `v-col`, `v-card`, `v-btn`, `v-alert`, ...) work, and plain HTML works too.
- **Never write `{{` or `}}`** in content: Vue evaluates it as an expression, and the page breaks or shows wrong text. Use `v-pre` on an element if it must show braces.
- **Embeddable components** are registered in `assets/js/helper/createApp.ts`:

  | Tag | What it does |
  |---|---|
  | `<faq faq-slug="…"></faq>` | A FAQ of the CMS as an accordion. The CMS writes it from the FAQ embed of `sub_content`: never type it into the content. Drafts: [docs/cms-faq](../cms-faq/README.md). |
  | `<sitemap></sitemap>` | The pages of the CMS sitemap as a tree of links, on the page `sitemap`. |
  | `<contact-us-form></contact-us-form>` | The contact form (Turnstile CAPTCHA, prefilled for logged-in users). Settings come from the page's `data-*` attributes, not from tag attributes. |
  | `<auth-login-form></auth-login-form>` | The login form, only on `auth-login`. |
  | `<auth-register-form></auth-register-form>` | The sign-up form (CAPTCHA), only on `auth-register`. |
  | `<auth-forgot-password-form></auth-forgot-password-form>` | The reset link request (CAPTCHA), only on `auth-forgot-password`. |
  | `<auth-reset-password-form></auth-reset-password-form>` | The new password form, only on `auth-reset-password`. |
  | `<auth-profile-form></auth-profile-form>` | The profile form, only on `auth-profile`. |

  The form components take no attributes. An `auth-*` screen shows its form itself when the page is missing or lacks the tag; `contact-us` has no such fallback. In the CMS editor a tag is inserted as the embed block that the drafts contain.

- **Links** use site paths (`/auth/register`, `/auth/login`, `/contact-us`), so they work on dev and production. In a translated draft the path carries the prefix of the language (`/uk-ua/auth/register`, `/ru-ua/contact-us`; the home of a language is `/uk-ua`), because the address names the language and a CMS text cannot adapt a link to the visitor. `/auth/logout`, `/api/...` and `/admin/...` have no prefix.
- **HTML comments** (`<!-- TODO: ... -->`) mark the spots that need the owner's details. They are invisible on the site, but fill them in or remove them before publishing.
- **Fields to fill in** for every page: `title`, `content`, `metaTitle` (up to 60 characters), `metaDescription` (up to 160 characters), `ogTitle`, `ogDescription`, `indexed`. `sources`, `relatedArticlesTitle` and `codeBlock` stay empty unless a page needs them.
- **Facts in the copy** come from the project: Djinni and DOU are the supported job boards; sign-up needs admin approval; the demo account `demo@example.com` / `demo` is recreated every day. Update the drafts when these change.
