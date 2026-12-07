# The demo site

`demo/` is a static copy of a real WordPress running Volta's Theme with the example child theme,
**Starla's Snack Shack**. GitHub Pages publishes it at https://voltarae.github.io/volta-theme/
(`.github/workflows/pages.yml`).

To rebuild it after changing the theme:

1. Start a throwaway WordPress (SQLite is fine) with `themes/voltas-theme` and
   `themes/voltas-theme-child` in `wp-content/themes`, served at, say, `http://127.0.0.1:8899`.
2. `WP_ROOT=/path/to/wordpress php tools/demo/build-content.php http://127.0.0.1:8899`
   (deletes every post and page in that WordPress, then adds the demo's pictures, pages, menus and settings).
3. `tools/demo/export.sh /path/to/wordpress http://127.0.0.1:8899 demo`
   (copies every page and file it links to, with links that work under `/volta-theme/`).
4. Commit `demo/` and push.

The pictures are Starla and her snacks from `themes/voltas-theme-child/assets/images/`, with
a short Media Library title (what the lightbox button says) and a long description (the alt text).
