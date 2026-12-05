#!/usr/bin/env python3
"""Write themes/<slug>/languages/<slug>.pot from the theme's PHP and JS.

Plain Python, no WP-CLI needed: finds __(), _e(), esc_html__(), esc_html_e(), esc_attr__(),
esc_attr_e(), _x(), _n() calls with the theme's text domain, and pattern titles.
Usage: python3 tools/make-pot.py [slug]   (default voltas-theme)
"""
import os, re, sys, datetime

slug = sys.argv[1] if len(sys.argv) > 1 else 'voltas-theme'
root = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'themes', slug)
root = os.path.normpath(root)

STR = r"""('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*")"""
SIMPLE = re.compile(r"\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*" + STR + r"\s*,\s*['\"]" + re.escape(slug) + r"['\"]\s*\)")
CONTEXT = re.compile(r"\b(?:_x|esc_html_x|esc_attr_x)\(\s*" + STR + r"\s*,\s*" + STR + r"\s*,\s*['\"]" + re.escape(slug) + r"['\"]\s*\)")
PLURAL = re.compile(r"\b_n\(\s*" + STR + r"\s*,\s*" + STR + r"\s*,[^,]+,\s*['\"]" + re.escape(slug) + r"['\"]\s*\)")
TRANSLATOR = re.compile(r"/\*\s*translators:(.*?)\*/", re.S)


def unq(s):
    q = s[0]
    body = s[1:-1]
    if q == "'":
        return body.replace("\\'", "'").replace('\\\\', '\\')
    return bytes(body, 'utf-8').decode('unicode_escape').encode('latin-1').decode('utf-8')


def po(s):
    return '"' + s.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n') + '"'


entries = {}  # (ctx, msgid, plural) -> {'refs': [], 'comments': []}


def add(key, ref, comment=None):
    e = entries.setdefault(key, {'refs': [], 'comments': []})
    e['refs'].append(ref)
    if comment and comment not in e['comments']:
        e['comments'].append(comment)


for dirpath, dirs, files in os.walk(root):
    dirs[:] = sorted(d for d in dirs if d not in ('node_modules', 'vendor', '.git'))
    for f in sorted(files):
        if not f.endswith(('.php', '.js')):
            continue
        path = os.path.join(dirpath, f)
        rel = os.path.relpath(path, root)
        text = open(path, encoding='utf-8').read()

        def line(pos):
            return text.count('\n', 0, pos) + 1

        def note(pos):
            before = text[max(0, pos - 300):pos]
            m = list(TRANSLATOR.finditer(before))
            return 'translators:' + m[-1].group(1).strip() if m else None

        for m in SIMPLE.finditer(text):
            add((None, unq(m.group(1)), None), f'{rel}:{line(m.start())}', note(m.start()))
        for m in CONTEXT.finditer(text):
            add((unq(m.group(2)), unq(m.group(1)), None), f'{rel}:{line(m.start())}', note(m.start()))
        for m in PLURAL.finditer(text):
            add((None, unq(m.group(1)), unq(m.group(2))), f'{rel}:{line(m.start())}', note(m.start()))
        if rel.startswith('patterns' + os.sep) and f.endswith('.php'):
            t = re.search(r'^\s*\*\s*Title:\s*(.+)$', text, re.M)
            if t:
                add(('Pattern title', t.group(1).strip(), None), rel)

style = open(os.path.join(root, 'style.css'), encoding='utf-8').read()
hdr = {}
for k in ('Theme Name', 'Description', 'Author', 'Author URI', 'Theme URI', 'Version'):
    m = re.search(r'^\s*' + k + r':\s*(.+)$', style, re.M)
    hdr[k] = m.group(1).strip() if m else ''
for k in ('Theme Name', 'Description', 'Author', 'Author URI', 'Theme URI'):
    if hdr[k]:
        add((None, hdr[k], None), 'style.css', k + ' of the theme')

out = [
    '# Copyright (C) {} {}'.format(datetime.date.today().year, hdr['Author']),
    '# This file is distributed under the GNU General Public License v2 or later.',
    'msgid ""', 'msgstr ""',
    po('Project-Id-Version: {} {}\n'.format(hdr['Theme Name'], hdr['Version'])),
    po('MIME-Version: 1.0\n'), po('Content-Type: text/plain; charset=UTF-8\n'),
    po('Content-Transfer-Encoding: 8bit\n'), po('X-Domain: {}\n'.format(slug)), '',
]
for (ctx, msgid, plural), e in entries.items():
    for c in e['comments']:
        out.append('#. ' + c)
    out.append('#: ' + ' '.join(e['refs'][:8]))
    if '%' in msgid:
        out.append('#, php-format')
    if ctx:
        out.append('msgctxt ' + po(ctx))
    out.append('msgid ' + po(msgid))
    if plural:
        out += ['msgid_plural ' + po(plural), 'msgstr[0] ""', 'msgstr[1] ""']
    else:
        out.append('msgstr ""')
    out.append('')

os.makedirs(os.path.join(root, 'languages'), exist_ok=True)
dest = os.path.join(root, 'languages', slug + '.pot')
open(dest, 'w', encoding='utf-8').write('\n'.join(out))
print(f'{len(entries)} strings -> {os.path.relpath(dest)}')
