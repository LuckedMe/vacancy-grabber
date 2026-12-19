import csv
import io
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import drafts  # noqa: E402
import export_csv  # noqa: E402

PAGE = """# T

## CMS fields

| Field | Value |
|---|---|
| slug | `%(slug)s` |
| title | Title %(slug)s |
| metaTitle | %(meta_title)s |
| metaDescription | %(meta_description)s |
| metaKeywords | a, b |
| ogTitle | OG |
| ogDescription | OG text |
| indexed | `%(indexed)s` |
| sitemap | %(sitemap)s |

## content

```html
%(content)s
```
"""

FAQ = """# FAQ

| Field | Value |
|---|---|
| title | Working with %(slug)s |

## Q1?

```html
<p>A1</p>
```

## Q2?

```html
<p>A2</p>
```
"""

INDEX = """| Page | Slug | URL | Access | Purpose | Draft | Translations |
|---|---|---|---|---|---|---|
| Home | `homepage` (marked as homepage) | `/` | public | x | [h](en_GB/homepage.md) | - |
| Login | `auth-login` | `/auth/login` | public | x | [l](en_GB/auth-login.md) | - |
"""


def page(slug, **over):
    values = dict(slug=slug, meta_title='Meta', meta_description='Desc', indexed='true',
                  sitemap='change frequency: yearly, priority: 0.5', content='<p>x</p>')
    values.update(over)
    return PAGE % values


class Base(unittest.TestCase):
    def setUp(self):
        self.tmp = Path(tempfile.mkdtemp())
        self.old = drafts.ROOT
        drafts.ROOT = self.tmp
        (self.tmp / '.env').write_text("DEFAULT_LOCALE=en_GB\nLOCALES='[\"en_GB\",\"uk_UA\"]'\n")
        (self.tmp / 'docs/cms-pages').mkdir(parents=True)
        (self.tmp / 'docs/cms-pages/README.md').write_text(INDEX)
        (self.tmp / 'docs/cms-faq').mkdir(parents=True)

    def tearDown(self):
        drafts.ROOT = self.old

    def put(self, folder, locale, slug, text):
        path = self.tmp / 'docs' / f'cms-{folder}' / locale / f'{slug}.md'
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(text, encoding='utf-8')

    def rows(self, text):
        assert text.startswith('\ufeff')
        return list(csv.reader(io.StringIO(text[1:]), delimiter=';', quotechar='"'))


class PagesCsvTest(Base):
    def test_header_is_the_cms_column_order(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        text, _ = export_csv.build_pages_csv('en_GB')
        self.assertEqual(['slug', 'active', 'title', 'sub_title', 'description', 'content', 'sub_content', 'meta_title',
                          'meta_keywords', 'meta_description', 'og_title', 'og_description', 'redirect', 'code_block',
                          'indexed', 'sitemap_change_frequency', 'sitemap_priority', 'related_articles_title'],
                         self.rows(text)[0])

    def test_content_with_semicolon_quote_and_newline_round_trips(self):
        html = '<p class="a;b">He said "hi"\nnext</p>'
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', content=html))
        row = self.rows(export_csv.build_pages_csv('en_GB')[0])[1]
        self.assertEqual(html, row[5])

    def test_indexed_and_active_are_1_or_0(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', indexed='false'))
        row = self.rows(export_csv.build_pages_csv('en_GB')[0])[1]
        self.assertEqual(('1', '0', 'yearly', '0.5'), (row[1], row[14], row[15], row[16]))

    def test_not_listed_sitemap_gives_empty_cells_and_a_warning(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', sitemap='not listed'))
        text, warnings = export_csv.build_pages_csv('en_GB')
        row = self.rows(text)[1]
        self.assertEqual(('', ''), (row[15], row[16]))
        self.assertTrue(any('auth-login' in w and 'sitemap' in w for w in warnings))

    def test_not_listed_sitemap_of_a_non_indexed_page_gives_no_warning(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', sitemap='not listed', indexed='false'))
        self.assertEqual([], export_csv.build_pages_csv('en_GB', slug='auth-login')[1])

    def test_meta_title_over_60_is_an_error(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', meta_title='x' * 61))
        with self.assertRaises(export_csv.ExportError) as ctx:
            export_csv.build_pages_csv('en_GB')
        self.assertIn('metaTitle', str(ctx.exception))

    def test_meta_description_over_160_is_an_error(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', meta_description='x' * 161))
        with self.assertRaises(export_csv.ExportError):
            export_csv.build_pages_csv('en_GB')

    def test_double_braces_in_content_is_an_error(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login', content='<p>{{ x }}</p>'))
        with self.assertRaises(export_csv.ExportError):
            export_csv.build_pages_csv('en_GB')

    def test_sub_content_holds_the_faq_embed_when_the_language_has_a_faq_draft(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        self.put('pages', 'uk_UA', 'auth-login', page('auth-login'))
        self.put('faq', 'en_GB', 'auth-login', FAQ % {'slug': 'auth-login'})
        row = self.rows(export_csv.build_pages_csv('en_GB')[0])[1]
        self.assertEqual(
            '<div class="cms-embed faq" contenteditable="false" data-cms-embed-id="faq" data-faq-slug="auth-login" '
            'data-site-label="Vacancy Grabber">\n'
            '    <div class="cms-embed-label">FAQs</div>\n'
            '    <div class="cms-embed-help">FAQ Embed Content\n'
            '        <div data-help-param-id="site-label">Site: Vacancy Grabber</div>\n'
            '        <div data-help-param-id="faq-slug">FAQs: Working with auth-login</div>\n'
            '    </div>\n</div>', row[6])
        self.assertEqual('', self.rows(export_csv.build_pages_csv('uk_UA')[0])[1][6])

    def test_content_never_holds_the_faq_embed(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        self.put('faq', 'en_GB', 'auth-login', FAQ % {'slug': 'auth-login'})
        self.assertNotIn('cms-embed', self.rows(export_csv.build_pages_csv('en_GB')[0])[1][5])

    def test_faq_title_is_escaped_in_the_embed(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        self.put('faq', 'en_GB', 'auth-login', (FAQ % {'slug': 'x'}).replace('Working with x', 'A <b> & "c"'))
        self.assertIn('FAQs: A &lt;b&gt; &amp; &quot;c&quot;</div>', self.rows(export_csv.build_pages_csv('en_GB')[0])[1][6])

    def test_single_slug_writes_one_row(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        self.put('pages', 'en_GB', 'homepage', page('homepage'))
        rows = self.rows(export_csv.build_pages_csv('en_GB', slug='/auth/login')[0])
        self.assertEqual(['auth-login'], [r[0] for r in rows[1:]])

    def test_faq_cli_writes_into_the_locale_folder_of_the_faqs(self):
        self.put('faq', 'en_GB', 'auth-login', FAQ % {'slug': 'auth-login'})
        self.assertEqual(0, export_csv.main(['faq']))
        self.assertTrue((self.tmp / 'docs/cms-import/faq_en_GB.csv').exists())

    def test_unknown_slug_exits_1(self):
        self.assertEqual(1, export_csv.main(['pages', '/nope']))

    def test_cli_writes_a_file_per_locale_and_skips_missing_drafts(self):
        self.put('pages', 'en_GB', 'auth-login', page('auth-login'))
        self.assertEqual(0, export_csv.main(['pages']))
        self.assertTrue((self.tmp / 'docs/cms-import/pages_en_GB.csv').exists())
        self.assertFalse((self.tmp / 'docs/cms-import/pages_uk_UA.csv').exists())


class FaqCsvTest(Base):
    def setup_faq(self):
        self.put('faq', 'en_GB', 'auth-login', FAQ % {'slug': 'auth-login'})
        self.put('faq', 'uk_UA', 'auth-login', (FAQ % {'slug': 'auth-login'}).replace('Working with', 'Робота з').replace('Q1?', 'П1?'))

    def test_a_row_per_question_keyed_by_the_page_slug_and_no_id(self):
        self.setup_faq()
        rows = self.rows(export_csv.build_faq_csv('en_GB')[0])
        self.assertEqual(['slug', 'faq_title', 'position', 'active', 'question', 'answer'], rows[0])
        self.assertEqual(['auth-login', 'Working with auth-login', '1', '1', 'Q1?', '<p>A1</p>'], rows[1])
        self.assertEqual(['auth-login', 'Working with auth-login', '2', '1', 'Q2?', '<p>A2</p>'], rows[2])

    def test_translated_locale_has_its_own_texts_and_the_same_slug_and_positions(self):
        self.setup_faq()
        rows = self.rows(export_csv.build_faq_csv('uk_UA')[0])
        self.assertEqual(['auth-login', 'Робота з auth-login', '1', '1', 'П1?', '<p>A1</p>'], rows[1])

    def test_question_count_differing_from_the_source_is_an_error(self):
        self.setup_faq()
        path = self.tmp / 'docs/cms-faq/uk_UA/auth-login.md'
        path.write_text(path.read_text().split('## Q2?')[0])
        with self.assertRaises(export_csv.ExportError) as ctx:
            export_csv.build_faq_csv('uk_UA')
        self.assertIn('auth-login', str(ctx.exception))

    def test_single_slug_writes_only_its_items(self):
        self.setup_faq()
        self.put('faq', 'en_GB', 'homepage', FAQ % {'slug': 'homepage'})
        rows = self.rows(export_csv.build_faq_csv('en_GB', slug='/auth/login')[0])
        self.assertEqual({'auth-login'}, {r[0] for r in rows[1:]})

    def test_single_slug_without_a_source_draft_is_an_error(self):
        with self.assertRaises(export_csv.ExportError):
            export_csv.build_faq_csv('en_GB', slug='/auth/login')

    def test_a_language_without_a_draft_is_skipped_with_a_warning(self):
        self.setup_faq()
        (self.tmp / 'docs/cms-faq/uk_UA/auth-login.md').unlink()
        text, warnings = export_csv.build_faq_csv('uk_UA')
        self.assertEqual(1, len(self.rows(text)))
        self.assertTrue(any('auth-login' in w for w in warnings))

    def test_answer_with_double_braces_is_an_error(self):
        self.put('faq', 'en_GB', 'auth-login', (FAQ % {'slug': 'x'}).replace('A1', '{{ a }}'))
        with self.assertRaises(export_csv.ExportError):
            export_csv.build_faq_csv('en_GB')


if __name__ == '__main__':
    unittest.main()
