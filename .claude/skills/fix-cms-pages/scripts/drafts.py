"""Shared helpers of the fix-cms-pages scripts: project settings and the parsers of the Markdown drafts."""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[4]
FENCE = re.compile(r'```html\n(.*?)\n```', re.S)
ROW = re.compile(r'^\|\s*([^|]+?)\s*\|\s*(.*?)\s*\|\s*$')


def env(name):
    value = None
    for file in ('.env', '.env.local'):
        path = ROOT / file
        if path.exists():
            match = re.search(rf'^{name}=(.+)$', path.read_text(), re.M)
            if match:
                value = match.group(1).strip().strip('\'"')
    return value


def locales():
    """(DEFAULT_LOCALE, the other LOCALES)."""
    default = env('DEFAULT_LOCALE') or 'en_GB'
    return default, [l for l in json.loads(env('LOCALES') or '[]') if l != default]


def page_index():
    """The rows of docs/cms-pages/README.md: dicts with page, slug, url, access, purpose."""
    rows = []
    for line in (ROOT / 'docs/cms-pages/README.md').read_text().splitlines():
        cells = [c.strip() for c in line.strip().strip('|').split('|')]
        if len(cells) >= 6 and re.match(r'^`[a-z0-9*-]+`', cells[1]) and cells[0] != 'Page':
            rows.append({'page': cells[0], 'slug': re.sub(r'[` ]|\(.*', '', cells[1]), 'url': cells[2].strip('`'),
                         'access': cells[3], 'purpose': cells[4]})
    return rows


def _fields(text):
    fields = {}
    for line in text.splitlines():
        match = ROW.match(line)
        if match and match.group(1) not in ('Field', '---') and not set(match.group(1)) <= set('-'):
            fields[match.group(1)] = match.group(2).strip('`')
    return fields


def _block(text, where):
    match = FENCE.search(text)
    if not match:
        raise ValueError(f'{where}: no html block')
    return match.group(1)


def parse_page(path):
    text = Path(path).read_text(encoding='utf-8')
    head, sep, body = text.partition('\n## content\n')
    if not sep:
        raise ValueError(f'{path}: no "## content" section')
    fields = _fields(head)
    need = ('slug', 'title', 'metaTitle', 'metaDescription', 'metaKeywords', 'ogTitle', 'ogDescription', 'indexed', 'sitemap')
    missing = [k for k in need if k not in fields]
    if missing:
        raise ValueError(f'{path}: missing CMS fields {", ".join(missing)}')
    sitemap = re.match(r'change frequency:\s*(\w+),\s*priority:\s*([0-9.]+)', fields['sitemap'])
    return {
        'slug': fields['slug'], 'title': fields['title'], 'meta_title': fields['metaTitle'],
        'meta_description': fields['metaDescription'], 'meta_keywords': fields['metaKeywords'],
        'og_title': fields['ogTitle'], 'og_description': fields['ogDescription'],
        'indexed': fields['indexed'] == 'true', 'sitemap': sitemap.groups() if sitemap else None,
        'content': _block(body, str(path)),
    }


def parse_faq(path):
    text = Path(path).read_text(encoding='utf-8')
    parts = re.split(r'^## (.+)$', text, flags=re.M)
    fields = _fields(parts[0])
    if 'title' not in fields:
        raise ValueError(f'{path}: no title field')
    items = [(parts[i].strip(), _block(parts[i + 1], f'{path}: {parts[i].strip()}')) for i in range(1, len(parts), 2)]
    if not items:
        raise ValueError(f'{path}: no questions')
    return {'title': fields['title'], 'items': items}
