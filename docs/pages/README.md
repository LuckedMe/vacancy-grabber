# CMS pages

The pages the site asks the external CMS for (`lucked-me/cms-client-bundle`), and drafts to enter there by hand. `/` shows the page `homepage`, the list screens and the dashboard show their page under their own content, the `/auth/...` screens show their page with the form placed inside it, and `/<slug>` shows any other page (`CmsController`, route `web.cms`, template `src/Presentation/Resources/templates/web/cms/page/page.html.twig`).

| Page | Slug | URL | Access | Purpose | Draft |
|---|---|---|---|---|---|
| Homepage | `homepage` (marked as homepage) | `/` | public | What the product does, how it works, sign up / demo | [homepage.md](homepage.md) |
| About us | `about-us` | `/about-us` | public | Why the project exists and how it works | [about-us.md](about-us.md) |
| Contact us | `contact-us` | `/contact-us` | public | The contact form | [contact-us.md](contact-us.md) |
| Log in | `auth-login` | `/auth/login` | public | Login form, demo account, way to sign up | [auth-login.md](auth-login.md) |
| Sign up | `auth-register` | `/auth/register` | public | Sign-up form and its steps: approval by an admin | [auth-register.md](auth-register.md) |
| Forgot password | `auth-forgot-password` | `/auth/forgot-password` | public | Reset link form: the link comes through Telegram | [auth-forgot-password.md](auth-forgot-password.md) |
| New password | `auth-reset-password` | `/auth/reset-password` | public (with a link) | New password form | [auth-reset-password.md](auth-reset-password.md) |
| Profile | `auth-profile` | `/auth/profile` | login | Profile form, Telegram linking and notifications | [auth-profile.md](auth-profile.md) |
| Dashboard | `dashboard` | `/dashboard` | login | Help for the charts | missing |
| Vacancies | `vacancies` | `/vacancies` | login | Help for statuses, filters and notes | missing |
| Sources | `sources` | `/sources` | login | How to add a search URL and grab it | missing |
| Notes | `notes` | `/notes` | login | Help for notes | missing |
| Companies | `companies` | `/companies` | login | Help for companies and their notes | missing |
| Grab logs | `grab-logs` | `/grab-logs` | login | What a grab log shows | missing |
| Articles | `article-*` | `/article-*` | public | Optional articles, type `article` | none needed |

An application screen still works while its page is missing, only without the text; a `/<slug>` address without a page answers 404.

This list and the drafts are maintained with the `/fix-cms-pages` skill.

## Authoring rules

- **Content is a Vue template.** `page.content` is printed with `|raw` inside the Vue app (`#app`) and compiled in the browser. Vuetify tags (`v-row`, `v-col`, `v-card`, `v-btn`, `v-alert`, ...) work, and plain HTML works too.
- **Never write `{{` or `}}`** in content: Vue evaluates it as an expression, and the page breaks or shows wrong text. Use `v-pre` on an element if it must show braces.
- **Embeddable components** are registered in `assets/js/helper/createApp.ts`:

  | Tag | What it does |
  |---|---|
  | `<contact-us-form></contact-us-form>` | The contact form (Turnstile CAPTCHA, prefilled for logged-in users). Settings come from the page's `data-*` attributes, not from tag attributes. |
  | `<auth-login-form></auth-login-form>` | The login form, only on `auth-login`. |
  | `<auth-register-form></auth-register-form>` | The sign-up form (CAPTCHA), only on `auth-register`. |
  | `<auth-forgot-password-form></auth-forgot-password-form>` | The reset link request (CAPTCHA), only on `auth-forgot-password`. |
  | `<auth-reset-password-form></auth-reset-password-form>` | The new password form, only on `auth-reset-password`. |
  | `<auth-profile-form></auth-profile-form>` | The profile form, only on `auth-profile`. |

  The components take no attributes. An `auth-*` screen shows its form itself when the page is missing or lacks the tag; `contact-us` has no such fallback. In the CMS editor a tag is inserted as the embed block that the drafts contain.

- **Links** use site paths (`/auth/register`, `/auth/login`, `/contact-us`), so they work on dev and production.
- **HTML comments** (`<!-- TODO: ... -->`) mark the spots that need the owner's details. They are invisible on the site, but fill them in or remove them before publishing.
- **Fields to fill in** for every page: `title`, `content`, `metaTitle` (up to 60 characters), `metaDescription` (up to 160 characters), `ogTitle`, `ogDescription`, `indexed`. `sources`, `relatedArticlesTitle` and `codeBlock` stay empty unless a page needs them.
- **Facts in the copy** come from the project: Djinni and DOU are the supported job boards; sign-up needs admin approval; the demo account `demo@example.com` / `demo` is recreated every day. Update the drafts when these change.
