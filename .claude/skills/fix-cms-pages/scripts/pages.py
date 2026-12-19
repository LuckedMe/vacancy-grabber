#!/usr/bin/env python3
"""Lists the CMS pages of docs/cms-pages/README.md with the state of every language draft (read-only).

  python3 .claude/skills/fix-cms-pages/scripts/pages.py                    # all pages
  python3 .claude/skills/fix-cms-pages/scripts/pages.py <slug or /uri>     # one page: auth-login, /auth/login, /about-us
  python3 .claude/skills/fix-cms-pages/scripts/pages.py --faq [slug or /uri]   # the same for docs/cms-faq (the FAQ drafts)

Per language: ok, missing, stale (the en_GB draft is newer than the translation: committed later, or changed and not yet
committed). The languages are LOCALES of .env, the source is DEFAULT_LOCALE.
Exit code 1 when a page asked for is not in the index.
"""
import re
import subprocess
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from drafts import ROOT, locales, page_index  # noqa: E402


def git(*args):
    return subprocess.run(['git', *args], cwd=ROOT, capture_output=True, text=True).stdout.strip()


def changed(path):
    """Time of the last commit of a file, or "now" while it has uncommitted changes."""
    if git('status', '--porcelain', '--', str(path)):
        return float('inf')
    stamp = git('log', '-1', '--format=%ct', '--', str(path))
    return float(stamp) if stamp else 0.0


args = [a for a in sys.argv[1:] if a != '--faq']
faq = '--faq' in sys.argv[1:]
folder = 'docs/cms-faq' if faq else 'docs/cms-pages'
default, targets = locales()
rows = page_index()

wanted = args[0] if args else None
if wanted:
    wanted = wanted.strip().rstrip('/') or '/'
    rows = [r for r in rows if wanted in (r['slug'], r['url'])
            or (r['slug'] == 'homepage' and wanted == '/')]
    if not rows:
        print(f'"{wanted}" is not in docs/cms-pages/README.md: a new page (ask the user for its purpose), or a typo')
        sys.exit(1)

print(f'source {default}, languages {targets}\n')
for r in rows:
    if '*' in r['slug']:  # a pattern such as article-*: optional pages, no draft
        print(f'{r["slug"]:22} {r["url"]:24} {r["access"]:20} no draft needed')
        continue
    src = ROOT / f'{folder}/{default}/{r["slug"]}.md'
    state = []
    for locale in targets:
        path = ROOT / f'{folder}/{locale}/{r["slug"]}.md'
        if not src.exists():
            state.append(f'{locale}: -')
        elif not path.exists():
            state.append(f'{locale}: missing')
        else:
            state.append(f'{locale}: ' + ('stale' if changed(src) > changed(path) else 'ok'))
    print(f'{r["slug"]:22} {r["url"]:24} {r["access"]:20} {default}: {"ok" if src.exists() else "missing":8} ' + '  '.join(state))
    if wanted:
        print(f'\n  {r["page"]}: {r["purpose"]}')
