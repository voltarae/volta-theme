# Volta's Gardens

The child theme for [gardens.voltarae.com](https://gardens.voltarae.com/): Volta Rae's native plant
talks, walks and garden design site, in the stitched flannel look. Teal heritage plaid in the header,
a soft yellow gingham behind the home hero, sewn-label buttons and menu, embroidered patches and a
blanket-stitch footer. Baskervville and Mulish load from the theme itself (no outside requests).

1. Install **Volta's Theme** (`voltas-theme.zip`), then this theme (`voltas-gardens.zip`), from the
   [latest release](https://github.com/voltarae/volta-theme/releases/latest). Activate this one.
2. Go to **Appearance → Volta's Gardens** and press **Add the starter pages**. It makes Home, Talks &
   tours, Garden design, Plants & products, About and Book (any that are missing), sets Home as the front
   page, adds the main menu if there isn't one, and fills in the tagline if the site has none.
3. Turn on **Form Keeper** for the booking form on the Book page. Without it, visitors see an email link.
4. For the email sign-up, make an inline form in Kit, copy its address from **Publish → HTML**
   (`https://app.kit.com/forms/…/subscriptions`) and paste it in **Appearance → Customize → Email
   sign-up**. Until then the sign-up box is hidden from visitors.

## What's where

| File | What it's for |
|---|---|
| `style.css` | The stitched look: fabrics, stitches, labels, cards, menu chips, footer |
| `theme.json` | Colours (the six slugs plus the flannel colours) and the two fonts |
| `functions.php` | Contact details, layout, block styles (Sewn label, Stitched card, fabrics, Gold and Quiet buttons) |
| `patterns/` | The six pages and the reusable sections (cards, arcade row, sign-up, host quotes) |
| `inc/pages.php` | The **Add the starter pages** screen |
| `inc/signup.php` | The Kit sign-up box, `[gardens_signup]` |
| `inc/seo.php` | Page descriptions, who Volta is for search engines, no thin archive pages. Steps aside if Yoast, Rank Math or AIOSEO is on |
| `assets/images/` | The scene, patches, arcade game icons and the photo placeholder |

The About page photos and host quotes are placeholders: replace them with real ones.

This theme never updates itself (`Update URI: false`).

## Credits

- Code: GPL-2.0-or-later, like Volta's Theme.
- Fonts: Baskervville and Mulish, SIL Open Font License 1.1 (see `assets/fonts/`).
