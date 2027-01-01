# Vacancy Grabber

Collects job vacancies from the sources you choose (Djinni, DOU, Laravel Ukraine), keeps them up to date and helps you track your applications: status, resume sent date, deadline and notes on vacancies and companies. New and changed vacancies are reported to you in Telegram. Several people can use one installation: they sign up, and an admin approves them.

**Backend**<br>
[![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![Symfony](https://img.shields.io/badge/Symfony-8.2-000000?logo=symfony&logoColor=white)](https://symfony.com)
[![Doctrine](https://img.shields.io/badge/Doctrine-ORM_3-FC6A31?logo=doctrine&logoColor=white)](https://www.doctrine-project.org/projects/orm.html)
[![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com)
[![JWT](https://img.shields.io/badge/JWT-auth-000000?logo=jsonwebtokens&logoColor=white)](https://jwt.io)
[![Telegram](https://img.shields.io/badge/Telegram-Bot-26A5E4?logo=telegram&logoColor=white)](https://core.telegram.org/bots)
[![Composer](https://img.shields.io/badge/Composer-2-885630?logo=composer&logoColor=white)](https://getcomposer.org)
[![Cloudflare Turnstile](https://img.shields.io/badge/Cloudflare-Turnstile-F38020?logo=cloudflare&logoColor=white)](https://developers.cloudflare.com/turnstile/)

**Frontend**<br>
[![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![Vuetify](https://img.shields.io/badge/Vuetify-4-1867C0?logo=vuetify&logoColor=white)](https://vuetifyjs.com)
[![Pinia](https://img.shields.io/badge/Pinia-4-FFD859?logo=pinia&logoColor=black)](https://pinia.vuejs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-6-3178C6?logo=typescript&logoColor=white)](https://www.typescriptlang.org)
[![Sass](https://img.shields.io/badge/Sass-SCSS-CC6699?logo=sass&logoColor=white)](https://sass-lang.com)
[![Webpack Encore](https://img.shields.io/badge/Webpack_Encore-7-8DD6F9?logo=webpack&logoColor=black)](https://symfony.com/doc/current/frontend/encore/index.html)
[![Node.js](https://img.shields.io/badge/Node.js-24-5FA04E?logo=nodedotjs&logoColor=white)](https://nodejs.org)
[![Yarn](https://img.shields.io/badge/Yarn-2C8EBB?logo=yarn&logoColor=white)](https://yarnpkg.com)

**Tooling and infrastructure**<br>
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://www.docker.com)
[![Traefik](https://img.shields.io/badge/Traefik-proxy-24A1C1?logo=traefikproxy&logoColor=white)](https://traefik.io)
[![Codeception](https://img.shields.io/badge/Codeception-5-1E1E1E)](https://codeception.com)
[![Selenium](https://img.shields.io/badge/Selenium-tests-43B02A?logo=selenium&logoColor=white)](https://www.selenium.dev)
[![ESLint](https://img.shields.io/badge/ESLint-4B32C3?logo=eslint&logoColor=white)](https://eslint.org)
[![PHP-CS-Fixer](https://img.shields.io/badge/PHP--CS--Fixer-code_style-777BB4?logo=php&logoColor=white)](https://cs.symfony.com)

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start)
- [Configuration](#configuration)
- [Usage](#usage)
- [Accounts](#accounts)
- [CMS pages and navigation](#cms-pages-and-navigation)
- [Languages](#languages)
- [Development](#development)
- [Testing](#testing)
- [Architecture](#architecture)
- [Telegram notifications](#telegram-notifications)
- [Scheduled jobs](#scheduled-jobs)
- [Deployment](#deployment)
- [Troubleshooting](#troubleshooting)
- [Documentation](#documentation)
- [License](#license)

## Features

- **Grabbing by source URL**: each source is a search/list URL with its grabber (Djinni, DOU or Laravel Ukraine); the grabber imports new vacancies and updates the ones that changed on the site. For Laravel Ukraine the description is the short summary from the list, not the full text. Grabs started by users are [rate limited](#grab-limit). A source may also be saved without a grabber or a URL; it is then never grabbed. The live server can not grab Laravel Ukraine, see [Laravel Ukraine](#laravel-ukraine).
- **Vacancy tracking**: statuses, resume sent date, deadline, companies, grab log per run. The vacancy list names each vacancy's source and links to the source's URL.
- **Notes** on a vacancy, or on a company so that they show at each of its vacancies, see [Notes](#notes).
- **Dashboards** with vacancy status and resume statistics.
- **Web app** (Vue 3) on top of a REST API secured with JWT, usable on phone, tablet and desktop, see [Lists](#lists), plus a **Sonata admin** at `/admin`.
- **Accounts**: sign-up with admin approval, a profile page, and password reset through Telegram.
- **CMS pages and menu**: page texts, SEO fields and the main menu come from an external CMS; the menu is a tree in the burger drawer. See [CMS pages and navigation](#cms-pages-and-navigation).
- **Forms placed by the CMS**: the login, sign-up, password and profile forms are components that the CMS page of the screen places among its own text, see [Embedded forms](#embedded-forms).
- **Sitemap**: the CMS page `/sitemap` shows the site's pages as a tree, see [Sitemap](#sitemap).
- **FAQs**: a CMS page shows the FAQ with its own slug as expandable questions, see [FAQ blocks](#faq-blocks).
- **Contact us**: a form embedded in the CMS page `/contact-us` that stores the message in the database, sends it to admins and supervisors in Telegram and saves a copy in the CMS.
- **Telegram**: reports of the scheduled grabs and of the grabs started in the bot, including failed ones, and a bot (`/start`, `/grab`, ...) working through a webhook. Its **Status** button shows the linked account and its sources.
- **Scheduled jobs** by cron (grabbing through the day, a nightly demo account reset) and **async processing** by a Symfony Messenger worker.

## Tech stack

| Layer | Technology | Version | Purpose |
|---|---|---|---|
| Backend | PHP, Symfony | 8.4, 8.2 | application, REST API, console, queues (Messenger) |
| Persistence | Doctrine ORM, MySQL | 3, 8.0 | entities with XML mappings, migrations |
| Admin | Sonata Admin | 4 | back office, two-step login with Google Authenticator |
| API auth | LexikJWTAuthenticationBundle, JWT refresh tokens | 3, 3 | login of the web app |
| CAPTCHA | Cloudflare Turnstile | - | protects sign-up, "forgot password" and "contact us" |
| Telegram | `luzrain/telegram-bot-bundle` | 2 | reports, bot commands (webhook), reset links |
| CMS | `lucked-me/cms-client-bundle` | dev-main | page content, main menu, CMS pages (`/<slug>`), saved contact messages |
| Frontend | Vue, Vuetify, Pinia, TypeScript | 3, 4, 4, 6 | web app |
| Languages | vue-i18n, Symfony Translation | 11, 8 | texts of the web app, server and Telegram messages in `en_GB`, `uk_UA`, `ru_UA`, see [Languages](#languages) |
| Charts | ApexCharts, `vue3-apexcharts` | 7, 1 | dashboard charts |
| Frontend build | Webpack Encore, Sass, Yarn on Node.js | 7, 1, 24 | assets |
| Tests | Codeception, Selenium | 5 | unit, api, web and browser tests |
| Code style | PHP-CS-Fixer, ESLint | 3, 10 | linting |
| Runtime | Docker Compose, Traefik | - | development and production |

## Quick start

### Prerequisites

- Docker with the Compose plugin, `make`, `git`
- A local reverse proxy that routes `*.vacancy-grabber.local` by `VIRTUAL_HOST` (nginx-proxy style). `docker-compose.yaml` expects two **external** Docker networks: `reverse-proxy` and `shared-smtp`. If you do not have them yet:
  ```bash
  docker network create reverse-proxy
  docker network create shared-smtp
  ```
- The host name in `/etc/hosts`:
  ```
  127.0.0.1  vacancy-grabber.local
  ```

### Install

```bash
git clone git@github.com:LuckedMe/vacancy-grabber.git
cd vacancy-grabber
```

`.env` defaults to production, so create `.env.local` before the first run:

```bash
cat > .env.local <<'ENV'
APP_ENV=dev
MESSENGER_TRANSPORT_DSN=sync://
# Cloudflare's public test keys: the CAPTCHA always passes
TURNSTILE_SITE_KEY=1x00000000000000000000AA
TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA
ENV
```

Then:

```bash
make docker-build     # build the images
make docker-up        # start the containers
make install          # composer install
make jwt-keys         # one-time: JWT keypair into config/jwt/
make migrate          # migrations for the dev AND the test database
```

The `nodejs` container installs the JS packages and rebuilds the frontend on every change (`make node-logs` shows the progress). After adding a new page entry point, restart it: `docker compose restart nodejs`.

Open <https://vacancy-grabber.local>. `make help` lists all documented make targets.

> **Note**
> Every dev command runs inside the containers, so the stack must be up (`make docker-up`). Run `bin/console ...` commands in the shell opened by `make php-console`.

### Demo user

Create an active regular user `demo@example.com` with password `demo`, with two demo sources (DOU and Djinni, remote Unity vacancies) that are grabbed right away, so the command needs internet access. Running it again deletes the demo user with all its sources, vacancies, notes and grab logs and creates them anew; the live server runs it every night through `bin/crontab/create-demo-user.sh` ([docs/crontab.md](docs/crontab.md)).

```bash
docker compose exec php-fpm php bin/console app-dev:create-demo-user
```

### First admin account

There are no default accounts. Sign up at <https://vacancy-grabber.local/auth/register> (with the test keys above the CAPTCHA always passes), then make that account an active admin, using your email:

```bash
docker compose exec php-fpm php bin/console dbal:run-sql \
  "UPDATE users SET active = 1, roles = '[\"ROLE_ADMIN\"]' WHERE email = 'you@example.com'"
```

## Configuration

Symfony loads the files in this order, the latter taking precedence:

| File | Committed | Purpose |
|---|---|---|
| `.env` | yes | defaults and documentation of every variable |
| `.env.local` | no | your machine secrets and overrides (not read when `APP_ENV=test`) |
| `.env.test` | yes | test environment defaults |
| `.env.test.local` | no | test environment secrets |
| `.env.prod.local` | no | production values, created from `.env.prod.dist` |

Never commit secrets: put tokens, passwords and keys into the `*.local` files.

| Variable | Meaning | Default in `.env` |
|---|---|---|
| `APP_ENV` | Symfony environment | `prod` |
| `APP_SECRET` | Symfony secret (**secret**) | set your own |
| `TIMEZONE` | time zone of the application and of the [cron jobs](#scheduled-jobs), a name such as `Europe/Kyiv` | `UTC`; `.env.prod.dist` has `Europe/Kyiv` |
| `DEFAULT_LOCALE` | language used when the user's one can not be determined | `en_GB` |
| `LOCALES` | the languages of the site and the Telegram messages, a JSON array | `["en_GB","ru_UA","uk_UA"]` |
| `DEFAULT_URI` | public base URL, used in the links sent to Telegram | `https://vacancy-grabber.local/` |
| `CORS_ALLOW_ORIGIN` | origins allowed to call the API | localhost only |
| `DATABASE_URL` | MySQL connection (**secret**) | the dev database |
| `MESSENGER_TRANSPORT_DSN` | queue transport; `sync://` handles messages immediately | `doctrine://default?auto_setup=0` |
| `JWT_SECRET_KEY`, `JWT_PUBLIC_KEY` | paths of the JWT keypair | `config/jwt/*.pem` |
| `JWT_PASSPHRASE` | passphrase of the private key (**secret**) | set your own |
| `API_DOC_PASSWORD` | HTTP basic password of the user `apidoc_user` for `/api/doc` (**secret**) | `!ChangeMe!`, set your own in `.env.local` |
| `JWT_TOKEN_TTL` | access token lifetime, seconds | `604800` (7 days) |
| `RATE_LIMIT_*` | admin login, API login and API request limits | see `.env` |
| `RATE_LIMIT_GRAB_MAX_REQUESTS`, `RATE_LIMIT_GRAB_INTERVAL` | grabs one user may start in the interval, from the web app and Telegram together | `2`, `15 minutes` |
| `RATE_LIMIT_CONTACT_US_MAX_REQUESTS`, `RATE_LIMIT_CONTACT_US_INTERVAL` | contact form requests from one IP in the interval, counted before the CAPTCHA; above it the API answers 429 | `30`, `1 hour` |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Cloudflare Turnstile keys (the second is **secret**); sign-up, "forgot password" and "contact us" are refused while empty | empty; for development use the test keys from [Quick start](#quick-start) |
| `TELEGRAM_API_TOKEN` | bot token (**secret**); empty switches Telegram off | empty |
| `TELEGRAM_BOT_USERNAME` | bot name without `@`, for the "Connect Telegram" link; asked from Telegram when empty | empty |
| `TELEGRAM_WEBHOOK_URL`, `TELEGRAM_WEBHOOK_SECRET` | where Telegram sends updates, and the secret it sends along (**secret**) | see [docs/telegram-webhook.md](docs/telegram-webhook.md) |
| `LUCKED_ME_CMS_CLIENT_*` | CMS client: homepage content, CMS pages, saved contact messages (token and password are **secrets**) | see `.env` |
| `LUCKED_ME_CMS_CLIENT_CACHING`, `LUCKED_ME_CMS_CLIENT_CACHE_DEFAULT_LIFETIME` | cache CMS content, and for how many seconds, see [CMS content cache](#cms-content-cache) | `true`, `86400` (1 day); `.env.prod.dist` has `2592000` (30 days) |
| `GA_TAG_MANAGER_ID` | Google Tag Manager container, loaded in production only; empty switches it off | the live site's container |
| `APP_SHARE_DIR` | Symfony's directory for data shared between servers | `var/share` |
| `APP_DOMAIN`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | production only: the host name Traefik routes to the app, and the database of `docker-compose.prod.yaml` (passwords are **secrets**) | not in `.env`, see `.env.prod.dist` |
| `COMPOSE_PROJECT_NAME`, `COMPOSE_PHP_VERSION`, `COMPOSE_USER_ID`, `COMPOSE_GROUP_ID` | Docker Compose settings; after changing the PHP version or user/group id run `make docker-build`. Details: [docs/docker-env.md](docs/docker-env.md) | `vacancy-grabber`, `8.4`, `1000`, `1000` |

Optionally copy `docker-compose.override.yaml.dist` to `docker-compose.override.yaml` (git-ignored) to publish the MySQL port `3306` on the host.

## Usage

| What | URL |
|---|---|
| Application | <https://vacancy-grabber.local> |
| Admin | <https://vacancy-grabber.local/admin> |
| API documentation | <https://vacancy-grabber.local/api/doc> (HTTP basic auth: user `apidoc_user`, password `API_DOC_PASSWORD`) |
| phpMyAdmin | <https://webmysql.vacancy-grabber.local> |
| Adminer | <https://adminer.vacancy-grabber.local> |
| Selenium viewer (acceptance tests) | <http://localhost:7900> |

### Lists

Vacancies, Companies, Sources, Notes and Grab logs share one layout: a search field with the filters behind a button, and each row's actions under its description. Below 850px the rows are stacked and a **Sort by** field replaces the column headers. The sort order is kept in the URL, so it survives a reload. On <https://vacancy-grabber.local/grab-logs>, **See Grabbed Vacancies** opens the vacancies of that day that you have not viewed yet, from all sources.

### Notes

On <https://vacancy-grabber.local/vacancies> each vacancy has **Add Vacancy Note** and, when its company is known, **Add Company Note**. A company note belongs to the company, so it shows at every one of your vacancies there. **Vacancy Notes** and **Company Notes** each open their own list, to read, edit and delete the notes. On <https://vacancy-grabber.local/companies> each company has **Add Company Note** and **Notes** for its own notes, and **All Notes** opens them on the Notes page. On <https://vacancy-grabber.local/notes> the company filter finds a company's own notes and the notes on its vacancies. You see only your own notes.

| API | Methods |
|---|---|
| `/api/vacancies/{id}/notes`, `/api/companies/{id}/notes` | `GET` list, `POST` create |
| `/api/vacancies/{id}/notes/{noteId}`, `/api/companies/{id}/notes/{noteId}` | `GET`, `PUT`, `PATCH`, `DELETE` |

`{id}` is the vacancy or company; a note is reachable only under the one it belongs to.

### Grab vacancies

In the web app, open <https://vacancy-grabber.local/sources>, add a source (choose **Djinni**, **DOU** or **Laravel Ukraine** and paste the search URL) and grab it.

A source name must be unique among your sources. The grabber and the URL are optional: a source without one of them has its grab button disabled, is skipped by `app:source:grab-all` and the bot's `/grab`, and a direct grab request is refused. An inactive source is skipped by both as well, and a regular user can not grab it.

A source may have a description of up to 5000 characters, shown under it in the list. HTML tags are removed from it.

In the admin:

1. Open [Vacancies ⇒ Sources](https://vacancy-grabber.local/admin/source/list) in the admin menu.
2. Set the grabber and the URL for each source you need; the **Grab** action appears only when both are set.
3. Click the **Grab** action for the chosen sources.

![Vacancies ⇒ Sources list](./docs/images/admin-source-list.png)

From the console:

```bash
bin/console app:source:grab-all        # all active sources, then the Telegram reports
bin/console app:telegram:link-users    # fill in chat IDs from Telegram usernames (only without a webhook)
```

#### Grab limit

A user may start 2 grabs in 15 minutes (`RATE_LIMIT_GRAB_MAX_REQUESTS`, `RATE_LIMIT_GRAB_INTERVAL`). The web app and the Telegram bot share the count:

- in the web app one grab is one source;
- in Telegram one `/grab` queues all active sources and counts once; with no active sources it does not count.

Grabs from the admin and the console are not limited.

#### Laravel Ukraine

laravelukraine.com refuses the requests of the live server (HTTP 403). For that reason:

- a migration deactivated the existing Laravel Ukraine sources, and the web app does not let you switch such a source on (the API and the admin do not enforce this);
- the grabber waits 10 seconds after each page it requests (at most 20 pages), so one grab takes a while;
- new vacancies are grabbed on a developer machine, on a copy of the live database, with the project skill [`/grab-laravel-ukraine-database`](.claude/skills/grab-laravel-ukraine-database/SKILL.md):

```bash
bash .claude/skills/grab-laravel-ukraine-database/scripts/grab.sh              # new live dump, import, grab
bash .claude/skills/grab-laravel-ukraine-database/scripts/upload.sh --check    # is an upload to live possible?
bash .claude/skills/grab-laravel-ukraine-database/scripts/upload.sh            # asks, then replaces the LIVE database
```

`grab.sh` replaces your local database. `upload.sh` replaces the **whole live database** with the local one; it refuses when live changed since the dump. Read the skill before running either.

## Accounts

| Page | Who | What it does |
|---|---|---|
| `/auth/register` | anyone | creates an **inactive** account (CAPTCHA, at most 5 per hour from one IP) |
| `/auth/login` | anyone | log in; an inactive account is told it needs approval |
| `/auth/forgot-password` | anyone | asks the bot to send a reset link |
| `/auth/reset-password` | holder of a link | sets a new password; the link works once, for 30 minutes |
| `/auth/profile` | logged-in user | name, email, Telegram settings, **Connect Telegram** |
| `/contact-us` | anyone | sends a message to admins and supervisors (CAPTCHA, at most 15 messages and 30 attempts per hour from one IP) |

- **Approving a sign-up**: in the admin user list switch **Active** to yes. Filter by **Active: no** to see who is waiting. Admins with a linked Telegram chat get a message about each sign-up.
- **Contact page**: `/contact-us` is a CMS page; its content in the CMS must contain `<contact-us-form></contact-us-form>`, where the form is shown. The form posts to `POST /api/cms/contact-us` (route `api.cms.contact_us`); a logged-in user's name, email and Telegram username are prefilled. The message is linked to the account whose email is typed in the form (logged in or not).
- **Contact messages** go to every active admin and supervisor with a Telegram chat, with a link to the conversation in the admin (`<DEFAULT_URI>/admin/user-conversation/<id>/show`). If none of them gets it, the visitor sees an error. The message is stored in the database before it is sent (also when nobody got it), linked to the account whose email is typed in the form, when there is one. A delivered message is then also [saved in the CMS](#contact-messages-in-the-cms).
- **Conversations in the admin** (an admin can delete a whole conversation with its messages, or one message, from the lists and from the thread, or several at once with the checkboxes and the batch "Delete"; Sonata asks to confirm; a deleted message drops out of the thread and the conversation's last-message time goes back to the newest one left): **Contact Us Messages ⇒ Conversations** (`/admin/user-conversation/list`) has one row per registered user (found by the email typed in the form), however often they write, and one row per message of a sender without an account (such a sender cannot be recognised, so nothing is merged by email); the sender's user, name, email and Telegram username share one column. Open a row to see the thread: the user's messages and the answers, in order. Filters: user, no user, email, date of the last message. **Contact Us Messages ⇒ All Messages** (`/admin/user-message/list`) lists every stored message of both directions with filters by user, direction, status and date; each row links to its conversation, and conversation, direction and status share one column; the user lists (admins, regular users) have a **Messages** column: **Conversation (N)** opens the thread of that user, and for a user with a linked Telegram chat who has not written yet it shows **Start conversation**, which opens an empty conversation to write the first message to (a user without a linked chat shows a dash, as the bot cannot write to them). Answers go through the Telegram bot (the user's notification setting is ignored) and may be about one chosen message ("About the message"), which the bot quotes, otherwise it sends the answer headed "Message from support:" without a quote; it works only when the sender is a registered user with a linked Telegram chat, otherwise the page shows the email and Telegram username to answer by hand. Failed answers stay in the thread.
- **Password reset** works only for users who pressed **Connect Telegram** on their profile. A chat ID typed in by an admin, or matched by username, gets notifications but no reset links. For everybody else, set a new password in the admin.

## CMS pages and navigation

The texts of the site live in an external CMS, read through `lucked-me/cms-client-bundle` (`LUCKED_ME_CMS_CLIENT_*`, see [Configuration](#configuration)). Each web page asks the CMS for the page with a fixed slug:

| URL | CMS slug |
|---|---|
| `/` | `homepage` |
| `/dashboard`, `/vacancies`, `/sources`, `/notes`, `/companies`, `/grab-logs` | the path without `/` |
| `/auth/login`, `/auth/register`, `/auth/forgot-password`, `/auth/reset-password`, `/auth/profile` | `auth-login`, `auth-register`, `auth-forgot-password`, `auth-reset-password`, `auth-profile` |
| `/<slug>` | `<slug>` (`CmsController`) |

The CMS pages served by `CmsController` (`/about-us`, `/contact-us`, `/sitemap`, `/article-*`, ...) are public. `/dashboard`, `/vacancies`, `/sources`, `/notes`, `/companies` and `/grab-logs` send a guest to the login page, and `/auth/profile` needs a login too (`access_control` in `config/packages/security.yaml`).

The burger button opens a drawer with the CMS **main navigation** as a tree, followed by the application's own links. The top bar shows the CMS page's `title`, and the heading above the content is its `subTitle` (a page without one has no heading; an article shows its `title` in both places). Menu items that lead to `/dashboard`, `/sources` or `/grab-logs` are hidden from visitors who are not logged in.

Page content is compiled as a Vue template in the browser, so Vuetify tags work in it. Drafts of the public pages (one folder per language, `en_GB` first) and the authoring rules are in [docs/cms-pages/](docs/cms-pages/README.md). The drafts are entered into the CMS by hand: editing a file there does not change the site. The project skill `/fix-cms-pages` checks the page and FAQ drafts against the code, adds new ones, translates them and builds the CSV import files. Drafts of the FAQs that these pages show are in [docs/cms-faq/](docs/cms-faq/README.md).

### Code blocks

HTML or scripts entered in the CMS are printed unescaped on the pages built on the CMS layout (`src/Presentation/Resources/templates/web/cms/layout.cms.html.twig`), so only trusted editors should be able to change them:

| CMS field | Where it is printed |
|---|---|
| site `codeBlockHeader` | end of `<head>` |
| site `codeBlockContent` | start of `<body>` |
| page `codeBlock`, then site `codeBlockBottom` | end of `<body>` |

### Embedded forms

A CMS page places a component with its tag; the components live in `assets/js/component/cms-embed/` and are registered in `assets/js/helper/createApp.ts`.

| Tag | Screen |
|---|---|
| `<auth-login-form>` | `/auth/login` |
| `<auth-register-form>` | `/auth/register` |
| `<auth-forgot-password-form>` | `/auth/forgot-password` |
| `<auth-reset-password-form>` | `/auth/reset-password` |
| `<auth-profile-form>` | `/auth/profile` |
| `<contact-us-form>` | `/contact-us` |

On the five `/auth/...` screens the application shows the form itself when the CMS page is missing or has no tag, so a CMS mistake cannot lock anyone out. `/contact-us` has no such fallback. The drafts `docs/cms-pages/en_GB/auth-*.md` and `contact-us.md` contain each form's embed block.

### Sitemap

The CMS page `sitemap` places `<sitemap></sitemap>` in its content; the draft [docs/cms-pages/en_GB/sitemap.md](docs/cms-pages/en_GB/sitemap.md) contains the embed block. It shows the CMS sitemap as a tree of links in the visitor's language, read from the public `GET /api/cms/sitemap` (route `api.cms.sitemap`).

- A sitemap entry has no title in the CMS answer, so titles come from the CMS page list, matched by slug.
- Only `indexed` entries with a title are shown; the visible children of a left out entry take its place.
- Pages that need a login are listed for guests too while they are `indexed`.
- A CMS that can not be reached makes the API answer 502, and the block shows nothing.

### FAQ blocks

A page can show a FAQ of the CMS. **The slug of a FAQ is the slug of its page**, and the page places the FAQ in its `sub_content` field with the FAQ embed of the CMS editor. The CMS renders the embed as `<faq faq-slug="vacancies"></faq>`, and `assets/js/component/cms-embed/faq/Faq.vue` shows the questions as an accordion, read from the public `GET /api/cms/faqs/{faqSlug}` (route `api.cms.faq`; letters, digits, `-` and `_`, up to 255). The application asks the CMS for `faqs/{faqSlug}` of the site. An unknown FAQ or an unreachable CMS (502) shows nothing. Drafts of the FAQs are in [docs/cms-faq/](docs/cms-faq/README.md).

### Importing pages and FAQs into the CMS

The CMS imports CSV files, one language per file (`;` delimiter, `"` enclosure, UTF-8 with BOM). The skill `/fix-cms-pages` builds them from the drafts and checks them first (meta lengths, no `{{`, the same questions in every language); one error and nothing is written:

```bash
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py faq [slug or /uri]     # docs/cms-import/faq_<locale>.csv
python3 .claude/skills/fix-cms-pages/scripts/export_csv.py pages [slug or /uri]   # docs/cms-import/pages_<locale>.csv
```

A FAQ row has `slug` (the page slug), `faq_title`, `position`, `active`, `question` and `answer`; a page row has the FAQ embed in `sub_content`. Import the FAQs first, then the pages, `en_GB` before `uk_UA` and `ru_UA`; the homepage flag and `og_image` stay manual. Clear the [CMS content cache](#cms-content-cache) afterwards.

### Contact messages in the CMS

After a contact message is delivered in Telegram, `PostContactCommand` goes to the `queue_standard_priority` transport and the `worker` posts the name, email, Telegram username and message to the CMS. A failed request is retried like a Telegram delivery, then moved to the `failed` transport.

### CMS content cache

Content from the CMS (pages, menu and sitemap) is cached, in production for 30 days with the value from `.env.prod.dist`. The cache is kept per language. After editing a page in the CMS, clear the cache. The request needs the site token (`LUCKED_ME_CMS_CLIENT_SITE_TOKEN`); replace the host for production:

```bash
curl -X POST -H "X-API-KEY: <site token>" https://vacancy-grabber.local/lucked-me-cms-client/cache-clear
```

## Languages

The site, the server messages and the Telegram messages come in `en_GB` (the default), `uk_UA` and `ru_UA`. The set is `LOCALES` and the fallback is `DEFAULT_LOCALE` (see [Configuration](#configuration)).

**The address names the language.** The default language has no prefix; another one has its own, the locale in lowercase with `-` for `_`. A web page is always shown in the language of its address: the cookie, the browser and the saved profile do not change that, and an address with an unknown prefix is simply not found.

| Page | `en_GB` | `uk_UA` | `ru_UA` |
|---|---|---|---|
| Home | `/` | `/uk-ua` | `/ru-ua` |
| CMS page | `/about-us`, `/contact-us` | `/uk-ua/about-us` | `/ru-ua/about-us` |
| Sign in, sign up | `/auth/login`, `/auth/register` | `/uk-ua/auth/login` | `/ru-ua/auth/register` |
| App screens | `/dashboard`, `/vacancies` | `/uk-ua/dashboard` | `/ru-ua/vacancies` |

These addresses stay the same in every language, because they have no page to translate: `/api/...`, `/admin/...`, `/auth/logout`, `/telegram/webhook`, `/lucked-me-cms-client/...`. `uk-ua` and `ru-ua` can therefore not be slugs of CMS pages.

Three things adapt to the visitor, and only these:
- `/` sends a visitor who chose another language to the home of it with a 302 (the saved language of a signed-in user, else the cookie `locale`, else the first supported language of `Accept-Language`); the default language stays on `/`.
- Every page view writes the language of its address to the cookie `locale`, so `/`, the API and the next visit follow the language viewed last.
- An API call of the web app names the language of its page in the header `X-Locale`, which wins for `/api` (not `/api/admin`). Other API clients are answered in the language of the signed-in user, else the cookie, else `Accept-Language`, else `DEFAULT_LOCALE`.

An unsupported or malformed value never fails: it falls through to the next one. The admin keeps its own switch (session `_locale`) for `/admin` and `/api/admin`; the admin interface itself stays English. Every localized page links its other languages with `hreflang` (`en-GB`, `uk-UA`, `ru-UA`, `x-default` is the default language) and carries its own `canonical` address.

**Where to change it**
- The language menu in the top bar opens the same page at the address of the chosen language (query and hash kept) and sets the cookie `locale`; for a signed-in user the choice is also saved to the profile (`PUT /api/profile/locale`) and lives in the language field on `/auth/profile`. After signing in a user lands on the dashboard in the language of the profile. `GET /api/auth/me` returns `locale`.
- An admin or supervisor sees and edits each user's language in `/admin/user-supervisor/list`, `/admin/user-admin/list` and `/admin/user-regular/list`.
- Telegram: the reports, the password reset link and the bot's replies use the **recipient's** saved language, and the links in them (`/uk-ua/vacancies`, the password reset link) carry its prefix; a chat that is not linked to an account gets `DEFAULT_LOCALE`. A keyboard button is recognised in every language, so an old keyboard keeps working after a change. The command menu of the bot (`/grab`, ...) is set without a language and stays in the default one.

**Where the texts live**, one file per translation domain and language in `translations/`:

| Domain | Used for |
|---|---|
| `web` | all texts of the Vue app (`assets/js`), put into every page as JSON (`<script id="web-translations">`, `WebTranslationsExtension`), so no request is needed to show text; `GET /api/translations/<locale>` serves the same texts as a fallback; placeholders are `{name}`, plural forms are separated by ` \| ` |
| `messages` | navigation and page headings |
| `validators` | API errors and rate-limit messages (`%count%` minutes, plural forms separated by `\|`) |
| `security` | login and access messages |
| `telegram` | everything written in Telegram, placeholders are `%name%` |

The page texts, menu and banners come from the external CMS: the bundle sends the language in `Accept-Language` and keeps the cache per language, so a page that the CMS does not translate shows its default text.

**Add a language**
1. Add it to `LOCALES` in `.env`, `.env.test`, `.env.prod.dist` and the server's `.env.prod.local`. The name in the language menu comes from the browser (`Intl.DisplayNames`); the admin shows it from `LOCALE.<locale>` in `src/Presentation/User/Resources/translations/admin-messages.en_GB.yaml`, add it there.
2. Copy the five `*.en_GB.yaml` files to `*.<locale>.yaml` and translate the values, not the keys. Plural texts need the forms of the language: three for Ukrainian and Russian (`1 день | 2 дні | 5 днів`); the rule is in `assets/js/module/VueI18n.ts` for the Vue app, Symfony picks it for the rest.
3. Add the Vuetify, dayjs and ApexCharts locale in `assets/js/helper/createApp.ts` and `VueI18n.ts`.
4. The address prefix needs nothing: `config/routes_web.php` builds it from `LOCALES` (`uk_UA` gives `/uk-ua`, the default language none), and the `access_control` rules of `config/packages/security.yaml` take any prefix of the shape `/xx-xx` (two letters, a dash, two letters), which `RoutesCoverLocalesTest` checks. The routes are compiled into the cache, so run `docker compose exec -T php-fpm php bin/console cache:clear` (and `--env=test`). In production the image is built with the `LOCALES` of the committed `.env`, not of the server's `.env.prod.local`: change `.env` and `.env.prod.dist`, deploy (it rebuilds the image), and `bin/deploy.sh` runs `php bin/console app:routes:check-locales`, which fails when the compiled routes do not answer a language of the server's `LOCALES`.
5. Translate the CMS drafts too (`/fix-translations`), and enter them in the CMS: the site-relative links of a draft carry the prefix of its language (`/uk-ua/auth/register`), and `check.py` checks that.
6. Run `./vendor/bin/codecept run unit Presentation`: `TranslationFilesTest` fails on a missing file or key, a changed placeholder or a wrong number of plural forms, and `WebTranslationKeysTest` on a key that the Vue app uses but `web.en_GB.yaml` lacks. Write keys as literal `t('GROUP.KEY')` calls, so the test can see them.

## Development

### Make targets

| Group | Commands | What they do |
|---|---|---|
| Docker | `make docker-build` `docker-up` `docker-stop` `docker-down` `docker-restart` | build, start, stop, remove and restart the dev containers |
| | `make docker-ps` `docker-logs` | status / follow all logs (`php-logs`, `node-logs`, `mysql-logs` for one service) |
| Shells | `make php-console` `node-console` `mysql-console` | shell in the php-fpm / nodejs container, mysql client |
| Backend | `make install` `update` | `composer install` / `composer update` |
| | `make migrate` | Doctrine migrations for the dev **and** the test database |
| | `make cache-clear` | clear the Symfony cache (dev and test) |
| | `make jwt-keys` | generate the JWT keypair (one-time) |
| | `make lint` `lint-fix` | PHP-CS-Fixer check (plus `yarn type-check`) / fix |
| Frontend | `make yarn-install` `yarn-dev` `yarn-watch` `yarn-build` | install packages, build for dev, watch, build for production |
| | `make yarn-lint` `yarn-lint-fix` | ESLint check / fix |
| | `make yarn-type-check` | TypeScript check of `assets/js` with `vue-tsc`; the build only transpiles and does not check types |
| Tests | `make test` `test-unit` `test-api` `test-web` `test-acceptance` | see [Testing](#testing) |
| | `make test-coverage` `test-coverage-html` | coverage reports |
| Production | `make prod-build` `prod-up` `prod-down` `prod-migrate` `prod-jwt-keys` `prod-deploy` `prod-logs` `prod-ps` `prod-console` `prod-assets` | the same idea for `docker-compose.prod.yaml`, see [Deployment](#deployment) |

### Queue worker

The dev stack has no worker container. With `MESSENGER_TRANSPORT_DSN=sync://` (as in [Quick start](#quick-start)) nothing is needed. With the `doctrine://` transport, queued messages wait until you consume them:

```bash
docker compose exec php-fpm php bin/console messenger:consume queue_high_priority queue_standard_priority queue_low_priority -vv
```

Restart the command after changing a handler.

### Live data on your machine

`bin/download-live-dump.sh` downloads the production database over ssh into `var/storage/dump-database` and, after a confirmation, loads it into the local database:

```bash
bin/download-live-dump.sh              # fresh dump, then asks whether to import it
bin/download-live-dump.sh --new        # make a new backup file on the server first
bin/download-live-dump.sh --latest     # the newest existing backup instead
bin/download-live-dump.sh --help       # all options
```

An import replaces the local database (saved first as `local-before-import-*.sql.gz` in the same folder), empties the message queue and runs the migrations. Accounts and passwords are then those of production. The dump holds real users' data: keep it on your machine and delete it when you are done. If your `.env.local` has a real Telegram bot token, a local grab can message real users.

Details: [docs/download-live-dump.md](docs/download-live-dump.md). The only way back to live is the upload of [Laravel Ukraine](#laravel-ukraine) grabs.

### Frontend layout check

The project skill `/fix-frontend-view` checks the Vue screens at phone, tablet and desktop width, on the local or the live site. Its screenshot script also runs on its own (the stack must be up):

```bash
docker compose exec -T php-fpm php .claude/skills/fix-frontend-view/scripts/screenshots.php /auth/login /contact-us
```

Images go to `tests/_output/views/local/`. Pages behind the login need `VIEW_EMAIL` and `VIEW_PASSWORD`, see [the skill](.claude/skills/fix-frontend-view/SKILL.md). The last result: [docs/frontend-view-result.md](docs/frontend-view-result.md).

### Code style

```bash
make lint          # check (composer run lint inside the container, then yarn type-check)
make lint-fix      # fix
make yarn-lint     # frontend
make yarn-type-check   # frontend types (vue-tsc)
```

### Database migrations

Generate with `bin/console doctrine:migrations:diff`, then format the file with the global skill `/fix-migrations` (see [docs/migrations-style.md](docs/migrations-style.md)). Apply with `make migrate`.

## Testing

[Codeception](https://codeception.com/) suites live in `tests/Suite/`:

| Suite | Command | Covers |
|---|---|---|
| Unit | `make test-unit` | Domain and Application classes, no framework, no database |
| Api | `make test-api` | REST API (`/api/...`) on the test database, JSON-schema checks in `tests/_data/schemas` |
| Web | `make test-web` | server-rendered pages and redirects |
| Acceptance | `make test-acceptance` | browser tests in the `selenium` container (watch at <http://localhost:7900>); filter with `make test-acceptance ARGS="SecurityPageCest"` |

`make test` runs everything **except** acceptance (unit, api, web). `make test-coverage` and `make test-coverage-html` collect coverage of the unit and api suites only (both skip web and acceptance); the second also writes an HTML report to `tests/_output/coverage`.

**Before the first run**

- `make migrate` creates the schema in the test database (`<dbname>_test`).
- `config/jwt/` needs a keypair (`make jwt-keys`). With a passphrase-protected key put `JWT_PASSPHRASE` into **both** `.env.local` and `.env.test.local`; otherwise login returns 500.
- The test environment uses `MESSENGER_TRANSPORT_DSN=sync://`, so async messages are handled immediately.
- Unit and api tests never call Cloudflare, Telegram or the CMS: they use the fakes in `tests/Support/Fake/`. The web suite requests the running dev application, so it sees the dev settings and the dev CMS; test what depends on CMS content in the api suite.
- Login, API, grab and contact form rate limits are set in `.env.test` (`RATE_LIMIT_*`).

### Run a single test method

Run these inside the php-fpm container (`make php-console`). Acceptance tests also need the `selenium` and `nginx` containers (`make test-acceptance` starts them). The pattern is `codecept run <suite> [<path/to/Class>[::<method>]]`; `<Class>:<method>` works too, and `-d pcov.enabled=1` is only needed for coverage.

Run a single test method (do not forget it):

```bash
php -d pcov.enabled=1 -d memory_limit=-1 ./vendor/bin/codecept run acceptance PageCest::privatePageSuccess
```

Examples per suite:

```bash
# Unit suite
./vendor/bin/codecept run unit                                                  # whole suite
./vendor/bin/codecept run unit Application/Telegram/SendTelegramNotificationHandlerTest                 # one class
./vendor/bin/codecept run unit Application/Telegram/SendTelegramNotificationHandlerTest::testSendsTheMessageToTheChat   # one method

# the translation files: same keys, placeholders and plural forms in every language
./vendor/bin/codecept run unit Presentation/TranslationFilesTest

# Api suite
./vendor/bin/codecept run api                                                   # whole suite
./vendor/bin/codecept run api Auth                                              # one folder
./vendor/bin/codecept run api Auth/LoginAuthCest::loginSuccess                  # one method

# Web suite
./vendor/bin/codecept run web                                                   # whole suite
./vendor/bin/codecept run web PageControllerCest::pageTest                      # one method

# Acceptance suite (selenium)
php -d pcov.enabled=1 -d memory_limit=-1 ./vendor/bin/codecept run acceptance                           # whole suite
php -d pcov.enabled=1 -d memory_limit=-1 ./vendor/bin/codecept run acceptance PageCest                  # one class
php -d pcov.enabled=1 -d memory_limit=-1 ./vendor/bin/codecept run acceptance PageCest::privatePageSuccess   # one method
```

From the host, `make test-unit`, `make test-api`, `make test-web` and `make test-acceptance ARGS="PageCest"` do the same for whole suites or a filter.

## Architecture

The code in `src/` has four layers, and dependencies point inward only:

```
Presentation  ->  Infrastructure  ->  Application  ->  Domain
(controllers,     (Doctrine, Telegram,  (commands, queries,  (entities, repository
 console, admin)   Messenger, grabbers)  handlers, ports)      ports, no framework)
```

| Layer | Path | Rule |
|---|---|---|
| Domain | `src/Domain/<Module>` | framework-free: entities, value objects, repository ports |
| Application | `src/Application/<Module>` | use cases; depends on Domain and on **ports** only (for example `MessageBus`, `TelegramSender`, `CaptchaVerifier`) |
| Infrastructure | `src/Infrastructure` | adapters implementing the ports: Doctrine repositories and XML mappings, Messenger, Telegram, Turnstile, source grabbers (`SourceGrabber`: Djinni, DOU, Laravel Ukraine) |
| Presentation | `src/Presentation/<Module>` | REST controllers, Sonata admin, console commands, Telegram bot controllers |

Modules: Company, Dashboard, GrabLog, Note, Source, User, UserMessage, Vacancy; the Application layer also has Security (voters, CAPTCHA port) and Telegram. Code shared by modules, such as the CMS controllers and rate-limit listeners, is in `Shared`. Commands, queries and events go through the `MessageBus` port; handlers implement `CommandHandlerInterface`, `QueryHandlerInterface` or `EventHandlerInterface`. Messages marked `*PriorityAsyncMessageInterface` are routed to the matching queue and consumed by the `worker`.

```text
assets/       Vue + TypeScript: component/ (cms-embed/ has the components placed by CMS pages), page/ (one Webpack entry per page), helper/, module/
bin/          console, deploy and live dump scripts; crontab/ has the cron job scripts
config/       Symfony configuration
docs/         guides, CMS page drafts, design notes
migrations/   Doctrine migrations
src/          Domain/, Application/, Infrastructure/, Presentation/
templates/    base layout (module templates are in src/Presentation/<Module>/Resources)
tests/        Codeception suites, fakes and factories
translations/ translation files
```

The layer rules are enforced by a script that runs on the host:

```bash
bash .claude/skills/ddd-structure/scripts/check.sh   # exit code 1 on violations
```

It is also available as the Claude Code skill `/ddd-structure`; the last result is in [docs/ddd-structure-result.md](docs/ddd-structure-result.md). Migrations are formatted with the global skill `/fix-migrations` (see [docs/migrations-style.md](docs/migrations-style.md)). The production Dockerfile is checked with the global skill `/fix-dockerfile` (see [docs/dockerfile-check.md](docs/dockerfile-check.md)).

## Telegram notifications

A report says how many vacancies were created and updated, with a link to the unviewed ones. Who gets one:

| Grab started by | Report |
|---|---|
| cron (`app:source:grab-all`) | one per user, only when something changed and the user allows notifications |
| the bot (`/grab`, **Get Updates**) | the reply lists the queued sources; then one report per source, also when nothing changed or the grab failed |
| web app, API or admin | none |

A site that refuses the request (401, 403, 404, 410) is reported at once and the grab is not retried; any other failure of a bot grab is reported after the last retry.

1. Create a bot with [@BotFather](https://telegram.me/BotFather) and put the token into `.env.local` as `TELEGRAM_API_TOKEN` (empty = notifications are skipped).
2. Give every user a chat ID: the user presses **Connect Telegram** on `/auth/profile`; or, without a webhook, enter a Telegram username in the admin, have the user press Start in the bot and run `bin/console app:telegram:link-users`.
3. Enable **Allow Telegram notifications** on the user in the admin (off by default), for the reports of the scheduled grabs.

Messages are sent **asynchronously**: `SendTelegramNotificationAsyncCommand($chatId, $message)` goes to the `queue_standard_priority` transport and is delivered by the `worker`. A failed delivery is retried 5 times with growing delays, then moved to the `failed` transport (`bin/console messenger:failed:show`). The bot also answers `/start`, `/grab` and other commands through a webhook.

The bot also sends [password reset links](#accounts) and tells admins about new sign-ups.

More: [docs/telegram-notifications.md](docs/telegram-notifications.md) (token, chat IDs, async sending) and [docs/telegram-webhook.md](docs/telegram-webhook.md) (webhook, bot commands).

## Scheduled jobs

In production the server's cron starts two scripts every hour. Each one runs its command only at its hours in the project's `TIMEZONE` (read from `.env.prod.local`), whatever time zone the server has:

| Script | Crontab time | Command | Runs at |
|---|---|---|---|
| `bin/crontab/source-grab-all.sh` | `0 * * * *` | `app:source:grab-all` | every hour from 08:00 to 20:00 (13 runs a day) |
| `bin/crontab/create-demo-user.sh` | `30 * * * *` | `app-dev:create-demo-user`, resets the [demo account](#demo-user) | every night at 04:30 |

- Each run writes a log to `var/log/crontab/`; a script deletes its own logs older than 7 days.
- To run a job outside its hours, on the server: `bin/crontab/source-grab-all.sh --force`.
- `bin/crontab/crontab.txt` is a copy of the server user's whole crontab, including the backup jobs. A deploy does not install it.

Installation, time zones and troubleshooting: [docs/crontab.md](docs/crontab.md).

## Deployment

The production image is built from the root `Dockerfile` (targets `app` and `nginx`). The stack in `docker-compose.prod.yaml` has php-fpm, the Messenger worker, nginx and MySQL, and runs behind a shared Traefik reverse proxy.

Full server setup (Ubuntu 24.04, Docker, Traefik, first deploy, backups, domains, more projects): [vps-setup/docs/vps-setup.md](../vps-setup/docs/vps-setup.md).

**First deploy** (server already prepared):

```bash
cd /home/dad/workspace/www/vacancy-grabber
cp .env.prod.dist .env.prod.local   # fill in real values, including the Turnstile keys
make prod-up                        # build images and start the stack
make prod-jwt-keys                  # one-time: JWT keypair (stored in the "jwt" volume)
make prod-migrate                   # DB migrations and Messenger transports
```

Then add the [scheduled jobs](#scheduled-jobs) to the crontab, see [docs/crontab.md](docs/crontab.md#install).

**Update**:

```bash
bin/deploy.sh --remote      # from your machine; `bin/deploy.sh` on the server, or `make prod-deploy`
```

It pulls, rebuilds, migrates and registers the Telegram webhook. Options and the manual steps: [docs/deploy.md](docs/deploy.md). `bin/deploy.sh` and `docs/deploy.md` are maintained with the global Claude Code skill `/fix-deploy`.

**Container logs** are rotated, in development too: at most 3 files of 1 MB per service (`x-logging` in both compose files), so `make docker-logs` and `make prod-logs` show only recent history. A change applies when the containers are recreated, and recreating them discards their logs.

## Troubleshooting

| Symptom | Cause and fix |
|---|---|
| `network reverse-proxy declared as external, but could not be found` | create the external networks, see [Prerequisites](#prerequisites) |
| Tests: login returns 500 "encode the JWT token" | the key is passphrase-protected and `JWT_PASSPHRASE` is missing in `.env.test.local` |
| Tests: `Table ... doesn't exist` | the test database has no schema, run `make migrate` |
| Tests: `429 Too many requests` | clear the limiter: `bin/console cache:pool:clear cache.rate_limiter cache.app --env=test` |
| Containers and volumes got new names | `COMPOSE_PROJECT_NAME` changed, run `docker compose down` with the old setup first ([docs/docker-env.md](docs/docker-env.md)) |
| Sign-up always fails the human check | `TURNSTILE_*` keys are empty (in development put the test keys from [Quick start](#quick-start) into `.env.local`), or the domain is not added to the Turnstile widget in Cloudflare |
| "Your account is not active" at login | an admin has to switch **Active** to yes on the user |
| No password reset link arrives | the user never pressed **Connect Telegram**, the account is inactive, already got 3 links this hour, or the `worker` is not running |
| Contact messages arrive in Telegram but not in the CMS | check the `LUCKED_ME_CMS_CLIENT_*` values, that the `worker` is running, and `bin/console messenger:failed:show` |
| "Contact us" returns 500 in development after the Telegram message was sent | with `MESSENGER_TRANSPORT_DSN=sync://` the CMS is called during the request: make the CMS reachable, or use the `doctrine://` transport |
| A page or the menu shows English text for a user who chose another language | the CMS has no translation of it, or the user's saved language is `en_GB`: check `users.locale` in the admin, and the content in the CMS ([Languages](#languages)) |
| Pages after a cache clear are slow or `Site Not Found`, the CMS answers 429 | the bundle logs in to the CMS on every cache miss and each language has its own cache: warm the pages one by one instead of a burst of requests |
| A page or the menu shows old or no CMS content | the content is cached, also when the CMS could not be reached: fix the CMS settings if needed, then [clear the cache](#cms-content-cache) |
| "Too many grabs. Try again in ..." | the [grab limit](#grab-limit) is reached: wait, or raise `RATE_LIMIT_GRAB_MAX_REQUESTS` |
| Contact form: "Too many messages. Try again in ..." (429) | more than `RATE_LIMIT_CONTACT_US_MAX_REQUESTS` requests from one IP in the interval, valid or not: wait, or raise the limit |
| Contact form: "Too many messages from your address" (422) | 15 messages that passed the CAPTCHA were sent from one IP this hour (limiter `contact_us` in `config/packages/rate_limiter.yaml`) |
| The burger menu has no CMS pages | the CMS site has no main navigation, or it was cached while the CMS was unreachable: then [clear the cache](#cms-content-cache) |
| An `/auth/...` screen shows a centred form without the page layout | its CMS page is missing or lacks the [form tag](#embedded-forms): add the embed block and [clear the cache](#cms-content-cache) |
| `/sitemap` misses a page, or a new title | the page is not `indexed` or has no title, or the old list is cached: [clear the cache](#cms-content-cache) |
| `/contact-us` shows the page text but no form | the CMS page content lacks `<contact-us-form></contact-us-form>` |
| Images of CMS articles are broken | known limitation: the CMS sends paths such as `/images/article/...` that exist only on the CMS host; the related-article cards hide such an image, the article page shows it broken |
| No Telegram report | check `TELEGRAM_API_TOKEN`, the user's chat ID and, for scheduled grabs, the notifications flag, and that the `worker` is running; web and admin grabs send none |
| "Grab failed ... The site refused the request", or the **Active** switch of a Laravel Ukraine source is disabled | the site refuses the live server, see [Laravel Ukraine](#laravel-ukraine) |
| A scheduled job does not run | check the crontab line (every hour), `TIMEZONE` in `.env.prod.local` and the log in `var/log/crontab/`, see [docs/crontab.md](docs/crontab.md#troubleshooting) |

## Documentation

| File | Topic |
|---|---|
| [docs/AGENTS.md](docs/AGENTS.md) | rules for coding agents: Docker commands, DDD layers, conventions, tests (imported for Claude Code by `CLAUDE.md`) |
| [docs/docker-env.md](docs/docker-env.md) | `COMPOSE_*` variables and how they are used |
| [docs/telegram-notifications.md](docs/telegram-notifications.md) | bot token, chat IDs, async sending |
| [docs/telegram-webhook.md](docs/telegram-webhook.md) | Telegram webhook and bot commands |
| [docs/crontab.md](docs/crontab.md) | crontab on the server: the cron scripts, install, logs and troubleshooting |
| [docs/cms-pages/](docs/cms-pages/README.md) | drafts and authoring rules of the CMS pages |
| [docs/cms-faq/](docs/cms-faq/README.md) | drafts of the CMS FAQs, and the facts their answers depend on |
| [docs/cms-import/](docs/cms-import/) | generated CSV import files of the CMS pages and FAQs, one per language |
| [docs/deploy.md](docs/deploy.md) | production deploy |
| [docs/download-live-dump.md](docs/download-live-dump.md) | downloading the live database and loading it locally |
| [docs/migrations-style.md](docs/migrations-style.md) | formatting Doctrine migrations with `/fix-migrations` |
| [docs/dockerfile-check.md](docs/dockerfile-check.md) | checking the production Dockerfile with `/fix-dockerfile` |
| [docs/ddd-structure-result.md](docs/ddd-structure-result.md) | result of the last DDD layer check |
| [docs/frontend-view-result.md](docs/frontend-view-result.md) | result of the last frontend layout check |
| [docs/superpowers/specs/](docs/superpowers/specs/) | design notes of features: account pages, contact page, stored contact messages and conversations, Telegram one-time link, company notes, list filters, page layouts, languages, FAQ blocks, the sitemap, the CMS page and FAQ import files and the Laravel Ukraine grabber |
| [docs/superpowers/plans/](docs/superpowers/plans/) | implementation plans of those features |

## License

Proprietary. All rights reserved.
