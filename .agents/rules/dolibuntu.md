---
trigger: always_on
---

# Dolibuntu Project Rules

These rules apply to the entire Dolibuntu repository and override conflicting instructions from generic Dolibarr skills (`skill-doli-*`). Facts quoted here are detailed, with sources, in `.agents/skills/dolibuntu/references.md`.

## Platform & PHP
- Target **Dolibarr 24–25** and **PHP 8.2+**. The local references and the lab use the latest stable Dolibarr (`dev/dolibarr/`); behaviour of other versions is unknown until checked in their sources.
- PHP 8.x syntax is allowed. Only add `declare(strict_types=1);` on new, self-contained classes where all external inputs/returns are strictly typed (Dolibarr core APIs and DB rows often return strings or `null`).
- Never commit or push unless the user explicitly asks.

## Architecture
- Dolibuntu is a Dolibarr module: descriptor `core/modules/modDolibuntu.class.php` with `module_parts['theme'] => 1`, theme files in `theme/dolibuntu/` at the module root (served as `custom/dolibuntu/theme/dolibuntu/`). Dolibarr then loads `theme/dolibuntu/style.css.php` when `MAIN_THEME` (or the user's own theme) is `dolibuntu`.
- **The theme directory name must stay `dolibuntu`, equal to the module directory**: `img_picto()` looks for images in a module theme only under that condition (`theme/dolibuntu/img/`). A missing image is a broken `<img>`, not a fallback to eldy.
- **Dolibarr core is never modified**, nor are files written into `htdocs/theme/` or any other core directory, by the module or by hand. `dev/dolibarr/` and `dev/yaru/` are read-only references.
- Core code that reads theme files only under `DOL_DOCUMENT_ROOT/theme/<theme>/` does not see a module theme (`theme_vars.inc.php` included by about 14 core files, one with `require_once`; some hard-coded images; see `references.md`). Do not work around it without the user's decision; when a change touches what those files read, check the affected pages in the lab and report what happens.
- The choice between a full adapted copy of eldy and a thin `style.css.php` built on eldy's is the user's: see "Implementation options" in `references.md` and ask before starting either. Once chosen, record it here.
- Disabling the module while `MAIN_THEME=dolibuntu` leaves Dolibarr with a missing stylesheet (no core fallback): anything the module does on enable/disable about the theme setting is decided by the user.

## Design sources (no invented values)
- The look follows Ubuntu's GNOME theme, Yaru (`dev/yaru/`). Every colour, radius, spacing or shadow comes from the Yaru sources (or, for what Yaru does not define, from eldy/md or the user): put the source in a comment next to the value (e.g. `/* Yaru gtk-4.0/_palette.scss $orange */`). Never pick a "close enough" value by eye.
- Map Yaru tokens onto the CSS variables and PHP colour variables that eldy already uses (`--colorbackhmenu1`…, `theme_vars.inc.php`) rather than adding a parallel set; most of eldy's colours go through `var(--…)`.
- Light and dark: Dolibarr's dark mode is the global setting `THEME_DARKMODEENABLED` (0 off, 1 follow the browser, 2 always) and eldy re-declares its `:root` variables for dark. Every visual change is done for both, from Yaru's light and dark sources, and checked in the lab with and without `browse.sh --dark`.
- Respect the user's Dolibarr theme settings that eldy honours (`THEME_ELDY_*` colours, menu and font settings) unless the user decides otherwise.
- Check each visual change in the lab: screenshot the affected pages (`dev/lab/browse.sh`, read the PNG), compare with the same pages under eldy (`dev/lab/up.sh --theme eldy`), report the JS/HTTP/PHP problems `browse.sh` lists, and check `dev/lab/var/log/php-error.log`.

## Licences & trademark
- The module is GPL-3.0 (`LICENSE`). Do not add any third-party asset (icon, image, font, sound, logo) without checking its licence in its own files and telling the user: Yaru icons are CC BY-SA 4.0 (their `COPYING` also says GPL v3), Ubuntu Sans fonts are under the Ubuntu Font Licence 1.0 (shipping them means keeping that licence and its notice next to the files), and the Ubuntu logo and Canonical marks are trademarks: never add them.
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
- Consult local references (`dev/dolibarr/`, `dev/yaru/`, `references.md`) per `.agents/skills/dolibuntu/SKILL.md` before searching the web.
- Keep all dev-only tooling inside `.agents/` or `dev/` so `dev/packager.sh` cleanly excludes them from release zips.
- The root `VERSION` file will hold the latest **published** release, read on `main` by installed instances (`url_last_version`). Never raise it along with `$this->version`: only after the release is tagged and published (see `docs/development.md`).
