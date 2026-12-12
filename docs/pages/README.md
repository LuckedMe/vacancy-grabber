# CMS pages

Drafts of the public pages of Vacancy Grabber, to be entered in the external CMS (`lucked-me/cms-client-bundle`). The site reads them at runtime: `/` shows the page marked as the homepage, and `/<slug>` shows any other page (`CmsController`, route `web.cms`, template `src/Presentation/Resources/templates/web/cms/page/page.html.twig`).

| Page | Slug | URL | Purpose | Draft |
|---|---|---|---|---|
| Homepage | `home` (marked as homepage) | `/` | What the product does, how it works, sign up / demo | [homepage.md](homepage.md) |
| Contact us | `contact-us` | `/contact-us` | The contact form | [contact-us.md](contact-us.md) |
| About us | `about-us` | `/about-us` | Why the project exists and how it works | [about-us.md](about-us.md) |

## Authoring rules

- **Content is a Vue template.** `page.content` is printed with `|raw` inside the Vue app (`#app`) and compiled in the browser. Vuetify tags (`v-row`, `v-col`, `v-card`, `v-btn`, `v-alert`, ...) work, and plain HTML works too.
- **Never write `{{` or `}}`** in content: Vue evaluates it as an expression, and the page breaks or shows wrong text. Use `v-pre` on an element if it must show braces.
- **Embeddable components** are registered in `assets/js/page/cms-page/entry.point.ts`:

  | Tag | What it does |
  |---|---|
  | `<contact-us-form></contact-us-form>` | The contact form (Turnstile CAPTCHA, prefilled for logged-in users). Settings come from the page's `data-*` attributes, not from tag attributes. |

- **Links** use site paths (`/auth/register`, `/auth/login`, `/contact-us`), so they work on dev and production.
- **HTML comments** (`<!-- TODO: ... -->`) mark the spots that need the owner's details. They are invisible on the site, but fill them in or remove them before publishing.
- **Fields to fill in** for every page: `title`, `content`, `metaTitle` (up to 60 characters), `metaDescription` (up to 160 characters), `ogTitle`, `ogDescription`, `indexed`. `sources`, `relatedArticlesTitle` and `codeBlock` stay empty unless a page needs them.
- **Facts in the copy** come from the project: Djinni and DOU are the supported job boards; sign-up needs admin approval; the demo account `demo@example.com` / `demo` is recreated every day. Update the drafts when these change.
