# fix-cms-pages: FAQs and CSV import files Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** The `fix-cms-pages` skill also manages the FAQ drafts and writes per-locale CSV import files that the CMS (`cms-admin.local`) accepts.

**Architecture:** The Markdown drafts in `docs/pages/<locale>` and `docs/faq/<locale>` stay the source. A small Python library parses them; `pages.py` gets a FAQ status mode; a new `export_csv.py` validates the drafts against the CMS importer's rules and writes the CSV files. `SKILL.md` and the two READMEs describe the new actions.

**Tech Stack:** Python 3 standard library only (`csv`, `re`, `json`, `unittest`), the skill's existing scripts, Markdown.

**Spec:** [docs/superpowers/specs/2026-12-19-cms-pages-faq-csv-design.md](../specs/2026-12-19-cms-pages-faq-csv-design.md)

## Global Constraints

- CSV: UTF-8 with BOM, delimiter `;`, enclosure `"`, `escape: ''` (no escape character; quotes are doubled), booleans `1`/`0`, one language per file, at most 2 MB.
- Page CSV columns: `slug, active, title, sub_title, description, content, sub_content, meta_title, meta_keywords, meta_description, og_title, og_description, redirect, code_block, indexed, sitemap_change_frequency, sitemap_priority, related_articles_title`. `og_image` and `homepage` are not in the file.
- Sitemap frequency is one of `always, hourly, daily, weekly, monthly, yearly, never`; priority `0.1` to `1.0` with one decimal.
- FAQ CSV columns: `id, faq_title, position, active, question, answer`; the importer updates by `id` and never creates rows.
- Limits: `meta_title` at most 60 characters, `meta_description` at most 160, `title`/`og_title` at most 255, `meta_keywords` at most 1000; no `{{` in any HTML.
- Import order: `en_GB` first (only it creates new slugs), then `uk_UA`, `ru_UA`. Languages come from `LOCALES` of `.env`, the source from `DEFAULT_LOCALE`.
- Generated files go to `docs/pages/import/<locale>/pages.csv` and `docs/faq/import/<locale>/faq-items.csv`.
- Project rule: commit only when the user asks. This plan has no commit steps.
- Test command for the scripts: `python3 -m unittest discover -s .claude/skills/fix-cms-pages/scripts -p 'test_*.py' -v` (run from the project root).

## Review Focus

- A draft cell containing `;`, `"` or a line break (HTML content) survives the CSV round trip unchanged.
- A page whose sitemap field is `not listed`: empty `sitemap_*` cells (entity defaults) and a warning, not an error.
- `<faq faq-id="TODO-<slug>">` in a page: replaced by the id from `docs/faq/README.md` when filled in, otherwise kept and reported.
- The CMS export has a different number of items for a FAQ than the draft has questions: an error naming the FAQ, no file written.
- A single slug or URI (`/auth/login`) writes only that page's row; an unknown one exits with code 1.

## File structure

| File | Responsibility |
|---|---|
| `.claude/skills/fix-cms-pages/scripts/drafts.py` (create) | `env`, `locales`, `parse_page`, `parse_faq`; shared by the other scripts |
| `.claude/skills/fix-cms-pages/scripts/test_drafts.py` (create) | tests of the parsers |
| `.claude/skills/fix-cms-pages/scripts/pages.py` (modify) | `--faq` status over `docs/faq`; uses `drafts.env` |
| `.claude/skills/fix-cms-pages/scripts/export_csv.py` (create) | `pages` and `faq` sub-commands, validation, CSV writing |
| `.claude/skills/fix-cms-pages/scripts/test_export_csv.py` (create) | tests of both sub-commands |
| `docs/faq/<locale>/{about-us,sitemap,notes,companies,grab-logs}.md` (create) | the missing FAQ drafts |
| `docs/pages/<locale>/<those slugs>.md`, `docs/faq/README.md`, `docs/pages/README.md` (modify) | `<faq>` tag, index rows, "Importing" sections |
| `.claude/skills/fix-cms-pages/SKILL.md` (modify) | actions 5 and 6, finish step |

---

### Task 1: Draft parsers

**Files:**
- Create: `.claude/skills/fix-cms-pages/scripts/drafts.py`, `.claude/skills/fix-cms-pages/scripts/test_drafts.py`
- Modify: `.claude/skills/fix-cms-pages/scripts/pages.py` (replace its own `env` with `from drafts import env`)

**Interfaces:**
- Produces:
  - `ROOT: Path` (project root), `env(name: str) -> str | None`, `locales() -> tuple[str, list[str]]` (default, the other locales).
  - `parse_page(path: Path) -> dict` with keys `slug, title, meta_title, meta_description, meta_keywords, og_title, og_description, indexed (bool), sitemap (None | tuple[str, str]), content (str)`; raises `ValueError(message with the path)` when the table, a required field or the `html` block under `## content` is missing.
  - `parse_faq(path: Path) -> dict` with keys `title: str`, `items: list[tuple[str, str]]` (question, answer HTML, in file order); raises `ValueError` likewise.

- [ ] **Step 1: Write failing tests** in `test_drafts.py` using temporary files: `test_parse_page_reads_fields` (the `about-us` table shape: `sitemap | change frequency: yearly, priority: 0.5` gives `("yearly", "0.5")`), `test_parse_page_not_listed_sitemap_is_none`, `test_parse_page_keeps_html_with_semicolons_and_quotes`, `test_parse_page_without_content_block_raises`, `test_parse_faq_reads_title_and_items_in_order`, `test_parse_faq_without_items_raises`.
- [ ] **Step 2: Run them**; expected: `ModuleNotFoundError: drafts`.
- [ ] **Step 3: Implement `drafts.py`.** Read the table rows with a regex on `| key | value |` lines (values stripped of backticks), the `html` block as the first fenced block after `## content`; FAQ items are each `## <question>` heading followed by its fenced `html` block, skipping the `# FAQ:` heading and the field table.
- [ ] **Step 4: Run the tests**; expected: all pass. Also run `python3 -c "import sys; sys.path.insert(0,'.claude/skills/fix-cms-pages/scripts'); import drafts, glob; [drafts.parse_page(__import__('pathlib').Path(p)) for p in glob.glob('docs/pages/*/*.md') if not p.endswith('README.md')]"` and expect no exception on the 45 existing page drafts (same for `parse_faq` on `docs/faq/*/*.md`).

### Task 2: FAQ status

**Files:**
- Modify: `.claude/skills/fix-cms-pages/scripts/pages.py`

**Interfaces:**
- Consumes: `drafts.env`, `drafts.locales`.
- Produces: `pages.py --faq [slug or /uri]`: the same table as today, with the state of `docs/faq/<locale>/<slug>.md` (`ok`, `missing`, `stale`; `en_GB` shows `missing` when a page has no FAQ draft), and a last column with the `CMS FAQ id` from `docs/faq/README.md` (`TODO` or the id). Without `--faq` the output stays exactly as it is.

- [ ] **Step 1:** Run `python3 .claude/skills/fix-cms-pages/scripts/pages.py > /tmp/claude-1000/s/415500848511/scratchpad/before.txt` to keep today's output.
- [ ] **Step 2:** Implement the `--faq` flag (parse `sys.argv` for it before the slug argument; the draft directory becomes a variable).
- [ ] **Step 3:** Verify: the output without the flag equals `before.txt`; with `--faq` it lists the 9 existing FAQ drafts as `ok` and `about-us`, `sitemap`, `notes`, `companies`, `grab-logs` as `missing`; `--faq /vacancies` shows one row and exit code 0; `--faq /nope` exits 1.

### Task 3: Pages CSV

**Files:**
- Create: `.claude/skills/fix-cms-pages/scripts/export_csv.py`, `.claude/skills/fix-cms-pages/scripts/test_export_csv.py`

**Interfaces:**
- Consumes: `drafts.parse_page`, `drafts.locales`, the index row slugs of `docs/pages/README.md` (reuse the row parser of `pages.py` by moving it into `drafts.py` as `page_index() -> list[dict]` with keys `slug, url`; `pages.py` then imports it).
- Produces:
  - `build_pages_csv(locale: str, slug: str | None = None, faq_ids: dict[str, str] | None = None) -> tuple[str, list[str]]`: the file text (with BOM) and the warnings.
  - CLI: `python3 .claude/skills/fix-cms-pages/scripts/export_csv.py pages [slug or /uri]`, writes `docs/pages/import/<locale>/pages.csv` for every locale (a draft that does not exist in a locale is skipped with a warning), prints each file and its row count, exit code 1 on a validation error or an unknown slug.

- [ ] **Step 1: Write failing tests** (temporary draft tree, `ROOT` patched): `test_header_is_the_cms_column_order`, `test_content_with_semicolon_quote_and_newline_round_trips` (read back with `csv.reader(delimiter=';', quotechar='"', doublequote=True)`), `test_indexed_and_active_are_1_or_0`, `test_not_listed_sitemap_gives_empty_cells_and_a_warning`, `test_meta_title_over_60_is_an_error`, `test_meta_description_over_160_is_an_error`, `test_double_braces_in_content_is_an_error`, `test_todo_faq_id_replaced_when_known_kept_and_warned_when_not`, `test_single_slug_writes_one_row`, `test_unknown_slug_exits_1`.
- [ ] **Step 2: Run them**; expected: fail (no module).
- [ ] **Step 3: Implement.** Row values: `active` = `1`; `sub_title`, `description`, `sub_content`, `redirect`, `code_block`, `related_articles_title` empty; `og_description` from the draft; `indexed` as `1`/`0`; `sitemap_*` from the tuple; write with `csv.writer(delimiter=';', quotechar='"', doublequote=True, lineterminator='\n')`, `BOM` first. Collect all errors before writing anything (all or nothing, as the importer does). FAQ ids come from the table of `docs/faq/README.md` (a helper `faq_ids() -> dict[slug, id]` that skips `TODO`). Reject a file over 2 MB.
- [ ] **Step 4: Run the tests**; expected: pass.
- [ ] **Step 5: Run the CLI for all pages.** Expected: three files (`en_GB`, `uk_UA`, `ru_UA`), 15 rows each minus pages without a draft, exit 0. Open one file with `python3 -c` and `csv.reader` to confirm every row has the same number of cells as the header.

### Task 4: FAQ items CSV

**Files:**
- Modify: `.claude/skills/fix-cms-pages/scripts/export_csv.py`, `.claude/skills/fix-cms-pages/scripts/test_export_csv.py`

**Interfaces:**
- Consumes: `drafts.parse_faq`, `drafts.locales`.
- Produces:
  - `read_cms_export(path: Path) -> dict[str, list[dict]]`: the CSV exported from the CMS (`id, faq_title, position, ...`), grouped by `faq_title` and ordered by integer `position`.
  - `build_faq_csv(locale: str, cms: dict[str, list[dict]], slug: str | None = None) -> tuple[str, list[str]]`.
  - CLI: `export_csv.py faq --cms-export <file> [slug or /uri]`, writes `docs/faq/import/<locale>/faq-items.csv` for every locale; exit code 1 when a FAQ is not matched.

The CMS export is made in `en_GB`, so a FAQ is matched by the `title` of the `en_GB` draft equal to `faq_title`; every locale then uses the item `id`s of that FAQ and its own title in `faq_title`.

- [ ] **Step 1: Write failing tests:** `test_matches_by_en_gb_title_and_keeps_item_ids`, `test_translated_locale_uses_its_own_questions_with_the_same_ids`, `test_item_count_mismatch_is_an_error_naming_the_faq`, `test_draft_without_a_cms_faq_is_an_error`, `test_active_is_1_and_position_is_kept`, `test_single_slug_writes_only_its_items`.
- [ ] **Step 2: Run them**; expected: fail.
- [ ] **Step 3: Implement** as described; the same writer and all-or-nothing rule as in Task 3.
- [ ] **Step 4: Run the tests**; expected: pass. With a hand-made CMS export file in the scratchpad (3 items for "Working with vacancies"), run the CLI for `vacancies` and compare the item count with `docs/faq/en_GB/vacancies.md`.

### Task 5: The missing FAQ drafts

**Files:**
- Create: `docs/faq/{en_GB,uk_UA,ru_UA}/{about-us,sitemap,notes,companies,grab-logs}.md`
- Modify: the matching `docs/pages/<locale>/<slug>.md` (add `<faq faq-id="TODO-<slug>"></faq>` and the editor note, as `docs/pages/en_GB/vacancies.md` lines 56 and 64 do), `docs/faq/README.md` (five rows)

**Interfaces:**
- Consumes: the FAQ draft format of `docs/faq/en_GB/vacancies.md`; the facts table of `docs/faq/README.md`.

- [ ] **Step 1:** For each of the five pages read its template and controller (`getPage(`), and the code behind every claim (limits in `config/packages/rate_limiter.yaml`, the note and company-note behaviour in `src/Application`, the grab log in the grab-logs screen). Write 3 to 5 questions per page in `en_GB`; a claim with no code behind it is left out or marked `<!-- TODO -->`.
- [ ] **Step 2:** Translate to `uk_UA` and `ru_UA` with the rules of step 3 of `fix-translations`; screen names are copied from `translations/web.<locale>.yaml`.
- [ ] **Step 3:** Add the tag and note to the five page drafts in all three languages; add the rows to `docs/faq/README.md`.
- [ ] **Step 4:** Verify: `pages.py --faq` shows every page `ok` in the three languages; `python3 .claude/skills/fix-translations/scripts/check.py` is green; `pages.py` (without the flag) shows nothing `stale` for the five pages.

### Task 6: Skill text, READMEs and the import files

**Files:**
- Modify: `.claude/skills/fix-cms-pages/SKILL.md`, `docs/pages/README.md`, `docs/faq/README.md`
- Generate: `docs/pages/import/<locale>/pages.csv`

- [ ] **Step 1:** In `SKILL.md` add: the file table rows for FAQs and the import folders; **action-5** (check, create, update and translate FAQ drafts, all or one; a single FAQ needs a slug or URI, ask for it as for pages); **action-6** (build the CSV: pages with `export_csv.py pages [slug]`; FAQ items only after the user created the FAQs in the CMS and exported the items CSV, then `export_csv.py faq --cms-export <file>`; ask for the file path if it was not given; stop and say so if it is missing); the finish step runs the unit tests and both status scripts. Mention that `/home/vitaly/workspace/www/nastiksot-vps/cms-admin.local` is the importer source and needs `/add-dir` only when the user wants it changed.
- [ ] **Step 2:** Add an "Importing" section to both READMEs: the order of steps (import `en_GB` first, then `uk_UA` and `ru_UA`, each in the language picked on the list page with `?tl=`; delimiter `;`, enclosure `"`; the homepage and `og_image` by hand; FAQ ids written into the table and into the page tags; the CMS cache cleared as in the project README "CMS content cache").
- [ ] **Step 3:** Run `export_csv.py pages`; expected: the three `pages.csv` files exist.
- [ ] **Step 4:** Final verification: the unit tests, `pages.py`, `pages.py --faq`, `fix-translations/scripts/check.py`. Report what changed per page and language, the pages whose sitemap is `not listed` (empty cells), the FAQ ids still `TODO`, and that the FAQ CSV waits for the CMS export.

---

## Self-review

- Spec coverage: FAQ management (Tasks 2, 5, 6), CSV per locale (3, 4), single page or FAQ by slug or URI (2, 3, 4, 6), import order and folders (Global Constraints, 6), validation (3, 4), missing FAQ drafts (5), docs (6). The CMS-side code is untouched, as the non-goals say.
- Names used across tasks: `parse_page`, `parse_faq`, `page_index`, `faq_ids`, `build_pages_csv`, `build_faq_csv`, `read_cms_export`.
- One open point for you: pages marked `sitemap | not listed` get empty `sitemap_*` cells, so the CMS applies its defaults (`weekly`, `0.5`); the CSV has no way to say "not in the sitemap". Say so if those pages need `indexed = 0` instead.
