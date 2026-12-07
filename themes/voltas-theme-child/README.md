# Starla's Snack Shack

The example child theme for [Volta's Theme](https://github.com/voltarae/volta-theme): a space-age snack
bar run by Starla, the pixel-art star bot from [Starmatic](https://github.com/voltarae/starmatic).
Starla teal, cookie gold and moon cream, Bebas Neue headings, square buttons with a chunky 8-bit shadow,
and the logo on the left. See it running on the [demo site](https://voltarae.github.io/volta-theme/).

1. Install **Volta's Theme** (`voltas-theme.zip`) and this theme (`voltas-theme-child.zip`) from the
   [latest release](https://github.com/voltarae/volta-theme/releases/latest). Activate this one.
2. Go to **Appearance → Volta's Theme → Set up** and follow the steps.

## Make it yours

| File | What it's for |
|---|---|
| `style.css` | The theme's name at the top, then your own CSS (the Starla mark and the 8-bit buttons live here) |
| `theme.json` | The colours (keep the six slugs; change the colours and their names) and the heading font |
| `functions.php` | Starting values for contact details, branding, layout and features |
| `assets/images/` | Starla and the snack menu pictures, drawn as pixel-art SVG |
| `assets/fonts/` | Bebas Neue, loaded from the theme itself (no outside requests) |

Change the `Theme Name` in `style.css`, delete the `.v-brand__title a::before` rule (or pick a logo in the
setup), and swap the colours. Or make a fresh child theme under **Appearance → Volta's Theme → New child theme**.

This theme never updates itself (`Update URI: false`), so your changes are safe. Volta's Theme, the
parent, updates from GitHub.

## Credits

- Code: GPL-2.0-or-later, like Volta's Theme.
- Starla, her name and the snack pictures are Volta Rae's characters from Starmatic. Use them to try the
  theme out; give your own site its own name and pictures.
- Bebas Neue by Dhamraj Kalaivanan: SIL Open Font License 1.1 (`assets/fonts/OFL.txt`).
