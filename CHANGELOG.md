# Changelog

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
