#!/usr/bin/env python3
"""Writes themes/voltas-theme/assets/css/dividers.css: the section divider shapes.

Each shape is drawn by Volta's Theme itself (no third-party artwork): an SVG used as a CSS
mask, filled area along the top edge, 1200x120, stretched to the section's width. Run this
after changing a shape; the Checks workflow fails if the CSS is out of date.
"""
import os
from urllib.parse import quote

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'themes', 'voltas-theme', 'assets', 'css', 'dividers.css')


def zigzag():
    d = 'M0 0H1200V40'
    x, down = 1200, True
    while x > 0:
        x -= 50
        d += 'L%d %d' % (x, 100 if down else 40)
        down = not down
    return d + 'Z'


WAVE = 'M0 0H1200V60C1100 120 1000 120 900 60S700 0 600 60S400 120 300 60S100 0 0 60Z'
SHAPES = {
    'wave': [(WAVE, 1)],
    'layers': [
        ('M0 0H1200V96C1000 40 800 40 600 80S200 120 0 70Z', 0.3),
        ('M0 0H1200V76C1050 110 850 20 600 56S150 104 0 40Z', 0.55),
        ('M0 0H1200V44C1000 84 820 6 600 34S180 76 0 20Z', 1),
    ],
    'curve': [('M0 0H1200Q600 240 0 0Z', 1)],
    'arch': [('M0 0H1200V120Q600 -120 0 120Z', 1)],
    'slant': [('M0 0H1200L0 120Z', 1)],
    'triangle': [('M0 0H1200L600 120Z', 1)],
    'zigzag': [(zigzag(), 1)],
}
COLORS = ['base', 'surface', 'primary', 'secondary', 'accent', 'contrast']


def svg(paths):
    body = ''.join(
        "<path d='%s'%s/>" % (d, '' if o == 1 else " fill-opacity='%s'" % o) for d, o in paths
    )
    raw = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120' preserveAspectRatio='none'>%s</svg>" % body
    return 'url("data:image/svg+xml,%s")' % quote(raw, safe=" ='/:.,-")


lines = [
    '/*',
    " * Section dividers: Volta's Theme. Made by tools/make-dividers.py; edit that, not this file.",
    ' *',
    ' * Classes on a Group or Cover block (set in the editor under "Section shapes"):',
    ' *   v-div-top-<shape>, v-div-bottom-<shape>   shape: ' + ', '.join(SHAPES),
    ' *   v-div-c-top-<colour>, v-div-c-bottom-<colour>  colour of the section next to it (default base)',
    ' *   v-div-sm, v-div-lg (height), v-div-flip (mirror left to right)',
    ' *',
    ' * The shapes are CSS masks on ::before and ::after: decorative, no extra markup, nothing for',
    ' * screen readers. Without the theme the section is simply a plain rectangle.',
    ' */',
    '[class*="v-div-top-"], [class*="v-div-bottom-"] { position: relative; --v-div-h: clamp(36px, 6vw, 80px); }',
    '.v-div-sm { --v-div-h: clamp(24px, 3vw, 44px); }',
    '.v-div-lg { --v-div-h: clamp(56px, 10vw, 140px); }',
    '[class*="v-div-top-"]::before, [class*="v-div-bottom-"]::after {',
    '\tcontent: ""; position: absolute; left: 0; right: 0; height: var(--v-div-h); z-index: 2; pointer-events: none;',
    '\t-webkit-mask-size: 100% 100%; mask-size: 100% 100%; -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat;',
    '}',
    '[class*="v-div-top-"]::before { top: -1px; background: var(--v-div-top-c, var(--v-base, #fff)); -webkit-mask-image: var(--v-div-top); mask-image: var(--v-div-top); }',
    '[class*="v-div-bottom-"]::after { bottom: -1px; background: var(--v-div-bottom-c, var(--v-base, #fff)); -webkit-mask-image: var(--v-div-bottom); mask-image: var(--v-div-bottom); transform: scaleY(-1); }',
    '.v-div-flip::before { transform: scaleX(-1); }',
    '.v-div-flip::after { transform: scale(-1, -1); }',
    '',
    '/* Room for the shape, unless the block sets its own padding. */',
    '[class*="v-div-top-"]:not([style*="padding-top"]) { padding-top: calc(var(--v-div-h) + var(--v-pad-y, 2rem)); }',
    '[class*="v-div-bottom-"]:not([style*="padding-bottom"]) { padding-bottom: calc(var(--v-div-h) + var(--v-pad-y, 2rem)); }',
    '',
    '/* Sections that touch: no gap between them, so the shapes meet. */',
    '.entry-content > [class*="v-div-bottom-"] + *, .entry-content > * + [class*="v-div-top-"] { margin-top: 0; }',
    '.entry-content > [class*="v-div-"]:has(+ *) { margin-bottom: 0; }',
    '/* In the editor, ::after also draws the selected-block outline: keep the shape at the bottom. */',
    '.block-editor-block-list__block[class*="v-div-bottom-"]::after { top: auto !important; }',
    '.is-root-container > [class*="v-div-bottom-"] + *, .is-root-container > * + [class*="v-div-top-"] { margin-top: 0; }',
    '',
]
for name, paths in SHAPES.items():
    url = svg(paths)
    lines.append('.v-div-top-%s { --v-div-top: %s; }' % (name, url))
    lines.append('.v-div-bottom-%s { --v-div-bottom: %s; }' % (name, url))
lines.append('')
for c in COLORS:
    lines.append('.v-div-c-top-%s { --v-div-top-c: var(--wp--preset--color--%s); }' % (c, c))
    lines.append('.v-div-c-bottom-%s { --v-div-bottom-c: var(--wp--preset--color--%s); }' % (c, c))
lines += [
    '',
    '@media (forced-colors: active) {',
    '\t[class*="v-div-top-"]::before, [class*="v-div-bottom-"]::after { display: none; }',
    '}',
    '@media print {',
    '\t[class*="v-div-top-"]::before, [class*="v-div-bottom-"]::after { display: none; }',
    '}',
    '',
]
with open(OUT, 'w', newline='\n') as f:
    f.write('\n'.join(lines))
print('Wrote', os.path.relpath(OUT, ROOT))
