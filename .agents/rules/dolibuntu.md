---
trigger: always_on
---

# Dolibuntu Project Rules

These rules apply to the entire Dolibuntu repository and override conflicting instructions from generic Dolibarr skills (`skill-doli-*`). Facts quoted here are detailed, with sources, in `.agents/skills/dolibuntu/references.md`.

## Platform & PHP
- Target **Dolibarr 25 or later** (the descriptor requires 25) and **PHP 8.2+**. Dolibarr 25 is the first version that resolves `theme_vars.inc.php` in a module theme (`dol_getThemeFilePath()`, Dolibarr PR #40130); Dolibarr 24 and older are not supported. Until 25.0.0 is released, `dev/dolibarr/` and the lab follow the `develop` branch (commit in `dev/dolibarr/.sync-meta.json`): code may change under us; when a lab result changes after a new sync, say so.
- PHP 8.x syntax is allowed. Only add `declare(strict_types=1);` on new, self-contained classes where all external inputs/returns are strictly typed (Dolibarr core APIs and DB rows often return strings or `null`).
- Never commit or push unless the user explicitly asks.

## Architecture
- **Decided:** Dolibuntu is a theme distributed as a Dolibarr module, selectable globally or per user like eldy/md. Descriptor `core/modules/modDolibuntu.class.php` with `module_parts['theme'] => 1`, theme files in `theme/dolibuntu/` at the module root (served as `custom/dolibuntu/theme/dolibuntu/`). Dolibarr then loads `theme/dolibuntu/style.css.php` when `MAIN_THEME` (or the user's own theme) is `dolibuntu`.
- **The theme directory name must stay `dolibuntu`, equal to the module directory**: `img_picto()` looks for images in a module theme only under that condition (`theme/dolibuntu/img/`). A missing image is a broken `<img>`, not a fallback to eldy.
- **Dolibarr core is never modified**, nor are files written into `htdocs/theme/` or any other core directory, by the module or by hand. `dev/dolibarr/`, `dev/libadwaita/` and `dev/yaru/` are read-only references.
- The theme provides `theme/dolibuntu/theme_vars.inc.php`: Dolibarr 25 loads it through `dol_getThemeFilePath()` for chart and status colours (`$badgeStatusX`, `$theme_datacolor`…); verified in the lab.
- A few core places still build `/theme/<theme>/...` URLs or paths by hand and never see a module theme (date picker button, loading GIF, attachment delete button, password-forgotten template and logo, `ALLOW_THEME_JS`…). They are listed in `dev/issues-to-do/dolibarr-module-theme-hardcoded-paths.md`, to be reported upstream. Do not work around them without the user's decision; when you find a new one in the lab (`browse.sh` reports the 404), add it to that file.
- **Decided: overlay on eldy.** `theme/dolibuntu/style.css.php` runs Dolibarr's own `theme/eldy/style.css.php` (never a copy of it), then prints Dolibuntu's CSS after it: `:root` variables redefined for light and dark, then libadwaita rules. Do not copy eldy's CSS or PHP into the module; override it. Only exception: `theme/dolibuntu/ckeditor/config.js` and `tinymce/config.js` are unchanged copies of eldy's (the browser loads them by URL from the theme directory; without them the editors lose Dolibarr's toolbars): keep them identical to `dev/dolibarr/htdocs/theme/eldy/*/config.js`.
- Disabling the module (`remove()` with no option) puts `eldy` back as global theme where it was `dolibuntu` and deletes the users' personal `MAIN_THEME=dolibuntu`; a module reload (`newboxdefonly`, `noboxes`) keeps them. eldy keeps loading its own `theme_vars.inc.php` and images, so what eldy prints from PHP variables (e.g. badge colours) is overridden in Dolibuntu's CSS, while `theme/dolibuntu/theme_vars.inc.php` serves the core code that reads it (charts, dashboards).
- After each Dolibarr update, check the overlay in the lab against eldy (`--theme eldy`): a renamed eldy class or variable makes an override silently stop working.

## Design sources (no invented values)
- **Decided: the look follows libadwaita** (the style of GNOME 4x applications, `dev/libadwaita/src/stylesheet/`) **with Ubuntu's orange accent** taken from Yaru (`dev/yaru/`, `$orange: #E95420`), not libadwaita's own orange `#ed5b00`. Every colour, radius, spacing or shadow comes from the libadwaita sources; the accent and its variants come from Yaru; what neither defines comes from eldy/md or the user. Put the source in a comment next to the value (e.g. `/* libadwaita _colors.scss window_bg_color */`, `/* Yaru gtk-4.0/_palette.scss $orange */`). Never pick a "close enough" value by eye.
- libadwaita writes many colours as translucent foregrounds (`RGB(0 0 6 / 80%)`) or relative colours (`oklab(from … )`). When a value must be resolved for Dolibarr (PHP colour variables, eldy's `r,g,b` variables), compute it exactly and note the computation next to it.
- The overlay on eldy goes further than colours (user decision): header bar, sidebar, buttons, entries, boxed lists, tables, tabs and popovers take libadwaita's shapes and sizes, as far as eldy's HTML allows. Dolibarr's HTML is not changed.
- Map design tokens onto the CSS variables and PHP colour variables that eldy already uses (`--colorbackhmenu1`…, `theme_vars.inc.php`) rather than adding a parallel set; most of eldy's colours go through `var(--…)`.
- Light and dark: Dolibarr's dark mode is the global setting `THEME_DARKMODEENABLED` (0 off, 1 follow the browser, 2 always) and eldy re-declares its `:root` variables for dark. Every visual change is done for both, from the light and dark sources, and checked in the lab with and without `browse.sh --dark`.
- Respect the user's Dolibarr theme settings that eldy honours (`THEME_ELDY_*` colours, menu and font settings) unless the user decides otherwise.
- Check each visual change in the lab: screenshot the affected pages (`dev/lab/browse.sh`, read the PNG), compare with the same pages under eldy (`dev/lab/up.sh --theme eldy`), report the JS/HTTP/PHP problems `browse.sh` lists, and check `dev/lab/var/log/php-error.log`.

## Licences & trademark
- The module is GPL-3.0 (`LICENSE`). Do not add any third-party asset (icon, image, font, sound, logo) without checking its licence in its own files and telling the user: libadwaita is LGPL-2.1-or-later (take values from it, do not copy its stylesheet or assets), Yaru icons are CC BY-SA 4.0 (their `COPYING` also says GPL v3), Ubuntu Sans fonts are under the Ubuntu Font Licence 1.0 (shipping them means keeping that licence and its notice next to the files), and the Ubuntu logo and Canonical marks are trademarks: never add them.
- Do not use "Ubuntu" or Canonical marks in user-visible names or texts (module name, descriptions, translations, docs) beyond what the user decides; Canonical's IP rights policy is summarised in `references.md`.

## Security & Dolibarr APIs
- `style.css.php` is a PHP page: keep eldy's handling of its headers, cache and parameters. Any value it outputs into CSS that comes from a setting, a user preference or the URL (colours, fonts, sizes) is validated against a strict format (e.g. hex colour, known keyword, number) before output; never echo it raw.
- Any setup page enforces admin rights (`$user->admin` or the module's rights), `socid === 0`, and CSRF validation (`currentToken()`), and escapes dynamic HTML with `dol_escape_htmltag()`.
- SQL, if any: cast integers with `(int)`, escape strings with `$this->db->escape()`, always use `$this->db->prefix()`.
- Prefer Dolibarr wrappers and helpers: `isModEnabled()`, `getDolGlobalString()`, `getDolGlobalInt()`, `getDolGlobalBool()`, `GETPOST()`, `GETPOSTINT()`, `dolibarr_set_const()`.

## Translations (Overrides Dolibarr Core Transifex Rule)
- Dolibuntu does **not** use Transifex.
- Use PascalCase translation keys in `langs/<locale>/dolibuntu.lang` (loaded as `dolibuntu@dolibuntu`) and keep the four locale files synchronized when adding or updating keys: `en_US`, `fr_FR`, `es_ES`, `de_DE`.

## Documentation
- User and developer documentation lives in `docs/` (English) and `docs/fr/` (French, same file names). When a change affects what users see or do (setting, page, dev tool), update the matching page in both languages in the same change. `README.md` and `LISEZMOI.md`, when they exist, stay short and link to `docs/`.
- `docs/` is excluded from the release zip by `dev/packager.sh`.

## Local References & Packaging
- Consult local references (`dev/dolibarr/`, `dev/libadwaita/`, `dev/yaru/`, `references.md`) per `.agents/skills/dolibuntu/SKILL.md` before searching the web.
- Keep all dev-only tooling inside `.agents/` or `dev/` so `dev/packager.sh` cleanly excludes them from release zips.
- The root `VERSION` file will hold the latest **published** release, read on `main` by installed instances (`url_last_version`). Never raise it along with `$this->version`: only after the release is tagged and published (see `docs/development.md`).
