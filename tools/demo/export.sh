#!/usr/bin/env bash
# Turns the demo WordPress (filled by build-content.php) into a static site for GitHub Pages.
#   tools/demo/export.sh /path/to/wordpress http://127.0.0.1:8899 demo
set -euo pipefail
WP_ROOT=$1; URL=${2%/}; OUT=$3
HERE=$(cd "$(dirname "$0")" && pwd)
mkdir -p "$WP_ROOT/wp-content/mu-plugins"
cp "$HERE/demo-mu.php" "$WP_ROOT/wp-content/mu-plugins/volta-demo-export.php"
TMP=$(mktemp -d)
( cd "$TMP" && wget -q -m -p -E -k -nH -e robots=off --reject-regex '(/feed/|/wp-json|xmlrpc|/wp-admin|/wp-login|\?s=|/comments/|/author/|wp-sitemap|/embed/)' "$URL/" || true )
# GitHub Pages shows 404.html for any missing address, at any depth, so its links start from the site root.
curl -s "$URL/this-page-is-not-here/" | sed "s#$URL#${BASE:-/volta-theme}#g" > "$TMP/404.html"
rm -f "$WP_ROOT/wp-content/mu-plugins/volta-demo-export.php"
rm -rf "$OUT"; mkdir -p "$OUT"; cp -r "$TMP"/. "$OUT"/; rm -rf "$TMP"
# Links: "menu/index.html" -> "menu/", and anything still pointing at the local server becomes relative.
python3 - "$OUT" "$URL" <<'PY'
import os, re, sys
out, url = sys.argv[1], sys.argv[2]
for root, _, files in os.walk(out):
    for f in files:
        if not f.endswith(('.html', '.css', '.js')) or f == '404.html':
            continue
        p = os.path.join(root, f)
        s = open(p, encoding='utf-8', errors='surrogateescape').read()
        depth = os.path.relpath(root, out).count(os.sep) + (0 if os.path.relpath(root, out) == '.' else 1)
        up = '../' * depth or './'
        s = s.replace(url + '/', up).replace(url, up.rstrip('/') or '.')
        s = re.sub(r'(href="[^"#:]*?)index\.html(["#])', r'\1\2', s)
        s = s.replace('href=""', 'href="./"')
        open(p, 'w', encoding='utf-8', errors='surrogateescape').write(s)
PY
touch "$OUT/.nojekyll"
echo "Static demo written to $OUT ($(find "$OUT" -name '*.html' | wc -l) pages)."
