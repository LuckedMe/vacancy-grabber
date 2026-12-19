#!/usr/bin/env python3
"""Builds the CSV import files of the CMS (cms-admin) from the drafts.

  export_csv.py pages [slug or /uri]                          # docs/pages/_import/import_pages_<locale>.csv
  export_csv.py faq [slug or /uri]                            # docs/faq/_import/import_faq_<locale>.csv

The format is the one of the CMS importer: UTF-8 with BOM, ";" delimiter, '"' enclosure, 1/0 booleans, one language
per file. A FAQ has the slug of its page. Every file is checked before anything is written; one error means no file. Exit code 1 on an error.
"""
import csv
import html
import io
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import drafts  # noqa: E402

IMPORT_FILES = {'pages': 'import_pages_{locale}.csv', 'faq': 'import_faq_{locale}.csv'}  # in <docs folder>/_import/ (the CMS imports one language per file)
BOM = '\ufeff'
MAX_BYTES = 2 * 1024 * 1024
PAGE_COLUMNS = ['slug', 'active', 'title', 'sub_title', 'description', 'content', 'sub_content', 'meta_title',
                'meta_keywords', 'meta_description', 'og_title', 'og_description', 'redirect', 'code_block', 'indexed',
                'sitemap_change_frequency', 'sitemap_priority', 'related_articles_title']
FAQ_COLUMNS = ['slug', 'faq_title', 'position', 'active', 'question', 'answer']
SITE_LABEL = 'Vacancy Grabber'  # the title of the site in the CMS
FAQ_EMBED = """<div class="cms-embed faq" contenteditable="false" data-cms-embed-id="faq" data-faq-slug="%(slug)s" data-site-label="%(site)s">
    <div class="cms-embed-label">FAQs</div>
    <div class="cms-embed-help">FAQ Embed Content
        <div data-help-param-id="site-label">Site: %(site)s</div>
        <div data-help-param-id="faq-slug">FAQs: %(title)s</div>
    </div>
</div>"""
FREQUENCIES = ('always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never')
LIMITS = {'title': 255, 'meta_title': 60, 'meta_description': 160, 'og_title': 255, 'meta_keywords': 1000}
NAMES = {'title': 'title', 'meta_title': 'metaTitle', 'meta_description': 'metaDescription', 'og_title': 'ogTitle',
         'meta_keywords': 'metaKeywords'}


class ExportError(Exception):
    def __init__(self, errors):
        self.errors = [errors] if isinstance(errors, str) else list(errors)
        super().__init__('; '.join(self.errors))


def resolve(wanted):
    """The index slug of a slug or an address ("/auth/login", "/" is the homepage)."""
    wanted = wanted.strip().rstrip('/') or '/'
    for row in drafts.page_index():
        if wanted in (row['slug'], row['url']) or (row['slug'] == 'homepage' and wanted == '/'):
            return row['slug']
    raise ExportError(f'"{wanted}" is not in docs/pages/README.md: a new page, or a typo')


def slugs(wanted):
    if wanted:
        return [resolve(wanted)]
    return [r['slug'] for r in drafts.page_index() if '*' not in r['slug']]


def faq_embed(locale, name):
    """The FAQ embed of the CMS for the sub_content of a page, '' when the page has no FAQ draft in this language."""
    path = drafts.ROOT / 'docs/faq' / locale / f'{name}.md'
    if not path.exists():
        return ''
    title = drafts.parse_faq(path)['title']
    return FAQ_EMBED % {'slug': name, 'site': html.escape(SITE_LABEL), 'title': html.escape(title)}


def render(columns, rows):
    out = io.StringIO()
    writer = csv.writer(out, delimiter=';', quotechar='"', doublequote=True, lineterminator='\n')
    writer.writerow(columns)
    writer.writerows(rows)
    text = BOM + out.getvalue()
    if len(text.encode('utf-8')) > MAX_BYTES:
        raise ExportError('the file is over 2 MB')
    return text


def build_pages_csv(locale, slug=None):
    rows, errors, warnings = [], [], []
    for name in slugs(slug):
        path = drafts.ROOT / 'docs/pages' / locale / f'{name}.md'
        if not path.exists():
            warnings.append(f'{locale}/{name}: no draft, skipped')
            continue
        try:
            page = drafts.parse_page(path)
        except ValueError as error:
            errors.append(str(error))
            continue
        where = f'{locale}/{name}'
        for key, limit in LIMITS.items():
            if len(page[key]) > limit:
                errors.append(f'{where}: {NAMES[key]} is {len(page[key])} characters, at most {limit}')
        if '{{' in page['content']:
            errors.append(f'{where}: "{{{{" in the content')
        try:
            sub_content = faq_embed(locale, name)
        except ValueError as error:
            errors.append(str(error))
            continue
        frequency, priority = page['sitemap'] or ('', '')
        if page['sitemap']:
            if frequency not in FREQUENCIES or not 0.1 <= float(priority) <= 1.0:
                errors.append(f'{where}: sitemap "{frequency}, {priority}" is not accepted by the CMS')
        elif page['indexed']:
            warnings.append(f'{where}: sitemap "not listed" has no CSV form, empty cells (the CMS defaults apply)')
        rows.append([name, '1', page['title'], '', '', page['content'], sub_content, page['meta_title'], page['meta_keywords'],
                     page['meta_description'], page['og_title'], page['og_description'], '', '',
                     '1' if page['indexed'] else '0', frequency, priority, ''])
    if errors:
        raise ExportError(errors)
    return render(PAGE_COLUMNS, rows), warnings


def build_faq_csv(locale, slug=None):
    """One row per question, no id: the CMS finds the FAQ by the slug of its page and the question by its position."""
    default, _ = drafts.locales()
    rows, errors, warnings = [], [], []
    for name in slugs(slug):
        if not (drafts.ROOT / 'docs/faq' / default / f'{name}.md').exists():
            if slug:
                errors.append(f'{name}: no {default} FAQ draft')
            continue
        path = drafts.ROOT / 'docs/faq' / locale / f'{name}.md'
        if not path.exists():
            warnings.append(f'{locale}/{name}: no FAQ draft, skipped')
            continue
        try:
            faq = drafts.parse_faq(path)
            count = len(drafts.parse_faq(drafts.ROOT / 'docs/faq' / default / f'{name}.md')['items'])
        except ValueError as error:
            errors.append(str(error))
            continue
        if len(faq['items']) != count:
            errors.append(f'{locale}/{name}: {len(faq["items"])} questions, the {default} draft has {count}')
            continue
        for position, (question, answer) in enumerate(faq['items'], 1):
            if len(question) > 255:
                errors.append(f'{locale}/{name}: the question "{question[:30]}..." is over 255 characters')
            if '{{' in answer:
                errors.append(f'{locale}/{name}: "{{{{" in an answer')
            rows.append([name, faq['title'], str(position), '1', question, answer])
    if errors:
        raise ExportError(errors)
    return render(FAQ_COLUMNS, rows), warnings


def main(argv):
    if not argv or argv[0] not in ('pages', 'faq'):
        print(__doc__)
        return 1
    kind, rest = argv[0], argv[1:]
    wanted = rest[0] if rest else None
    default, others = drafts.locales()
    try:
        built = {}
        for locale in [default, *others]:
            text, warnings = (build_pages_csv(locale, wanted) if kind == 'pages' else build_faq_csv(locale, wanted))
            built[locale] = (text, warnings)
    except ExportError as error:
        print('\n'.join(f'ERROR {e}' for e in error.errors))
        return 1
    folder = 'docs/pages' if kind == 'pages' else 'docs/faq'
    name = IMPORT_FILES[kind]
    for locale, (text, warnings) in built.items():
        for warning in warnings:
            print(f'warning {warning}')
        count = len(list(csv.reader(io.StringIO(text[1:]), delimiter=';'))) - 1
        if count < 1:
            print(f'{locale}: nothing to write')
            continue
        target = drafts.ROOT / folder / '_import' / name.format(locale=locale)
        target.parent.mkdir(parents=True, exist_ok=True)
        target.write_text(text, encoding='utf-8', newline='')
        print(f'{target.relative_to(drafts.ROOT)}: {count} rows')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
