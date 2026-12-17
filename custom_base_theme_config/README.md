# Custom Base Theme Config

Provides a centralized configuration UI and dynamic CSS variable generation for
the `custom_base_theme` theme. It lets administrators manage the theme's colors
and typography from the Drupal admin interface without editing theme files.

## Features

- Replaces the standard theme settings form for the `custom_base_theme` theme
  with an extended form that includes:
  - Light/dark theme mode.
  - Per-region color settings (primary, background, text, links, header,
    navigation, cards, footer, etc.).
  - A color palette picker for each configurable color, with an optional custom
    HEX color input.
  - Font family selection.
- Allows defining reusable color palettes per color setting from a dedicated
  configuration form.
- Generates dynamic CSS custom properties and Bootstrap override classes for
  the configured colors and fonts.
- Serves the generated CSS variables from `/assets/css/theme-css-variables.css`.
- Populates color field widgets on paragraph form displays with the configured
  palette colors.
- Injects the primary palette colors into the admin theme form so palette
  swatches reflect the current configuration.

## How it works (high level)

Think of the module like a paint store for the website:

1. **You pick colors in the admin settings.** Drupal saves those choices in
   configuration.
2. **The module turns your choices into CSS.** PHP writes out variables like
   `--color-primary: #123456;` plus helper classes like `.bg-blue`,
   `.btn-blue`, etc.
3. **That CSS is served at one URL:** `/assets/css/theme-css-variables.css`.
   The site loads it like any normal stylesheet.
4. **It is cached for speed.** Drupal remembers the generated CSS so it does not
   rebuild it on every page load, and attaches a tag to it.
5. **When you save new settings, Drupal clears that cache** by invalidating the
   tag, so the next visit generates fresh CSS with your new colors.
6. **The Bootstrap style classes are added to the page** by a hook so existing
   Bootstrap utilities and buttons use your custom colors automatically.

In short: **settings → generated CSS variables and utility classes → cached CSS
URL → auto-refreshed when settings change.**

## Configuration

After enabling the module, configure it from:

- **Appearance > Theme Color Settings**:
  `/admin/appearance/custom_base_theme_config/settings`
- **Configuration > UI > Color Palettes**:
  `/admin/appearance/custom_base_theme_config/color-palette`

Configuration is stored in:

- `custom_base_theme_config.settings` – module settings and color palettes.
- `custom_base_theme.settings` – theme settings managed by the form (theme mode,
  colors, font family).

## Front-end assets

The module's admin styles are written in SCSS. Compile them to CSS before
deploying changes to the admin UI:

```bash
ddev yarn docroot/modules/custom/custom_base_theme_config build:css
```

Compiled files are output to `public/css` and `public/js`.

## MAINTAINERS

Current maintainers for Drupal 11:

Igor Goncalves (igorgoncalves) - https://www.drupal.org/u/igorgoncalves
