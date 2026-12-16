# FAQ for pages content: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans. Use `/fix-cms-pages` rules for facts and translation.

## Context
The goal is to improve the site's page content with FAQs. The app can now show a CMS FAQ with `<faq faq-id="…"></faq>` (`assets/js/component/cms-embed/faq/Faq.vue`), but no FAQ content exists yet. The result is ready-to-paste drafts in `docs/faq/` and page drafts that place them.

Checked on https://vacancy-grabber.lucked.me/ (public pages and the demo account): page texts match `docs/pages/en_GB`, and the signed-in pages end with a generic "Questions? Contact us".

**The live site does not have the FAQ feature yet:** `/api/cms/faqs/1` returns the generic HTML 404, not the API's JSON. It needs a deploy before any tag shows.

**Decided with the user:** en_GB, uk_UA and ru_UA; FAQs only where they help (9 pages); page drafts get the tag.

**Architecture:** content only, no code changes. One file per page and language, mirroring `docs/pages/`.

## Global constraints
- A CMS FAQ is `title` plus items of `title` (question) and `content` (answer).
- Answers are rendered with `v-html`: plain HTML only (`p`, `ul`, `a`, `strong`). No Vuetify tags, components, `{{ }}` or HTML comments.
- Every claim needs code behind it. An unconfirmed claim is left out and reported.
- UI names are copied from `translations/web.<locale>.yaml` and `telegram.<locale>.yaml`.
- Links: no prefix in en_GB, `/uk-ua/…` and `/ru-ua/…` in translations (`/api`, `/admin`, `/auth/logout` never).
- Public-page FAQs do not describe screens a guest cannot open beyond what the homepage already says.
- No commit unless asked.

## Review focus
1. A page draft is pasted before its FAQ exists in the CMS: the block is empty, so no essential text may live only in the FAQ (form instructions and contact links stay on the page).
2. A limit or schedule that differs on the server (`.env.prod.local`, crontab): state only values from code and `docs/crontab.md`, and list them in the README so they can be rechecked.
3. Demo-account visitors: say that the account is shared and recreated nightly, so nobody enters private data.
4. A CMS editor that strips the unknown `<faq>` tag or its attribute: the README says to check the saved source.
5. A translation that drifts: same question count and order in all three languages.

## Questions to answer

| File (`slug`) | FAQ title | Questions |
|---|---|---|
| `homepage` | Common questions | Is it free? · Which job boards are supported? · How often are vacancies updated? · Do I need Telegram? · Can others see my data? · Can I try it without signing up? |
| `auth-register` | About signing up | Why can't I log in right after signing up? · Will I be told when I'm approved? · What password can I use? · Why is there a human check? · I see "too many requests" |
| `auth-login` | Trouble logging in | My account is not active yet · I forgot my password · What is the demo account, and is it private? · How long do I stay logged in? |
| `auth-forgot-password` (also covers reset-password) | Password reset | Why did no message arrive? · How long does the link work? · The page says the link is incomplete · I never connected Telegram |
| `auth-profile` | Profile and Telegram | How do I connect Telegram? · The connect link stopped working · How do I change my email? · Which bot commands are there? · How do I change the language? |
| `contact-us` | Before you write | How soon will you answer? · Can you add another job board? · Do I need Telegram to contact you? · Where do I get my account approved? |
| `vacancies` (covers notes, companies) | Working with vacancies | What do the statuses mean? · How do I record that I sent my resume? · Why did a note about a changed vacancy appear? · Vacancy note or company note? · Can I add a vacancy by hand? |
| `sources` (covers grab logs) | Sources and grabbing | Which URL do I paste? · When are sources grabbed? · Why is Grab refused? · How do I pause a source? · Grab found nothing new |
| `dashboard` | About the charts | Why is a chart empty? · What do the three resume charts count? · How do I update the numbers? |

Fact sources: `config/packages/rate_limiter.yaml` and `.env` (limits, lifetimes), `docs/crontab.md` (hourly grabs 08:00 to 20:00, demo recreated 04:30), `src/Domain/*/Entity` (token lifetimes, password rules), `src/Application/**/MessageHandler` (notifications, change notes), the Telegram controllers under `src/Presentation` (commands), existing drafts in `docs/pages/en_GB`. A question the code cannot answer (for example response time) gets an honest answer with no number.

## Tasks

### Task 1: English FAQs
**Files:** create `docs/faq/README.md` and `docs/faq/en_GB/<slug>.md` for the 9 slugs above.

Format of each file:

````markdown
# FAQ: <page name>

| Field | Value |
|---|---|
| page | `<slug>` |
| CMS FAQ id | TODO: fill in after creating it in the CMS |
| title | <FAQ title> |

## <question>

```html
<p>…</p>
```
````

- [ ] Verify each fact in the sources above, then write the 9 files.
- [ ] README: index table (page, file, translations, CMS id), how to enter one (create the FAQ in the CMS, copy its id into the tag; letters, digits, `-`, `_`, up to 64), the facts with their source, the deploy prerequisite.

### Task 2: Translations
**Files:** create `docs/faq/uk_UA/<slug>.md` and `docs/faq/ru_UA/<slug>.md`, following action-4 of `.claude/skills/fix-cms-pages/SKILL.md`.
- [ ] Translate the 9 files each, with localized links and UI names.

### Task 3: Place the FAQs in the page drafts
**Files:** modify `docs/pages/{en_GB,uk_UA,ru_UA}/<slug>.md` for the 9 slugs, and `docs/pages/README.md`.
- [ ] Add `<faq faq-id="TODO-<slug>"></faq>` below the main content (below the form on `auth-*` and `contact-us`). The placeholder shows nothing until replaced.
- [ ] Add to each draft's "Notes for editors": which FAQ file it uses; replace the id before publishing.
- [ ] Shorten only text the FAQ fully repeats and that is not needed to use the page. Keep form instructions and contact links.
- [ ] Add `<faq>` to the embeddable components table in `docs/pages/README.md`.

## Verification
- [ ] A throwaway script in the scratchpad checks: the same 9 files in all three languages; equal question counts; no `{{`, `<v-` or `<!--` in answers; link prefixes match the language; each slug's tag is in all three page drafts.
- [ ] `python3 .claude/skills/fix-cms-pages/scripts/pages.py` shows no missing or stale translation.
- [ ] Render one FAQ file from each language through the built `Faq` component in Selenium, using a temporary `public/` page removed afterwards.
- [ ] `git status` shows changes under `docs/` only.
- [ ] Report: claims left out, and the two manual steps (deploy; create the FAQs in the CMS and set their ids).
