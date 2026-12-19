import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import drafts  # noqa: E402

PAGE = """# About

Purpose.

## CMS fields

| Field | Value |
|---|---|
| slug | `about-us` |
| type | page |
| title | About Vacancy Grabber |
| metaTitle | About; Grabber |
| metaDescription | Why it exists. |
| metaKeywords | about, grabber |
| ogTitle | About OG |
| ogDescription | OG text |
| indexed | `true` |
| sitemap | %s |

## content

```html
<p class="a;b">He said "hi"
second line</p>
```

## Notes for editors
"""

FAQ = """# FAQ: Vacancies

| Field | Value |
|---|---|
| page | `vacancies` |
| title | Working with vacancies |

## What do the statuses mean?

```html
<p>One</p>
```

## How do I record it?

```html
<p>Two</p>
```
"""


def write(text):
    handle = tempfile.NamedTemporaryFile('w', suffix='.md', delete=False, encoding='utf-8')
    handle.write(text)
    handle.close()
    return Path(handle.name)


class ParsePageTest(unittest.TestCase):
    def test_parse_page_reads_fields(self):
        page = drafts.parse_page(write(PAGE % 'change frequency: yearly, priority: 0.5'))
        self.assertEqual('about-us', page['slug'])
        self.assertEqual('About; Grabber', page['meta_title'])
        self.assertEqual('OG text', page['og_description'])
        self.assertIs(True, page['indexed'])
        self.assertEqual(('yearly', '0.5'), page['sitemap'])

    def test_parse_page_not_listed_sitemap_is_none(self):
        self.assertIsNone(drafts.parse_page(write(PAGE % 'not listed'))['sitemap'])

    def test_parse_page_keeps_html_with_semicolons_and_quotes(self):
        content = drafts.parse_page(write(PAGE % 'not listed'))['content']
        self.assertEqual('<p class="a;b">He said "hi"\nsecond line</p>', content)

    def test_parse_page_without_content_block_raises(self):
        with self.assertRaises(ValueError):
            drafts.parse_page(write(PAGE.split('## content')[0]))


class ParseFaqTest(unittest.TestCase):
    def test_parse_faq_reads_title_and_items_in_order(self):
        faq = drafts.parse_faq(write(FAQ))
        self.assertEqual('Working with vacancies', faq['title'])
        self.assertEqual([('What do the statuses mean?', '<p>One</p>'), ('How do I record it?', '<p>Two</p>')], faq['items'])

    def test_parse_faq_without_items_raises(self):
        with self.assertRaises(ValueError):
            drafts.parse_faq(write(FAQ.split('## What')[0]))


if __name__ == '__main__':
    unittest.main()
