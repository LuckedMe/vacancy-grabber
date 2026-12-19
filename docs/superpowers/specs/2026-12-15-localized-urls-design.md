# Localized URLs: design

Status: implemented and merged into `main`. Later changes, and where the built version differs from the text below, are in "As built" at the end.

## Intent

The web pages are served in three languages (`en_GB` default, `uk_UA`, `ru_UA`, env `LOCALES`), but one address shows
a different language to different people. The address should say which language it is.

| Language | Home | About us | Contact us |
|---|---|---|---|
| `en_GB` (default) | `/` | `/about-us` | `/contact-us` |
| `uk_UA` | `/uk-ua` | `/uk-ua/about-us` | `/uk-ua/contact-us` |
| `ru_UA` | `/ru-ua` | `/ru-ua/about-us` | `/ru-ua/contact-us` |

The default language has no prefix. Any other language is its locale in lowercase with `-` instead of `_`.
The same holds for every web page: app screens (`/uk-ua/vacancies`), auth pages (`/uk-ua/auth/login`) and CMS pages
(`/uk-ua/<slug>`).

## Decision: the URL decides

A web URL is shown in the language it names, whatever the user saved, the cookie says or the browser sends.
`/vacancies` is English, `/uk-ua/vacancies` is Ukrainian. There are no redirects between them.

The only address that adapts is `/` (see below). Gains: one language per address, so the page can be cached and
indexed per language; a link means the same to everyone.

## Goals

- Every web page has one address per language, in the form above.
- Links produced by the application (Twig, Vue, redirects, the menu, Telegram) point to the address of the language
  of the page or of the recipient.
- A language switch moves to the same page in the other language.
- Search engines can tell the versions apart (`hreflang`, canonical).
- A new language costs one entry in the env var `LOCALES` and nothing else (as built; first planned as one line in `config/routes.yaml`).

## Non-goals, anti-goals

- No change to the API (`/api/...`), the Sonata admin (`/admin`), the Telegram webhook, `/lucked-me-cms-client/...`
  and `/auth/logout`: they stay unprefixed.
- No automatic rewriting of links inside CMS content. The editor writes `/uk-ua/...` in the Ukrainian text.
- No sitemap work: the application has none.
- Anti-goal: an old unprefixed link that worked yesterday must keep working (English). Nothing may answer 500 or loop
  on an unknown prefix: `/de-de/...` is a 404.

## Approaches considered

1. **Symfony localized route prefix on the web controllers (chosen).** One import in `config/routes.yaml` with
   `prefix: {en_GB: '', uk_UA: '/uk-ua', ru_UA: '/ru-ua'}`. Symfony makes a route per language named
   `<name>.<locale>` with `_locale` set to the exact locale and `_canonical_route` set to `<name>`; the URL generators
   (PHP and FOS JS routing) pick the variant of the current locale. Costs: three things need hand work, see below.
2. Per-route attributes `#[Route(path: ['en_GB' => ..., 'uk_UA' => ...])]` on each of the 15 web controllers: the same
   result, repeated 15 times; a new language edits every controller.
3. A custom route loader and URL generator: more code of our own for nothing extra.

## Design

**Routes.** The web controllers (`src/Presentation/*/Controller/Web`, 15 classes) are imported on their own with the
localized prefix; the API controllers keep the plain import. The CMS catch-all `/{slug}` stays last in the file and is
localized the same way (`/uk-ua/{slug}`). The homepage `/uk-ua` is matched before any `/{slug}`, so `uk-ua` and `ru-ua`
are reserved slugs (documented, no regex). `/auth/logout` is a single unprefixed route because the firewall matches one
fixed path.

**One rule for the prefix.** A small pure class in `Application/Shared/Locale` turns a locale into its path prefix
(default: empty; other: `/` + lowercase, `_` to `-`). It is used by the password reset link and by the page that tells
the Vue app the prefixes (`data-locale-prefixes` on `<html>`, next to `data-locales`). A guard test checks that
the routes agree with it for every locale of `LOCALES` (as built: `config/routes_web.php` builds the prefixes with that class, see "As built").

**Language of a request.** For a web route the route's `_locale` wins (`LocaleSubscriber` already ranks it first;
the second listener already skips such requests). For `/api` and other routes without `_locale` nothing changes, with
one addition: the Vue `HttpClient` sends the language of the page in a header and the subscriber ranks that header
first for API requests, so a message in an API answer matches the page a user is looking at.

**The root.** `/` shows English, except that a visitor who chose a language is sent to the home of it: with a `locale`
cookie, a saved profile language, or (neither) a first `Accept-Language` language in `LOCALES`, answer 302 to `/uk-ua`.
A visitor whose choice is the default language stays on `/`. Every other URL is literal.

**Switching.** `switchLocale` still remembers the language (cookie, profile), then goes to the same path with the prefix
swapped (query and hash kept) instead of reloading. A page view also refreshes the cookie to the language of its URL,
so `/` and API calls follow the last language viewed.

**Login.** `MainAuthenticator` checks `_route === 'web.auth.login'`; a localized route is named
`web.auth.login.uk_UA`, so it must check `_canonical_route`. After a successful login the user lands on their saved
language's address (`web.dashboard` generated with `_locale` of the user).

**Links out of the page.** Telegram's password reset link gets the prefix of the user's language (the handler is in the
Application layer and may not use the router: it uses the pure class above). The navigation extensions already
call the router and follow the current language.

**SEO.** The layout adds `<link rel="alternate" hreflang="uk-UA">` for each language, an `x-default` for English, and
a canonical link, built from `_canonical_route` and its parameters for each `_locale`.

**Text and docs.** The uk and ru drafts in `docs/cms-pages/` get `/uk-ua/...` and `/ru-ua/...` links; `fix-translations`
(`check.py` section D, SKILL.md step 3) and `fix-cms-pages` expect the prefix; README ("Languages", "Add a language")
describes URLs and how to add a language. The CMS entries are made by hand by the editor (same as now).

**Access rules.** The literal paths in `security.yaml` (`^/auth/(...)`, `^/about-us$`, `^/contact-us$`, `^/article-.*`,
`^/$`) accept an optional language prefix (as built: one generic pattern `(/[a-z]{2}-[a-z]{2})?`, and later only the restricted paths are listed, see "As built").

## Decided by me (change if wrong)

- `/` is the one adaptive address (above); it is the only redirect.
- An API header carries the page language; a page view refreshes the `locale` cookie.
- hreflang and canonical are included.
- Logout stays unprefixed.
- The uk and ru CMS text links are written by hand and guarded by `check.py`, not rewritten by code.

## Left to the builder

Exact class and test names, the header name, how the Twig alternates function is shaped, the `security.yaml` regex
generation, and the order of tasks.

## Risks to test (for the plan's Review Focus)

- Login still works on `/uk-ua/auth/login` and `/auth/login` (the authenticator, the form post).
- Unknown prefix `/de-de`, uppercase `/uk-UA`, and `/uk-ua/` with a slash: 404 or a clean redirect, never 500.
- `/uk-ua` is the Ukrainian home, not a CMS page called `uk-ua`.
- The firewall: a guest on `/uk-ua/vacancies` is sent to the login of the same language.
- The password reset link of a Ukrainian user opens `/uk-ua/auth/reset-password#token` and the form still reads the token.
- Existing unprefixed API and web tests stay green with no change.

## As built

What differs from the text above, in the order it happened.

- **Routes.** The import of the web controllers has `exclude` lists and `trailing_slash_on_root: false` (the home of a
  language is `/uk-ua`, not `/uk-ua/`); logout and the CMS catch-all are imported on their own. The matcher sets the
  request attribute `_route` to the plain name (`web.homepage`) and drops `_canonical_route`, so the code reads `_route`.
- **Language of a request.** The route `_locale`, then (for `/api` only) the header `X-Locale`, then the signed-in
  user's language, the cookie `locale`, `Accept-Language`, `DEFAULT_LOCALE`. `/` is the only adaptive address.
- **Router locale of the Vue app** is the full locale (`uk_UA`), not the bare language: the routes are named `web.x.uk_UA`.
- **CMS menu** items of type "Link" get the prefix of the page's language in `CmsNavigationExtension`; the links inside
  the text of a CMS page are still written by hand.
- **Access rules** (`security.yaml`): the pattern is `(/[a-z]{2}-[a-z]{2})?`, any language, no list to keep. An address
  that no rule matches is public, so only what is restricted is listed (`/admin`, `/api`, `/auth/profile`, the docs).
  A prefix that is no language has no route and answers 404.
- **Routes from the environment (a28a5ad).** The prefix map is no longer written in `config/routes.yaml`: YAML cannot
  take it from the environment (the languages are the keys). `config/routes_web.php` builds it from `LOCALES` and
  `DEFAULT_LOCALE` with `LocalePathPrefix` (through `LocalizedRoutePrefixes`) and imports the web controllers and the
  CMS catch-all, which stays last. The routes are compiled into the cache, and the production image warms it at build
  time with the committed `.env`: `bin/console app:routes:check-locales` fails when the compiled routes do not answer a
  language of `LOCALES`, and `bin/deploy.sh` runs it. After a change of `LOCALES`: `cache:clear`, in production rebuild
  the image.
- **Unknown single-segment addresses** such as `/de-de` are 404 (the shape of a prefix is public); other unknown slugs
  still send a guest to the login, as before.
- **Deferred:** menu links lose the prefix when a page was requested by POST; the cookie `locale` is written on a first
  page view without a consent step; `<html lang="uk_UA">` is not valid BCP 47; the canonical link drops the query string;
  `/` has no `Vary` header (matters only behind an HTML cache or CDN).
