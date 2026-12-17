# Changelog

## Unreleased

- **Volta's Gardens**, a new child theme in `themes/voltas-gardens/` for gardens.voltarae.com:
  stitched flannel look, six page patterns, a starter-pages button, a Kit email sign-up and basic
  search-engine settings.
- **Buttons no longer vanish on hover.** The text-link hover colour was also landing on buttons,
  turning their text the same colour as their hover background. Text links only now.
- **Buttons on coloured bands** (a Group set to the primary, accent or text colour, as well as the
  Dark and Brand section styles) turn light, and go white on hover and focus, so they never melt
  into the band. Outline buttons fill in on hover and focus.
- **Links on coloured bands** take the band's light text colour and thicken their underline on
  hover, instead of staying the primary colour (unreadable on dark backgrounds).
- **Escape closes a dropdown menu** opened by hover or focus (WCAG 1.4.13).
- The setup's colour check also tests buttons on dark sections (primary on surface).

- **Calling Card**, an optional add-on: a contact card page (yoursite.com/card/ by default) with
  tap to call and email, Add to Contacts, a QR code and Share. Off until you tick “Show my Calling
  Card” in Customize → Calling Card. The number and email are fetched after the page loads, only
  from the site's own pages, 30 times an hour per network. Child themes can drop it with the
  `calling-card` feature switch. Its two files are under the GNU AGPL v3 or later.
- **Calling Card: a picture in the QR code.** Customize → Calling Card → Picture in the QR code: none,
  a lightning bolt or an emoji, set in a white square in the middle. The code switches to its highest error
  correction then, so it still scans. Same script as github.com/voltarae/calling-card.

## 2.4.0 — 2026-12-07

Polish, and a demo.

- **Demo site** on GitHub Pages: https://voltarae.github.io/volta-theme/ (Starla's Snack Shack).
- **Starla's Snack Shack** is the new example child theme (was the plain teal starter): Starla
  and her snacks in pixel art, Bebas Neue headings, square 8-bit buttons.
- **Lightbox** rebuilt: buttons named from the picture's Media Library title ("Enlarge: Cosmo
  Cookie"), never the alt text; a counter and title, loading and "couldn't load" states,
  Home/End keys, swipe, the next pictures fetched ahead, drawings (SVG) shown large.
- **Section panel** on Group and Cover: content width, space above and below, height, shadow,
  with the shaped edges inside it.
- **Site style** in the Customizer: site width, content width, boxed layout, button shape and
  case. Button shape is also in the setup.
- **A fresh look for the setup, Branding and New child theme screens**: the site's own colours,
  step list, colour schemes as little page previews, larger touch targets.
- Shorter colour names everywhere (Primary, Secondary, Accent, Surface, Background, Text).
- Full-width sections keep their text off the screen edges on phones; headings follow a
  section's text colour.
- Volta's contact address is info@voltarae.com.

## 2.3.0 — 2026-12-07

A finished product: set up in minutes, branded throughout.

- **Setup wizard** (Appearance → Volta's Theme → Set up): site name, tagline and time zone; logo,
  colour scheme and header; contact details; starter pages, menus and front page; WordPress's
  own defaults (readable addresses, samples to the Trash, comments off, search engines); branding.
  A Dashboard notice points new sites to it.
- **Six colour schemes**, all checked for WCAG AA contrast, or your own colours with a warning
  when a pair is hard to read. Saved colours lay over theme.json without editing a file.
- **Branding** tab: the site's logo and colours on the log-in page, WordPress menu hidden from
  the admin bar, WordPress news off the Dashboard, custom Dashboard footer text, a "Help with
  your site" box, and an editable copyright line (`volta_branding_defaults` filter).
- **Section shapes**: wave, layered waves, curve, arch, slant, arrow and zigzag dividers on the
  top or bottom of Group and Cover blocks, in palette colours, three heights, mirrored.
- **Page templates**: *Full width, with title* and *Blank canvas*; all full-width templates work
  on posts, and run top-level sections with a background edge to edge.
- **Starter child theme** (`voltas-theme-child.zip`) with a deep teal scheme.
- **Hero with a wave** pattern.
- Child theme generator: colour schemes, and a support contact written into the new theme.
- Checks workflow: WordPress Coding Standards security, escaping and translation checks.

## 2.2.0 — 2026-12-05

Design tools, accessible-first.

- Slider block (WAI-ARIA carousel pattern; autoplay off by default, pause button, reduced motion).
- Accessible lightbox for Image and Gallery blocks, using the native dialog.
- Responsive panel on layout blocks: hide per screen size, stack columns on tablets, reverse when stacked.
- Section styles (plain, light, dark, brand colour) and an accessible Details/accordion look.
- Seven new patterns: hero slider, testimonials, stats, pricing, FAQ, gallery, accessibility statement.
- Accessible styling for Gravity Forms, WPForms, Contact Form 7, Fluent Forms, Formidable and Ninja Forms.
- Stronger focus ring, light on dark sections; contact bar is now a labelled landmark.
- Breadcrumbs from Yoast, Rank Math, SEOPress or All in One SEO when the plugin has them on.
- Optional "Website by Volta Rae" footer credit (Customizer switch, `volta_credit` filter).
- Dashboard → Editing your site: a plain-words guide for site editors.
- Translation ready (`.pot` file) with right-to-left fixes; print styles for sliders.
- Page builder clean-up is now generic (`builder-cleanup` feature).
- GitHub Checks workflow on every push.

## 1.0.0 — 2026-11-28

First release, built from the Bear Creek CPA theme.

- Parent theme framework: semantic palette, `--v-*` tokens, template parts, hooks and filters, Customizer panel (contact details, header layout, sticky header, footer map).
- Eight block patterns and four block styles.
- Optional page builder clean-up (hides leftover shortcodes, lists pages to convert).
- Updates from GitHub releases, including private repositories.
- Safe Update: UpdraftPlus backup → health check → install → health check → automatic rollback → backup.
- Update guard must-use plugin with a 15-minute fatal-error watch after any theme update.
- New child theme generator.
