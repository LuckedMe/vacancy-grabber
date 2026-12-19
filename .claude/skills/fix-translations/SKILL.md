---
name: fix-translations
description: Use when the texts of the project have to be translated into the languages of LOCALES or checked - a language was added to LOCALES, a text in translations/*.en_GB.yaml or in docs/cms-pages/en_GB changed, a page or screen got new texts, "translate the pages", "translate the app texts", "which translations are missing", "is every translation key used".
---

# fix-translations

Bring every language of `LOCALES` (`.env`) to the state of the default language `DEFAULT_LOCALE` (`en_GB`, the source of every text):

| What | Source | Result |
|---|---|---|
| App texts | `translations/<domain>.en_GB.yaml` (`web`, `messages`, `security`, `telegram`, `validators`) | `translations/<domain>.<locale>.yaml` |
| CMS page drafts | `docs/cms-pages/en_GB/<slug>.md` | `docs/cms-pages/<locale>/<slug>.md` |

Not translated here: the admin interface stays English (`src/**/Resources/translations/admin-messages.*`), except the language names under `LOCALE.<locale>` of `admin-messages.en_GB.yaml`, which a new language needs. The CMS content itself is entered in the CMS by hand from the drafts. How languages work: README, section "Languages".

## 1. Run the check first

```bash
python3 .claude/skills/fix-translations/scripts/check.py                  # the whole report
python3 .claude/skills/fix-translations/scripts/check.py --since <git ref>  # also: source texts changed since a commit
```

It reads `LOCALES`, changes nothing and exits 1 when something must be fixed. Read every section; the work list comes from it:

| Section | Meaning | You do |
|---|---|---|
| A, B1-B4 | a file, key, placeholder or plural form is missing or wrong in a language | translate or fix in the language file |
| B5 | a value equals the source | fine for brand names and codes (`Telegram`, `externalId:`); otherwise untranslated |
| C | source texts that are new, changed or removed since the ref | translate the new and changed ones again, delete removed keys in every language |
| D | a draft is missing in `docs/cms-pages/<locale>/`, or its structure differs from the source | translate or repair the draft |
| E1, E1b, E3 | code uses a key that no file defines (the screen would show the key) | add the key to the **source** file first, then translate |
| E2 | a web key no code mentions | report to the user; do not delete without asking, a key built at runtime looks unused |
| E4 | hardcoded text in a Vue template | move it to `web.en_GB.yaml` with a `t('GROUP.KEY')` call (literal, so the guard test sees it), then translate |

Fix E1-E4 in the source language **before** translating: a language file is derived from the source, never the other way.

If a command for machine translation exists (`bin/console list | grep -i translat`), prefer it for bulk work and review its output with the rules below. Without one, translate yourself.

## 2. Translate the app texts

Read the existing file of the target language first: its wording is the glossary (Vacancy, Source, Grab, Dead Line, Connect Telegram ...). Use the same word for the same thing in every file and domain; a button named in a message (`Press "Connect Telegram"`) must match the label it names (`web` `PROFILE.CONNECT`).

- Same keys, same order, same nesting, same comments (a comment may be translated). Never touch the source file to suit a translation.
- Placeholders stay exactly as they are: `{name}` in `web` (vue-i18n), `%name%` in the other domains. Do not translate inside them, do not reorder them into a different set.
- Plural texts keep the forms of the language. `web`: forms separated by ` | `; the rule is in `assets/js/module/VueI18n.ts` (`slavicPlural` for `uk_UA`, `ru_UA`: 1 день | 2 дні | 5 днів). `validators` `RATE_LIMIT.*`: plain forms separated by `|` without `{1}`/`]1,Inf[` intervals (Symfony picks the form by the language), `%count%` in every form. A new language needs its form count in `PLURAL_FORMS` of `check.py` and, for the Vue app, a rule in `VueI18n.ts` if it has more than two forms.
- Quotes and apostrophes: use `«»` and `’` in `uk_UA` and `ru_UA`; in single-quoted YAML a plain `'` is written `''`, so prefer the typographic one. Keep emoji, `\n`, `|-` blocks and links as they are.
- `telegram` button labels (`BUTTON.*`) must differ from each other inside one language, because the bot recognises a button by its text. `COMMAND.*` (the bot menu) is shown in the default language only.
- Do not translate: brand and product names (Vacancy Grabber, Djinni, DOU, Telegram), commands (`/grab`, `/contact`, `/start`), the demo account, code identifiers.
- Short UI labels stay short: a longer word must still fit a button at 390px width (the check in step 4).

## 3. Translate the page drafts

Copy `docs/cms-pages/en_GB/<slug>.md` to `docs/cms-pages/<locale>/<slug>.md` and translate in place:

- Keep: the file name, the `slug`, `type`, `isHomepage`, `indexed`, `sitemap` rows, every HTML tag and attribute, the CMS embed blocks (`data-cms-embed-id`, their labels), Vuetify tags, the demo account, `<!-- TODO -->` comments.
- Links: every site-relative link gets the prefix of the language of the draft, the locale in lowercase with `-`: `/auth/register` becomes `/uk-ua/auth/register` in `uk_UA` and `/ru-ua/auth/register` in `ru_UA`, `/` becomes `/uk-ua`. The address names the language, so a link without the prefix would switch the visitor back to English. `/auth/logout`, `/api` and `/admin` have no prefix. Section D of the check fails on a link that differs.
- Translate: the title and intro lines of the draft, the values of `title`, `metaTitle` (up to 60 characters), `metaDescription` (up to 160), `metaKeywords`, `ogTitle`, `ogDescription`, and the visible text of `content`.
- Never write `{{` or `}}` (see `docs/cms-pages/README.md`, "Authoring rules"). Every claim stays true to the code: do not add a feature or a number the source does not have.
- The index in `docs/cms-pages/README.md` stays in English; it only needs a note when a language folder is added.

## 4. Verify

```bash
python3 .claude/skills/fix-translations/scripts/check.py        # exit 0, B5 and E-hints explained
docker compose exec -T php-fpm ./vendor/bin/codecept run unit Presentation   # TranslationFilesTest, SlavicPluralsTest, WebTranslationKeysTest
make lint && make yarn-lint
```

Then look at the result, not only at the checks: `/fix-frontend-view` at phone, tablet and desktop width with the language chosen (menu in the top bar or cookie `locale`) shows overflow and cut-off labels that longer words cause. Say which pages and languages were looked at and which were not.

When a language is new to the project, also follow README "Add a language" (env files, `LOCALE.<locale>` in the admin messages, Vuetify, dayjs and ApexCharts locales in `createApp.ts`).

## 5. Report

The sections of the check that had findings, what was translated per language (files and number of keys or pages), what was left out and why (E2 candidates, B5 values accepted), and what was not verified. Commit and push only when the user asks.
