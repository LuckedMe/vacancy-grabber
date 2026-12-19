#!/usr/bin/env python3
"""Checks the translations of the project against its LOCALES (read-only).

  python3 .claude/skills/fix-translations/scripts/check.py            # whole report
  python3 .claude/skills/fix-translations/scripts/check.py --since REF  # also: source texts changed since a git ref

Exit code 1 when something must be fixed (sections A, B, D, E1, E3); the other findings are hints to read.
Needs only python3 and PyYAML; runs on the host, nothing is written.
"""
import json
import re
import subprocess
import sys
from pathlib import Path

import yaml

ROOT = Path(__file__).resolve().parents[4]
PLURAL_FORMS = {'uk': 3, 'ru': 3, 'pl': 3, 'cs': 3, 'sk': 3, 'be': 3}  # languages not listed: 2 forms are expected
failures = 0


def env(name):
    value = None
    for file in ('.env', '.env.local'):
        path = ROOT / file
        if path.exists():
            match = re.search(rf'^{name}=(.+)$', path.read_text(), re.M)
            if match:
                value = match.group(1).strip().strip('\'"')
    return value


def flatten(node, prefix=''):
    flat = {}
    for key, value in (node or {}).items():
        path = f'{prefix}.{key}' if prefix else str(key)
        if isinstance(value, dict):
            flat.update(flatten(value, path))
        else:
            flat[path] = str(value)
    return flat


def load(domain, locale):
    return flatten(yaml.safe_load((ROOT / f'translations/{domain}.{locale}.yaml').read_text()))


def domains(locale):
    return sorted(p.name.split('.')[0] for p in (ROOT / 'translations').glob(f'*.{locale}.yaml'))


def forms(domain, text):
    return text.split(' | ') if domain == 'web' else text.split('|')


def placeholders(text):
    return sorted(set(re.findall(r'%[A-Za-z_]+%|\{[A-Za-z_]+\}', text)))


def report(title, lines, fail=False):
    global failures
    print(f'\n== {title}')
    if not lines:
        print('   ok')
        return
    for line in lines[:60]:
        print('   ' + line)
    if len(lines) > 60:
        print(f'   ... {len(lines) - 60} more')
    if fail:
        failures += 1


default = env('DEFAULT_LOCALE') or 'en_GB'
locales = json.loads(env('LOCALES') or f'["{default}"]')
targets = [l for l in locales if l != default]
print(f'DEFAULT_LOCALE={default}  LOCALES={locales}  targets={targets}')

# A. files
lines = []
for locale in targets:
    missing = sorted(set(domains(default)) - set(domains(locale)))
    extra = sorted(set(domains(locale)) - set(domains(default)))
    lines += [f'{locale}: missing translations/{d}.{locale}.yaml' for d in missing]
    lines += [f'{locale}: translations/{d}.{locale}.yaml has no {default} source' for d in extra]
report('A. translation files per language', lines, True)

# B. keys, placeholders, plural forms
missing_l, extra_l, ph_l, plural_l, same_l = [], [], [], [], []
for locale in targets:
    for domain in sorted(set(domains(default)) & set(domains(locale))):
        src, dst = load(domain, default), load(domain, locale)
        want = PLURAL_FORMS.get(locale.split('_')[0], 2)
        missing_l += [f'{domain}.{locale}: missing {k}' for k in src if k not in dst]
        extra_l += [f'{domain}.{locale}: not in {default}: {k}' for k in dst if k not in src]
        for key, text in src.items():
            if key not in dst:
                continue
            if any(placeholders(f) != placeholders(text) for f in forms(domain, dst[key])):
                ph_l.append(f'{domain}.{locale} {key}: placeholders {placeholders(dst[key])} != {placeholders(text)}')
            if len(forms(domain, text)) > 1 and len(forms(domain, dst[key])) != want:
                plural_l.append(f'{domain}.{locale} {key}: {len(forms(domain, dst[key]))} plural forms, {want} expected')
            if dst[key] == text and re.search(r'[A-Za-z]{4,}', re.sub(r'%\w+%|\{\w+\}', '', text)):
                same_l.append(f'{domain}.{locale} {key}: same as {default}: {text[:50]!r}')
report('B1. keys missing in a language', missing_l, True)
report('B2. keys a language has but the source has not', extra_l, True)
report('B3. placeholders that differ', ph_l, True)
report('B4. plural forms (a language not in PLURAL_FORMS expects 2: check its rule, see README "Add a language")', plural_l, True)
report('B5. value identical to the source (untranslated? brand names and codes are fine)', same_l)

# C. changed source texts
if '--since' in sys.argv:
    ref = sys.argv[sys.argv.index('--since') + 1]
    lines = []
    for domain in domains(default):
        try:
            old = flatten(yaml.safe_load(subprocess.run(
                ['git', 'show', f'{ref}:translations/{domain}.{default}.yaml'], cwd=ROOT, capture_output=True, text=True, check=True).stdout))
        except subprocess.CalledProcessError:
            old = {}
        new = load(domain, default)
        lines += [f'{domain} {k}: new' for k in new if k not in old]
        lines += [f'{domain} {k}: changed' for k in new if k in old and old[k] != new[k]]
        lines += [f'{domain} {k}: removed' for k in old if k not in new]
    report(f'C. source texts changed since {ref}: translate again', lines)

# D. docs/cms-pages drafts
pages = ROOT / 'docs/cms-pages'
src_pages = {p.name: p for p in (pages / default).glob('*.md')}
lines = []


# Addresses that have no language in them: the same in every draft. Every other site-relative link of a draft
# carries the prefix of the language of the draft (`/vacancies` is `/uk-ua/vacancies`, `/` is `/uk-ua`), because the
# address names the language and a CMS text cannot adapt a link to the visitor.
NO_PREFIX = ('/auth/logout', '/api', '/admin', '/telegram', '/lucked-me-cms-client')


def prefix_of(locale):
    return '' if locale == default else '/' + locale.lower().replace('_', '-')


def localize(link, locale):
    if link.split('?')[0].split('#')[0].startswith(NO_PREFIX):
        return link
    return prefix_of(locale) + ('' if link == '/' and locale != default else link)


def facts(text, locale=None):
    links = re.findall(r'(?:href="|\]\()(/[^")\s]*)', text)

    return {
        'fences': text.count('```'),
        'embeds': sorted(re.findall(r'data-cms-embed-id="([^"]+)"', text)),
        'links': sorted(localize(link, locale) for link in links) if locale else sorted(links),
        'vtags': sorted(set(re.findall(r'<(v-[a-z-]+)', text))),
    }


for locale in targets:
    folder = pages / locale
    have = {p.name: p for p in folder.glob('*.md')} if folder.exists() else {}
    lines += [f'{locale}: missing docs/cms-pages/{locale}/{n}' for n in sorted(set(src_pages) - set(have))]
    lines += [f'{locale}: docs/cms-pages/{locale}/{n} has no {default} source' for n in sorted(set(have) - set(src_pages))]
    for name in sorted(set(src_pages) & set(have)):
        a, b = src_pages[name].read_text(), have[name].read_text()
        for what, left in facts(a, locale).items():
            if left != facts(b)[what]:
                lines.append(f'{locale}/{name}: {what} differ from {default}' + (f' (the links of a {locale} draft start with {prefix_of(locale) or "/"})' if what == 'links' else ''))
        if '{{' in b:
            lines.append(f'{locale}/{name}: contains "{{{{" (breaks the Vue template)')
        for field, limit in (('metaTitle', 60), ('metaDescription', 160)):
            m = re.search(rf'^\| {field} \| (.*) \|$', b, re.M)
            if m and len(m.group(1)) > limit:
                lines.append(f'{locale}/{name}: {field} is {len(m.group(1))} characters, limit {limit}')
report('D. docs/cms-pages drafts per language', lines, True)

# E. use of translations in the code
web = load('web', default)
assets = '\n'.join(p.read_text() for p in (ROOT / 'assets/js').rglob('*') if p.suffix in ('.vue', '.ts') and p.name != 'temp.vue')
used = set(re.findall(r'(?<![A-Za-z_])(?:\$?t|tc|translate)\(\s*[\'"]([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)[\'"]', assets))
used |= set(re.findall(r'keypath="([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)"', assets))
report('E1. keys used in assets/js that web.%s.yaml lacks' % default, sorted(k for k in used if k not in web), True)
twig = '\n'.join(p.read_text() for p in (ROOT / 'src').rglob('*.twig'))
used_twig = set(re.findall(r"'([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)'\s*\|\s*trans\(\s*\{[^}]*\}\s*,\s*'web'", twig))
report('E1b. keys used in Twig with the web domain that web.%s.yaml lacks' % default, sorted(k for k in used_twig if k not in web), True)
unused = [k for k in web if k not in used and k not in used_twig and k not in assets and k not in twig]
report('E2. web keys no code mentions (dynamic keys such as t(`A.${x}`) look unused: read before deleting)', sorted(unused))

known = set()
for domain in domains(default):
    known |= set(load(domain, default))
for p in ROOT.glob('src/**/translations/*.yaml'):
    known |= set(flatten(yaml.safe_load(p.read_text())))
php_unknown = []
for p in (ROOT / 'src').rglob('*.php'):
    for key in set(re.findall(r"""(?:trans|translate|text|speak|isButton)\(\s*['"]([A-Z][A-Z0-9_]*(?:\.[A-Z0-9_]+)+)['"]""", p.read_text())):
        if key not in known:
            php_unknown.append(f'{p.relative_to(ROOT)}: {key}')
report('E3. keys used in PHP that no translations file defines', sorted(php_unknown), True)

# E4. hardcoded English in Vue templates (heuristic)
hard = []
attr = re.compile(r'(?<![:\w@#-])(label|title|text|placeholder|hint|aria-label|subtitle)="([^"{]*[A-Za-z]{3,}[^"]*)"')
for p in sorted((ROOT / 'assets/js').rglob('*.vue')):
    if p.name in ('temp.vue', 'DefaultPage.vue', 'AppAlert.vue', 'AppFlash.vue'):  # dev demo components
        continue
    m = re.search(r'<template>(.*)</template>\s*(?=<script)', p.read_text(), re.S)
    tpl = re.sub(r'<!--.*?-->', '', m.group(1), flags=re.S) if m else ''
    for a in attr.finditer(tpl):
        if a.group(2).startswith('@'):  # a handle such as @name is no sentence
            continue
        hard.append(f'{p.relative_to(ROOT)}: {a.group(0).strip()[:70]}')
    for n in re.finditer(r'>([^<>]*)<', tpl):
        text = re.sub(r'\{\{.*?\}\}', '', n.group(1), flags=re.S).strip()
        if re.search(r'[A-Za-z]{3,}', text):
            hard.append(f'{p.relative_to(ROOT)}: text "{" ".join(text.split())[:60]}"')
report('E4. hardcoded text in Vue templates (a dev demo component or a placeholder like @name may be fine)', hard)

print('\nRESULT:', 'fix the sections marked above' if failures else 'nothing to fix')
sys.exit(1 if failures else 0)
