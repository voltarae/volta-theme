# Volta's Theme

An accessible-first, lightweight WordPress theme by **[Volta Rae](https://voltarae.com/)**, with a
setup wizard, so a new site goes from fresh install to finished pages in a few minutes.
Free to use under the GPL. If you'd like a site built on it, or help with yours,
get in touch with Volta at [info@voltarae.com](mailto:info@voltarae.com).

**[See the demo site](https://voltarae.github.io/volta-theme/)**: Starla's Snack Shack, the example child theme.

![Starla's Snack Shack, the example site made with Volta's Theme](docs/screenshots/home.png)

## Install

1. Download **`voltas-theme.zip`** and **`voltas-theme-child.zip`** from the
   [latest release](https://github.com/voltarae/volta-theme/releases/latest).
2. In WordPress: **Appearance → Themes → Add New → Upload Theme**. Upload Volta's Theme first,
   then the child theme, and activate the child theme.
3. Follow **Appearance → Volta's Theme → Set up**. A notice on the Dashboard points there.

Use the child theme so your own changes are never overwritten when Volta's Theme updates.
Most people never touch a file: everything below is a setting.

## What you get

- **Setup wizard** (Appearance → Volta's Theme → Set up), six short steps that can each be
  skipped or redone:
  1. Site name, tagline and time zone.
  2. Logo, one of six colour schemes shown as little page previews (every one checked for
     readable contrast) or your own colours, with a warning if a pair is hard to read, the
     header layout and the button shape.
  3. Contact details for the top bar and footer.
  4. Starter pages built from the theme's sections (Home, About, Services, Contact, News,
     Accessibility), with the main and footer menus and the front page set.
  5. WordPress's own defaults: readable web addresses, the "Hello world!" post and Sample
     Page moved to the Trash (only if unedited), comments off, search engine visibility.
  6. Branding.
- **Branding** (Appearance → Volta's Theme → Branding): the site's logo and colours on the
  log-in page, the WordPress menu hidden from the admin bar, WordPress news removed from the
  Dashboard, your own Dashboard footer text, a **Help with your site** box saying who looks
  after the site, and the footer's copyright line (`© {year} {name}`).
- **Section shapes**: waves, layered waves, curves, arches, slants, arrows and zigzags on the
  top or bottom edge of any Group or Cover block, in any palette colour, three heights,
  mirrored if you like. Pure CSS: no images, no scripts, nothing for screen readers to trip on.
- **Section panel** on every Group and Cover block (Avada calls these containers): content
  width (narrow, normal, wide, edge to edge), space above and below, height (half or full
  screen, content centred; Group only, Cover has its own), a soft or lifted shadow, and the
  shaped edges above.
- **Site style** (Appearance → Customize → Site style): site width, content width, wide or
  boxed layout, button shape (square, rounded, pill) and capitals or normal case on buttons.
- **Page templates**: *Full width, no title*, *Full width, with title* (sections with a
  background run edge to edge, text stays a readable width) and *Blank canvas* (no header or
  footer, for landing pages). All three work on posts too.
- **The block editor, no page builder.** Pages stay fast and small, and the content keeps
  working if the theme is ever switched off: every setting is saved as a class name.
- **Design tools in the editor**
  - **Slider** block: images, covers or whole sections, 1–4 per view.
  - **Lightbox**: "Enlarge images on click" on any Image or Gallery. Each picture becomes a
    button named from its short **Media Library title** ("Enlarge: Cosmo Cookie"), never from
    its alt text, which stays the long description of the picture. The viewer is a native
    dialog: keyboard, swipe, Home/End, a counter, a loading state, and focus back where you were.
  - **Responsive panel** on layout blocks: hide on phones, tablets or desktops; stack columns
    on tablets; reverse the order when stacked.
  - **Section styles** for Group and Columns: plain, light, dark, brand colour.
  - **Patterns** (Patterns → Site sections): hero, hero with a wave, hero slider, features,
    services, image and text, team, testimonials, stats, pricing, FAQ, gallery, call to action,
    page header, accessibility statement.
- **Forms**: Gravity Forms, WPForms, Contact Form 7, Fluent Forms, Formidable and Ninja Forms
  get the same accessible look (visible labels, 44px fields, focus rings, errors shown with an
  icon and words, not colour alone). Pair them with a honeypot or Cloudflare Turnstile.
- **SEO plugins**: no duplicate titles or schema from the theme; Yoast, Rank Math, SEOPress
  or All in One SEO breadcrumbs show above page titles when turned on in the plugin.
- **Privacy**: no third-party scripts, fonts or CDNs. The optional footer map is the only
  outside content, and it's off by default.
- **Translation ready** (`languages/voltas-theme.pot`) with right-to-left support.
- **Calling Card** (optional, off until you turn it on): a contact card page at
  yoursite.com/card/ with tap to call, tap to email, Add to Contacts, a QR code and Share. Fill
  it in under Appearance → Customize → Site details & layout → Calling Card and tick “Show my
  Calling Card”. The phone number and email load after the page opens, so they aren't in its
  source. You can put a lightning bolt or an emoji in the middle of the QR code. Make a stand-alone
  card at https://voltarae.com/calling-card/; its code is at https://github.com/voltarae/calling-card
  (keep `assets/js/calling-card.js` the same as `calling-card.js` there). Calling Card's files
  (`inc/calling-card.php`, `assets/js/calling-card.js`) are under the GNU AGPL v3 or later.
- **Editing your site** under Dashboard: a plain-words guide for the people who run the site.
- **Safe updates** from this repository's GitHub releases (below).

| Section shapes | Setup: logo and colours |
|---|---|
| ![Section shapes](docs/screenshots/dividers.png) | ![The colours step of the setup](docs/screenshots/setup.png) |

| Branded log-in page | Dashboard with "Help with your site" |
|---|---|
| ![Log-in page in the site's colours](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

## Coming from Avada

Avada does everything through its own builder and a 1,000-option panel. Volta's Theme gets the
same everyday results from WordPress's own block editor plus a few small, accessible extras, so
pages stay light (the demo's home page is about 14 KB of HTML and 19 KB of CSS and script,
compressed) and keep their content if the theme is ever switched off.

| Avada | Volta's Theme |
|---|---|
| Site width, content width | Customize → Site style: site width and content width in pixels |
| Wide or boxed layout | Customize → Site style: wide or boxed |
| Container padding, width, min height, centring | Section panel: space above and below, content width, height (content centred) |
| Container background colour, gradient, image, video, parallax | Group and Cover blocks (colour, gradient, image, video, fixed background) |
| Section separators | Shaped edges: wave, layered waves, curve, arch, slant, arrow, zigzag; any palette colour, three heights, mirrored |
| Box shadow on containers | Section panel: soft or lifted shadow |
| Hide on mobile / tablet / desktop | Responsive panel: hide per device, stack columns on tablets, reverse order |
| Global colour palette | Six palette colours in theme.json, six ready-made schemes in the setup, contrast checked |
| Button styles | Button shape (square, rounded, pill), capitals or not; fill or outline per button |
| Typography, Google Fonts | Fonts in theme.json, loaded from the theme itself (no Google requests); Appearance → Fonts uploads more |
| Header layouts, sticky header, top bar | Logo centred or left, sticky header, contact top bar |
| Page title bar, breadcrumbs | *Full width, with title* template; breadcrumbs from Yoast, Rank Math, SEOPress or AIOSEO |
| Avada Slider / Revolution Slider | Slider block (accessible carousel, no autoplay unless asked, pause button) |
| Lightbox | Accessible lightbox on any Image or Gallery |
| Avada Forms | Your form plugin, styled to match (six supported) |
| Footer widgets, copyright | Contact column, copyright line with {year} and {name}, footer menu |
| Not in Volta's Theme | Mega menus, portfolio post types, WooCommerce styling, a drag-and-drop builder. Use the block editor and a plugin if a site truly needs one. |

## Accessibility

The theme aims at **WCAG 2.2 AA** and is checked with axe on every pattern.

- Skip link; landmarks; one H1 per page; headings in order in every pattern.
- A strong focus ring everywhere (3px, with a contrasting halo), light on dark sections;
  Windows high-contrast mode respected.
- Targets at least 44×44px: slider and lightbox buttons, form fields, accordion headings.
- **Slider** follows the WAI-ARIA carousel pattern: real buttons before the slides, "1 of 3"
  slide labels, off-screen slides hidden from keyboard and screen readers, arrow keys,
  swipe. Autoplay is off by default; when on it has a pause button, stops on hover or
  keyboard focus, and never plays for visitors who ask for reduced motion.
- **Lightbox** uses the browser's own dialog: each photo is a button named after its alt
  text, focus moves in and back out, Escape closes, "Image 2 of 8" and the caption are read
  out. Without JavaScript the photos are plain images.
- **Accordions** use the native Details block, so they work with every keyboard and screen
  reader without scripts.
- Motion is turned off for visitors who ask for reduced motion.
- The responsive "reverse order" switch only changes the visual order; the editor explains
  when that's safe to use.

The **Accessibility statement** pattern gives each site a starting page; fill in the
`[Fill in: …]` parts.

---

## Safe Update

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

## Child themes

### The example child theme: Starla's Snack Shack

`themes/voltas-theme-child/` is **Starla's Snack Shack**, a finished child theme for a pretend
space-age snack bar run by Starla, the pixel-art star bot from
[Starmatic](https://github.com/voltarae/starmatic): Starla teal, cookie gold and moon cream,
Bebas Neue headings (loaded from the theme), square buttons with an 8-bit shadow, and the logo on
the left. It's what the [demo site](https://voltarae.github.io/volta-theme/) runs. Every release
builds `voltas-theme-child.zip`. Rename it and change its colours to start your own, or make a
fresh one with the generator below. It never updates itself (`Update URI: false`), so changes
made to it are safe. The demo is rebuilt with `tools/demo/` (see its README).

### Volta's Gardens

`themes/voltas-gardens/` is **Volta's Gardens**, the child theme for
[gardens.voltarae.com](https://gardens.voltarae.com/): native plant talks, walks and garden design in a
stitched flannel look, with six ready page patterns and an **Add the starter pages** button. Every
release builds `voltas-gardens.zip`. See its README for setup.

### How the child theme generator works

**Appearance → Volta's Theme → New child theme** makes a child theme for one site, without
writing any code:

1. You fill in a form: the theme's name, a colour scheme (or your own colours), the header
   layout, the headings font, the site's contact details, and who looks after the site.
2. The generator writes these files from your answers:
   - `style.css`: the theme's name and `Template: voltas-theme`, which is what makes it a child
     of Volta's Theme;
   - `theme.json`: your six colours;
   - `functions.php`: your contact details, header layout and support contact, as starting
     values for the theme's filters;
   - `screenshot.png`: a picture of your colours for the Themes screen;
   - `README.md`, and with a GitHub repository, a release workflow so it updates like the parent.
3. **Create on this site** writes the folder into `wp-content/themes/` so you can activate it
   at once. **Download as zip** gives you the same files to keep in a private repository or
   upload to another site.

Nothing is copied from the parent: the child only holds what's different, so it keeps working
through every update of Volta's Theme. Everything it sets is only a starting value; the site
owner can still change it in the Set up, Branding and Customize screens.

A child theme is usually three files:

| File | Purpose |
|---|---|
| `theme.json` | The six palette colours. Keep the slugs, change the colours. |
| `style.css` | Header (`Template: voltas-theme`) and site CSS; override `--v-*` tokens here. |
| `functions.php` | Contact details, layout defaults, feature switches (filters below). |

### Palette slugs

`primary` (brand, dark) · `secondary` (brand, mid) · `accent` (dark, behind light text) ·
`surface` (light sections) · `base` (background) · `contrast` (text).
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
| `volta_features` | `topbar`, `footer-contact`, `builder-cleanup`, `patterns`, `child-generator`, `client-guide`, `branding`, `setup-wizard`, `dividers`, `calling-card` on/off |
| `volta_branding_defaults` | Log-in page, Dashboard tidy-up, admin footer text, support contact (editable under Branding) |
| `volta_color_schemes` | Add or change the ready-made colour schemes in the setup |
| `volta_starter_pages` | The pages the setup offers to make, and the patterns each is built from |
| `volta_business_defaults` | Default phone, email, address, footer heading, copyright line… (editable in the Customizer) |
| `volta_layout_defaults` | `header_layout` (`centered`/`inline`), `sticky_header`, `show_credit` |
| `volta_credit` | Footer credit HTML ("Website by Volta Rae"); return `''` to remove it |
| `volta_breadcrumbs` | Breadcrumb HTML from the SEO plugin |
| `volta_help_sections` | Add notes to Dashboard → Editing your site |
| `volta_builder_shortcode_prefixes` | Old page builder shortcodes hidden by `builder-cleanup` |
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
`is-style-notch` (Group), `is-style-section-plain|light|dark|brand` (Group; light and dark on
Columns too), `.v-card`, `.v-quote`, `.v-price`, `.v-stat-number`, `.v-center` (text that stays centred in every WordPress version),
`.v-team` (team photo grid).

Section shapes are classes too: `v-div-top-<shape>` and `v-div-bottom-<shape>` (`wave`,
`layers`, `curve`, `arch`, `slant`, `triangle`, `zigzag`), `v-div-c-top-<colour>` and
`v-div-c-bottom-<colour>` for the neighbouring section's colour, `v-div-sm`, `v-div-lg` and
`v-div-flip`. The shapes are drawn by `tools/make-dividers.py`; run it after changing one.

Colours chosen in the setup are saved in the `volta_palette` option and laid over
`theme.json` (parent, then child) with the `wp_theme_json_data_theme` filter; colours set in
the Site Editor still win.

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

## Development

- `python3 tools/make-pot.py` refreshes `languages/voltas-theme.pot` after changing text.
- `python3 tools/make-dividers.py` rebuilds `assets/css/dividers.css` after changing a shape.
- The **Checks** workflow runs on every push: PHP syntax on 7.4 and 8.3, JavaScript and JSON
  syntax, WordPress Coding Standards' security, escaping and translation checks
  (`phpcs.xml.dist`), and that the generated translation and shapes files are up to date.
- What changed in each version: [CHANGELOG.md](CHANGELOG.md).
- Editor scripts have no build step (plain `wp.*` globals) in `assets/js/editor/blocks.js`.
  Block metadata is in `blocks/`. Front-end scripts load only on pages that use them.

## Requirements

WordPress 6.6+, PHP 7.4+, direct file access (the usual case; hosts that ask for FTP details
can't do one-click updates). UpdraftPlus is optional but recommended.
