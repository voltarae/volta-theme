# Volta's WordPress Theme

| Folder | Theme |
|---|---|
| `themes/voltas-theme` | Volta's Theme, the parent framework every site builds on |
| `themes/bearcreek-cpa` | Bear Creek CPA (child) |
| `themes/fireside-law` | Fireside Law (child) |

Add a new client by putting its child theme in `themes/<slug>/` with
`Update URI: https://github.com/voltarae/volta-theme`. Every release builds a zip
for each folder, stamped with the release version, so one release updates every site.

---

## Volta's Theme

A lightweight WordPress parent theme and framework for building many client sites, each as
a small child theme. It replaces page builders like Divi with the block editor, ships no
third-party scripts or fonts, and updates every site from this repository's GitHub releases
with a **Safe Update** flow:

1. UpdraftPlus full backup
2. Health check of the live site (home, a few pages, the 404 page, the Dashboard)
3. Rollback copy of the theme, then install the new version
4. Same health check again, plus new fatal errors in the PHP error log
5. Anything newly broken → the previous version is put back automatically
6. UpdraftPlus full backup of the updated site

Even WordPress's own "Update now" button is protected: a rollback copy is saved before the
update and, for 15 minutes afterwards, a fatal error coming from the theme restores the
previous version on the spot.

## Releasing an update

1. Commit and push your changes.
2. GitHub → **Releases → Draft a new release** → tag with a higher version, e.g. `v1.2.0`,
   write what changed (sites show this as "What's new") → **Publish release**.
3. The `Release theme zips` Action checks PHP syntax, builds one zip per folder in `themes/`,
   stamps the tag's version into each `style.css`, and attaches them to the release (about a minute).
4. Sites see it within 30 minutes, or straight away with **Check for updates now** under
   **Appearance → Volta's Theme**. Run **Safe Update** there.

You never edit `Version:` by hand; the tag is the version.

### Private repository

Each site needs a fine-grained token with read-only **Contents** access to this repository,
in `wp-config.php`:

```php
define( 'VOLTA_GITHUB_TOKEN', 'github_pat_...' );
```

### Pointing at a different repository

Change the `Update URI:` line in `style.css` (`https://github.com/OWNER/REPO`). Any theme
with a GitHub Update URI is handled the same way, including child themes with their own
repositories.

## Building a new site

**Appearance → Volta's Theme → New child theme**: name, colours, header layout, heading
font, contact details. It creates the child theme on the site or downloads it as a zip (with
its own release workflow if you give it a repository).

A child theme is usually three files:

| File | Purpose |
|---|---|
| `theme.json` | The six palette colours. Keep the slugs, change the colours. |
| `style.css` | Header (`Template: voltas-theme`) and site CSS; override `--v-*` tokens here. |
| `functions.php` | Contact details, layout defaults, feature switches (filters below). |

### Palette slugs

`primary` (brand dark) · `secondary` (brand mid) · `accent` (dark, behind light text) ·
`surface` (light sections) · `base` (page background) · `contrast` (body text).
Patterns, block styles, header and footer all use these, so recolouring a site is a
`theme.json` change.

### CSS tokens (override in the child's `style.css`)

`--v-topbar-bg`, `--v-topbar-text`, `--v-header-bg`, `--v-header-text`, `--v-menu-text`,
`--v-menu-hover`, `--v-menu-transform`, `--v-menu-spacing`, `--v-footer-bg`,
`--v-footer-text`, `--v-footer-bottom-bg`, `--v-footer-bottom-text`, `--v-logo-max`,
`--v-radius`, `--v-gutter`.

### Filters

| Filter | Use |
|---|---|
| `volta_features` | `topbar`, `footer-contact`, `divi-cleanup`, `patterns`, `child-generator` on/off |
| `volta_business_defaults` | Default phone, email, address, footer heading… (editable in the Customizer) |
| `volta_layout_defaults` | `header_layout` (`centered`/`inline`), `sticky_header` |
| `volta_block_styles` | Add or remove block style variations |
| `volta_icons` | Add inline SVG icons for `volta_icon()` |
| `volta_pattern_category_label` | Name of the pattern category in the inserter |
| `volta_guard_check_targets` | Pages the Safe Update health check loads |

### Actions

`volta_before_header`, `volta_header_inner_start`, `volta_header_inner_end`,
`volta_after_header`, `volta_topbar_end`, `volta_before_footer`, `volta_footer_contact_end`,
`volta_after_footer`, `volta_before_body_end`.

### Template parts

Copy any file from `template-parts/` into the child theme at the same path to replace it:
`header/topbar.php`, `header/branding.php`, `header/navigation.php`, `footer/contact.php`,
`footer/bottom.php`, `content-summary.php`, `content-none.php`.

### Block styles and helpers

`is-style-checklist` (List), `is-style-offset-shadow` (Image), `is-style-feature` and
`is-style-notch` (Group), `.v-center` (text that stays centred in every WordPress version),
`.v-team` (team photo grid). Page template **Full width, no title** for pages that start
with their own hero.

## How the update pieces fit

| File | Role |
|---|---|
| `inc/updates/class-volta-github-updater.php` | Reads the latest release, adds it to WordPress's update data, handles private downloads |
| `inc/updates/class-volta-safe-update.php` | AJAX steps behind the Safe Update button |
| `inc/updates/class-volta-updraft.php` | Queues UpdraftPlus "Backup Now" and polls until it finishes |
| `inc/updates/guard/volta-update-guard.php` | Must-use plugin (copied to `wp-content/mu-plugins/`): snapshots, health check, rollback, 15-minute fatal-error watch. Loads before themes so it works when the theme is broken. **Bump its `Version:` when you change it**, or sites keep the old copy. |
| `inc/updates/class-volta-guard-installer.php` | Installs/updates the guard, snapshots before every theme update |
| `assets/js/safe-update.js` | Runs the steps from the browser |

Snapshots live in `wp-content/volta-rollback/` (web access denied by `.htaccess`; on nginx
the files are PHP that exits when loaded directly). The broken copy from the last rollback
is kept there as `<theme>.failed` for inspection.

Keep the AJAX action names stable: during an update the page that started it talks to the
new version's handlers.

`inc/admin/release-workflow.yml` is a copy of `.github/workflows/release.yml` that the child
theme generator puts into new child themes; keep the two in sync.

## Requirements

WordPress 6.6+, PHP 7.4+, direct file access (the usual case; hosts that ask for FTP details
can't do one-click updates). UpdraftPlus is optional but recommended.
