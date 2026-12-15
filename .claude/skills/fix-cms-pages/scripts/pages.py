#!/usr/bin/env python3
"""Lists the CMS pages of docs/pages/README.md with the state of every language draft (read-only).

  python3 .claude/skills/fix-cms-pages/scripts/pages.py                    # all pages
  python3 .claude/skills/fix-cms-pages/scripts/pages.py <slug or /uri>     # one page: auth-login, /auth/login, /about-us

Per language: ok, missing, stale (the en_GB draft is newer than the translation: committed later, or changed and not yet
committed). The languages are LOCALES of .env, the source is DEFAULT_LOCALE.
Exit code 1 when a page asked for is not in the index.
"""
import json
import re
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[4]


def env(name):
    value = None
    for file in ('.env', '.env.local'):
        path = ROOT / file
        if path.exists():
            match = re.search(rf'^{name}=(.+)$', path.read_text(), re.M)
            if match:
                value = match.group(1).strip().strip('\'"')
    return value


def git(*args):
    return subprocess.run(['git', *args], cwd=ROOT, capture_output=True, text=True).stdout.strip()


def changed(path):
    """Time of the last commit of a file, or "now" while it has uncommitted changes."""
    if git('status', '--porcelain', '--', str(path)):
        return float('inf')
    stamp = git('log', '-1', '--format=%ct', '--', str(path))
    return float(stamp) if stamp else 0.0


default = env('DEFAULT_LOCALE') or 'en_GB'
targets = [l for l in json.loads(env('LOCALES') or '[]') if l != default]

rows = []
for line in (ROOT / 'docs/pages/README.md').read_text().splitlines():
    cells = [c.strip() for c in line.strip().strip('|').split('|')]
    if len(cells) >= 6 and re.match(r'^`[a-z0-9*-]+`', cells[1]) and cells[0] != 'Page':
        rows.append({'page': cells[0], 'slug': re.sub(r'[` ]|\(.*', '', cells[1]), 'url': cells[2].strip('`'), 'access': cells[3], 'purpose': cells[4]})

wanted = sys.argv[1] if len(sys.argv) > 1 else None
if wanted:
    wanted = wanted.strip().rstrip('/') or '/'
    rows = [r for r in rows if wanted in (r['slug'], r['url'])
            or (r['slug'] == 'homepage' and wanted == '/')]
    if not rows:
        print(f'"{wanted}" is not in docs/pages/README.md: a new page (ask the user for its purpose), or a typo')
        sys.exit(1)

print(f'source {default}, languages {targets}\n')
for r in rows:
    if '*' in r['slug']:  # a pattern such as article-*: optional pages, no draft
        print(f'{r["slug"]:22} {r["url"]:24} {r["access"]:20} no draft needed')
        continue
    src = ROOT / f'docs/pages/{default}/{r["slug"]}.md'
    state = []
    for locale in targets:
        path = ROOT / f'docs/pages/{locale}/{r["slug"]}.md'
        if not src.exists():
            state.append(f'{locale}: -')
        elif not path.exists():
            state.append(f'{locale}: missing')
        else:
            state.append(f'{locale}: ' + ('stale' if changed(src) > changed(path) else 'ok'))
    print(f'{r["slug"]:22} {r["url"]:24} {r["access"]:20} {default}: {"ok" if src.exists() else "missing":8} ' + '  '.join(state))
    if wanted:
        print(f'\n  {r["page"]}: {r["purpose"]}')
