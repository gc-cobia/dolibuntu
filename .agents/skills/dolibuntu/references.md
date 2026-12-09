# Dolibuntu – verified references (Dolibarr theme mechanism, Yaru tokens, licences)

Sources: Dolibarr **24.0.4** (`dev/dolibarr/`, `.sync-meta.json` version 24.0.4) and Yaru **27.04.0** (`dev/yaru/`, tag `27.04.0`, commit a4f81cf, 2026-11-23). Yaru has no GitHub Releases, only tags: `X.Y.Z` are upstream releases and `X.Y.Zubuntu` are Debian upload tags. `27.04.0` (Ubuntu 27.04 "tenacious" cycle) differs from `26.10.3` (shipped in Ubuntu 26.10 "stonking") only in `debian/*` and `meson.build` version, so the tokens below are the same for both. Anything not verified is marked **unclear**.

## Dolibarr theme mechanism

### Declaring and registering the theme
| Step | Fact | Source |
|---|---|---|
| Descriptor | `module_parts['theme'] => 1`, documented as "module has its own theme directory (/mymodule/theme)" | `dev/dolibarr/htdocs/core/modules/DolibarrModules.class.php:170` |
| Activation | `insert_module_parts()` writes the const `<const_name>_THEME` (e.g. `MAIN_MODULE_DOLIBUNTU_THEME`) = `1` | `…/DolibarrModules.class.php:2456,2538` |
| Load | Each `MAIN_MODULE_<X>_<PART>` const is parsed. For `theme`, the value becomes `'/'.strtolower(X).'/'`, so `$conf->modules_parts['theme']['dolibuntu'] = '/dolibuntu/'`. The module dir name is therefore the lowercased const name | `dev/dolibarr/htdocs/core/class/conf.class.php:593,614,626` |
| Active theme name | `MAIN_THEME`, default `eldy`. `MAIN_FORCETHEME` overrides it. `$conf->css = "/theme/<theme>/style.css.php"` | `conf.class.php:1055-1062` |
| Overrides | `?theme=` on the URL (`main.inc.php:240-243,1245-1248`). The per-user `MAIN_THEME` applies unless `MAIN_FORCETHEME` is set (`main.inc.php:1232-1235`). Saved with `GETPOST('main_theme','aZ09')` (`dev/dolibarr/htdocs/admin/ihm.php:118`) | |

### Where theme files are read (what the module theme dir `custom/dolibuntu/theme/dolibuntu/` must or may provide)
| Consumer | Lookup | Effect for a module theme | Source |
|---|---|---|---|
| Main stylesheet | Starts with `dol_buildpath($conf->css,1)`. Then, for each module in `modules_parts['theme']`, if `<reldir>/theme/<name>/style.css.php` exists, it uses that one (first match) and sets `$themesubdir=<reldir>`. A module file wins even over a core theme of the same name | **Required** `style.css.php`. If it is missing (or the module is disabled while `MAIN_THEME=dolibuntu`), the `<link>` points to the nonexistent `/theme/dolibuntu/style.css.php` and there is no fallback to eldy. No code resets `MAIN_THEME` when a module is disabled (none found in DolibarrModules.class.php, admin.lib.php or admin/modules.php) | `dev/dolibarr/htdocs/main.inc.php:1940-1956` |
| CSS URL params | `?lang=&theme=&userid=&entity=&<ext>&revision=MAIN_IHM_PARAMS_REV`, plus `dol_hide_*`, `dol_optimize_smallscreen`, `THEME_DARKMODEENABLED`, `THEME_SATURATE_RATIO` when they are on the page URL | The stylesheet must read them itself | `main.inc.php:1841-1867` |
| Default-theme fallback | Only when `$conf->css` is empty | n/a | `main.inc.php:1732-1734` |
| Login page | `login.tpl.php` calls `top_htmlhead()`, so it uses the same CSS resolution. The old theme lookup in `security2.lib.php` is commented out. The login template comes from `modules_parts['tpl']` or `core/tpl/`, not from the theme | Same `style.css.php` (loaded with `NOLOGIN`) | `core/tpl/login.tpl.php:202`, `core/lib/security2.lib.php:166-200` |
| Password-forgotten page | `theme/<name>/tpl/passwordforgotten.tpl.php` and `theme/<name>/img/dolibarr_logo.svg` are looked up under `DOL_DOCUMENT_ROOT` only | Module files are ignored. Falls back to `core/tpl/` and `/theme/dolibarr_logo.svg` | `user/passwordforgotten.php:227-252` |
| `theme/<name>/tpl/` | eldy/md contain only a README ("store custom templates") | Optional | `theme/eldy/tpl/README` |
| Theme selector | `showSkins()` lists the subdirs of `/theme` and of each `<reldir>theme`. It skips names matching `/common|phones/i`, and `_dev`/`_exp` suffixes depending on `MAIN_FEATURES_LEVEL` | Dir name = theme name | `core/lib/usergroups.lib.php:353,361-366,450-456` |
| Thumbnail | `<dir>/<name>/thumb.png` | Optional. If missing, `public/theme/common/nophoto.png` is shown | `usergroups.lib.php:460-464` |
| Theme settings UI | Always shows the `THEME_ELDY_*` pickers, `THEME_DARKMODEENABLED`, `THEME_TOPMENU_DISABLE_IMAGE`, `THEME_MENU_COLORLOGO`, `THEME_ELDY_USEBORDERONTABLE`/`BORDER_RADIUS`, `THEME_SHOW_BORDER_ON_INPUT`, etc., whatever the theme. Defaults come from `DOL_DOCUMENT_ROOT/theme/<name>/theme_vars.inc.php` (guarded by `file_exists`) | The module's `theme_vars.inc.php` is not read, so the pickers show empty defaults | `usergroups.lib.php:491-508,560-1283` |
| Pictos: `img_picto()`/`img_object()` | A picto name without `.`, `/` or `@` (and without `$srconly`) is rendered as a Font Awesome `<span>` and never reads a theme file. For an image file, `$path` defaults to `theme/<theme>`. In order: `MAIN_OVERWRITE_THEME_PATH` → `<PATH>/theme/<theme>`; else `MAIN_OVERWRITE_THEME_RES` → `<RES>/theme/<RES>` (any active theme); else **if the theme name equals a key of `modules_parts['theme']` (module name)** → `<theme>/theme/<theme>`. `xxx@module` → `<module>/img`. Then it checks alt roots (`custom`) with `file_exists` | A missing file gives a broken `<img>` (URL under main root), with no eldy fallback. A theme dir whose name differs from the module name gets the wrong path unless `MAIN_OVERWRITE_THEME_PATH` is set | `core/lib/functions.lib.php:5677-5690,5770-5776,6044-6071` |
| `img_picto_common()` | `theme/common/`. With `MAIN_MODULE_CAN_OVERWRITE_COMMONICONS`, it checks `DOL_DOCUMENT_ROOT/theme/<theme>/img/` (core path only) | Module files are ignored | `functions.lib.php:6363-6384` |
| Hard-coded `DOL_URL_ROOT/theme/<theme>/img/…` | `working.gif` (`main.inc.php:2060`, `core/js/lib_head.js.php:155`, `public/payment/newpayment.php:2720`), `next.png` (`core/get_menudiv.php:163`), `object_calendarday.png` (`core/class/html.form.class.php:8506`), `delete.png` (`html.formmail.class.php:989`, `html.formticket.class.php:625,1868`), `grip.png` (`core/tpl/ajaxrow.tpl.php:75`, `variants/list.php:889`, `core/tpl/subtotal_ajaxrow.tpl.php:95`), `search*.png` (`adherents/type.php:976-978`), `img/weather/*` (`functions.lib.php:6347`) | Always under the core `/theme/<name>/`, so 404 for a module-only theme | as listed |
| `theme_vars.inc.php` (badge/status/graph colours) | `include DOL_DOCUMENT_ROOT.'/theme/'.$conf->theme.'/theme_vars.inc.php'` **without a guard** in `adherents/index.php:140`, `contrat/index.php:185`, `core/lib/{invoice:429,order:291,propal:269}.lib.php`, `don/index.php:135`, `fichinter/index.php:127`, `fourn/commande/index.php:119`, `mrp/index.php:107`, `projet/index.php:151`, `recruitment/index.php:110`, `supplier_proposal/index.php:128`, `takepos/css/pos.css.php:66`, `ticket/index.php:234`. **`require_once`** in `core/boxes/box_graph_nb_tickets_type.php:70`. Guarded (`file_exists`/`is_readable`) in `usergroups.lib.php:506`, `core/class/dolgraph.class.php:226`, `comm/action/{index:1644,peruser:1565,pertype:798}.php`, `adherents/stats/geo.php:255`, three other boxes | Core path only. For a theme that exists only in `custom/`, the unguarded `include` warns and leaves the variables undefined. The `require_once` is a fatal error per PHP semantics (not tested here) | as listed |
| CKEditor config | `dol_buildpath($themesubdir.'/theme/<theme>/ckeditor/config.js',1)` → `customConfig`. Defines `config.toolbar_Full`, `toolbar_dolibarr_{mailings,notes,details,readonly}` | **Should provide** it (`$themesubdir` points to the module). What CKEditor does with a 404 config is **unclear** | `main.inc.php:2089`, `core/class/doleditor.class.php:297`, `theme/eldy/ckeditor/config.js:37-100` |
| TinyMCE config | `dol_buildpath($themesubdir.'/theme/<theme>/tinymce/config.js',1)` defines `window.dolTinymceToolbars`. DolEditor falls back to a built-in toolbar if it is absent | Optional (degrades) | `main.inc.php:2118`, `doleditor.class.php:369-371` |
| CKEditor skin list | `show_skin()` also lists `<reldir>theme/*` subdirs as CKEditor skins. DolEditor passes the bare name (`skin: '<name>'`) to CKEditor | Side effect: "dolibuntu" shows up as a skin choice. A module skin path is not passed (**unclear** if it would load) | `core/lib/doleditor.lib.php:43-48,91`, `doleditor.class.php:259,310` |
| Theme JS | With `ALLOW_THEME_JS`: `dol_buildpath('/theme/<t>/<t>.js',0)`, printed as `DOL_URL_ROOT.'/theme/<t>/<t>.js'` | No module prefix, so not reachable from a module dir | `main.inc.php:2180-2184` |
| Manifest | `/theme/manifest.json.php` (core). `theme_color` = `MAIN_MANIFEST_APPLI_THEME_COLOR`, falling back to `THEME_ELDY_TOPMENU_BACK1` or `#F05F40`. Hook `hookSetManifest` | Not theme-dir based | `main.inc.php:1781-1790`, `theme/manifest.json.php:82-90` |
| Custom CSS | `/theme/custom.css.php` (prints `MAIN_IHM_CUSTOM_CSS`) is loaded after the theme and module CSS. eldy also prints `THEME_CUSTOM_CSS` at the end of `global.inc.php:9714` | n/a | `main.inc.php:2012-2016`, `theme/custom.css.php:41,51` |
| Module CSS | `module_parts['css']` files are linked **after** the theme CSS. A non-`.css` file gets `$themeparam` | n/a | `main.inc.php:1954,1971-1990` |
| Favicon | `/theme/dolibarr_256x256_color.png`, company logo, or `MAIN_FAVICON_URL` | Not theme-dir based | `main.inc.php:1766-1776` |
| Name checks | `main.inc.php:1511` opens the menu by default only when the theme is `md`. `main.inc.php:1306-1309` swaps some old themes to eldy under jmobile. The "eldy" **menu handler** (`core/menus/standard/eldy*.php`) is unrelated to the eldy theme | | |

## Anatomy of eldy/md

`theme/eldy/`: `style.css.php` (425 lines, entry point), `theme_vars.inc.php` (128, PHP colour defaults + badge/status/graph colours), `global.inc.php` (9745, the actual stylesheet), includes `badges.inc.php`, `btn.inc.php`, `dropdown.inc.php`, `emaillayout.inc.php` (CSS for the email-template picker), `flags-sprite.inc.php`, `info-box.inc.php`, `main_menu_fa_icons.inc.php`, `progress.inc.php`, `timeline.inc.php`, `search-input.inc.css`, `tooltips.inc.css`, `input-feedback.css`, plus `img/` (212 files), `ckeditor/config.js`, `tinymce/config.js`, `tpl/README`, `thumb.png`, `AUTHOR`.
`theme/md/`: same set except that `global.inc.php` is inlined in `style.css.php` (9395 lines). md has no `emaillayout`, `timeline` or `input-feedback` files of its own: it includes eldy's via `dol_buildpath($path.'/theme/eldy/…')` (`md/style.css.php:9339-9346`, `md/progress.inc.php:15`). `img/` has 216 files.

`eldy/style.css.php` flow (md is the same at shifted lines):
1. It defines `NOREQUIRESOC`, `NOCSRFCHECK`, `NOTOKENRENEWAL`, `NOLOGIN`, `NOREQUIREHTML`, `NOREQUIREAJAX` if they are not defined yet, plus `ISLOADEDBYSTEELSHEET` (`:33-55`).
2. `require __DIR__.'/theme_vars.inc.php'`. If `THEME_ONLY_CONSTANT` is defined, it returns here (`:58-61`).
3. `require_once __DIR__.'/../../main.inc.php'`, with the comment "`__DIR__` allow this script to be included in custom themes" (`:101`). It loads the session user and menu (`:150-159`).
4. Headers: `top_httphead('text/css')`, `Cache-Control: max-age=10800, public, must-revalidate` (`:163-165`). URL `theme`, `lang` and `THEME_DARKMODEENABLED` override conf (`:167-175`).
5. `$path=''; $theme='eldy'`. If `MAIN_OVERWRITE_THEME_RES` is set, `$path='/'.RES` and `$theme=RES` (`:181-186`). `$fontlist='arial,tahoma,verdana,helvetica'`, prefixed by hidden const `THEME_FONT_FAMILY` (`:193-196`, no admin UI found). md uses `roboto,arial,…` (`md/style.css.php:192`).
6. Colours: `theme_vars` values (`'r,g,b'` strings, e.g. `$colorbackhmenu1='38,60,92'`, `$colorbackbody='255,255,255'`, `$colortextlink='10, 20, 100'`, `$butactionbg='116, 96, 170'`, `$fontsize='0.94em'`; `eldy/theme_vars.inc.php:52-79`). Global `THEME_ELDY_*` override them (`TOPMENU_BACK1`, `VERMENU_BACK1`, `BACKBODY`, `BACKTITLE1`, `TOPBORDER_TITLE1`, `BACKTABCARD1`, `BACKTABACTIVE`, `LINEIMPAIR1/2`, `LINEPAIR1/2`, `LINEBREAK`, `TEXTTITLENOTAB`, `TEXTTITLE`, `TEXTTITLELINK`, `TEXT`, `TEXTLINK`, `BTNACTION`, `TEXTBTNACTION`, `FONT_SIZE1/2`, `USECOMOACTROW`, `USE_HOVER`, `USE_CHECKED`). With `THEME_ELDY_ENABLE_PERSONALIZED`, the `$user->conf` values are used instead (`:214-287`). Text colour on menus and titles is black or white depending on whether r+g+b ≤ 460 (`:291-333`). Values are normalised to `r,g,b` (`:337-356`). Debug values are printed in a CSS comment (`:387-417`).
7. `require __DIR__.'/global.inc.php'`, then `$db->close()` (`:421-425`).

`global.inc.php`:
- It dies unless `ISLOADEDBYSTEELSHEET` is defined (`:24-26`).
- `$borderradius` = `THEME_ELDY_BORDER_RADIUS` (default 6) when `THEME_ELDY_USEBORDERONTABLE` is on, else 0 (`:159`).
- `:root{}` declares about 50 CSS custom properties (`--colorbackhmenu1`, `--colorbackvmenu1`, `--colorbacktitle1`, `--colorbackbody`, `--colortext`, `--colortextlink(-h/-s/-l/-a)`, `--colortextbackhmenu`, `--inputbackgroundcolor`, `--inputbordercolor`, `--tooltipbgcolor`, `--heightrow`, …; `:168-224`). The rest of the file uses `var(--…)` 259 times. Raw PHP colour prints after `:root` are few (`$textSuccess`, `$textWarning`, `$textDanger`, `$badgeWarning`, `$badgeStatus4`, `$colorshadowtitle`). Most PHP prints are `$left`/`$right` (RTL), `$borderradius` and `$fontlist`.
- Includes run through `dol_buildpath($path.'/theme/'.$theme.'/<file>', 0)` for badges and flags (`:1529-1530`), menu icons (`:3509`), btn (`:4441`), and dropdown, emaillayout, info-box, progress, timeline, search-input, tooltips and input-feedback (`:9703-9710`).
- Images go through `dol_buildpath($path.'/theme/'.$theme.'/img/…',1)` (e.g. `:3949,3953,4407,5955,5961,6742,6777,6784`). Some ignore `$path`: `'/theme/'.$theme.'/img/working.gif'` (`:7468`) and `sort_*.png` (`:7571-7574`). `$path.'/theme/common/…'` and `$path.'/paypal|paybox|stripe/img/…'` (`:623-645`) are prefixed by `$path` too.

Other settings read by `global.inc.php`: `THEME_SHOW_BORDER_ON_INPUT`, `THEME_TOPMENU_DISABLE_IMAGE`, `THEME_ELDY_WITDHOFFSET_FOR_REDUC`, `THEME_STICKY_TOPMENU`, `THEME_ADD_BACKGROUND_ON_INPUT`, `THEME_ELDY_TOTAL_BACKGROUND_LIKE_HEAD`, `THEME_ELDY_SHADOW_ON_SMALL_BOXES`, `MAIN_FONTAWESOME_FAMILY`, `MAIN_OPTIMIZEFORTEXTBROWSER`, `MAIN_CSS_USE_SHADOWS`, `MAIN_LOGIN_BACKGROUND`, `MAIN_MENU_INVERT`, `MAIN_MODULE_<X>_ICON` (from a grep of `eldy/global.inc.php`).

**Dark mode (24.0.4)** has one global setting, `THEME_DARKMODEENABLED`: 0 = disabled, 1 = "according to browser", 2 = "always". It is saved in `admin/ihm.php:125-131` and shown only in the global setup, not per user (`usergroups.lib.php:513-529`, which adds the tooltip "DoesNotWorkWithAllThemes"). It can be forced with `?THEME_DARKMODEENABLED=` (`eldy/style.css.php:173-175`, `main.inc.php:1863-1865`). eldy implements it by re-declaring the `:root` variables inside `@media (prefers-color-scheme: dark)` (value 1) or `@media not print` (value 2), e.g. `--colorbackbody:#1d1e20`, `--colorbackhmenu1:#3d3e40`, `--colorbackvmenu1:#2b2c2e`, `--colortext:rgb(220,220,220)`, `--colortextlink:#4390dc`, `--inputbackgroundcolor:rgb(70,70,70)`, plus `body,button{color:#bbb}` (`eldy/global.inc.php:226-279`). There are extra dark blocks at `:2681-2692` and `:6285-6297`, and in `btn.inc.php:63-65` and `info-box.inc.php:48`. md does the same at `md/style.css.php:469+`. There is no dark class on `<body>` and no per-user setting.

## Implementation options (facts)

**Path facts that hold for every option.** `dol_buildpath($p,0)` returns the first alt root (`custom`) where `$p` exists, else `DOL_DOCUMENT_ROOT/$p` without testing it. Type 1 returns the matching URL (`functions.lib.php:1676-1755`). `DOL_DOCUMENT_ROOT` only exists after `main.inc.php` is loaded. The location of the custom dir is configurable (`$dolibarr_main_document_root_alt`), so a relative path from `custom/dolibuntu/theme/dolibuntu/` to `htdocs/` is not fixed. The ModuleBuilder CSS template finds `main.inc.php` through `CONTEXT_DOCUMENT_ROOT`, a `SCRIPT_FILENAME` vs `__FILE__` diff, then `../../` and `../../../` (`modulebuilder/template/css/mymodule.css.php:51-80`). PHP `require_once`/`include_once` skip a file that has already been included (https://www.php.net/manual/en/function.include-once.php); whether this holds across symlinked paths is **unclear**.

**(a) Full copy of eldy (adapted).**
- These lines break as-is in the module dir:
  - `require_once __DIR__.'/../../main.inc.php'` (`eldy/style.css.php:101`): from the module theme dir, `../../` is `custom/dolibuntu/`.
  - `$theme='eldy'` / `$path=''` (`:181-182`): includes and images resolve to core eldy unless changed. Using `$path='/dolibuntu'` and `$theme='dolibuntu'` makes `dol_buildpath` find them in `custom/`.
  - The `$path`-less image URLs (`global.inc.php:7468,7571-7574`).
  - The `$path.'/theme/common/…'` and `$path.'/paypal|…'` URLs (`:623-645`).
- About 12k lines of PHP/CSS to maintain. Upstream changes to eldy (new classes, variables, settings) are not inherited.
- The core-only lookups (theme_vars, hard-coded `img/`, passwordforgotten, theme JS) do not see the copy whatever its content.

**(b) Thin `style.css.php` that runs eldy's and adds overrides.**
- eldy's `style.css.php` explicitly supports being included from a custom theme (`__DIR__` comments at `:101` and `theme/custom.css.php:41`). Once included, it uses its own dir for `theme_vars.inc.php` and `global.inc.php` (`__DIR__`), plus `$theme='eldy'`. Includes and images therefore come from core eldy, unless `MAIN_OVERWRITE_THEME_RES` is set, which is a global const that also affects eldy/md and `img_picto` for every theme.
- The wrapper must define the `NO*` constants and locate eldy before `DOL_DOCUMENT_ROOT` exists, or load `main.inc.php` first (eldy's `require_once` then skips it).
- eldy reads the PHP colours from `theme_vars` and then from `$conf->global->THEME_ELDY_*` / `$user->conf`. Changing them before the include is only possible through those conf values (in memory after `main.inc.php`). `$path`/`$theme` are reassigned inside eldy.
- eldy prints headers and the full CSS, then closes `$db` (`:423-425`). Code after the include can still print CSS (CSS appended after eldy wins at equal specificity) but cannot query the DB.
- Because eldy's colours are mostly `var(--…)`, re-declaring `:root` variables (and the dark `@media` blocks) changes most colours.
- On upgrade, eldy changes are inherited automatically, but selectors and variable names may change between versions (no API contract found).

**(c) Other mechanisms found in the code.**
- (c1) Keep `MAIN_THEME=eldy` and ship CSS through `module_parts['css']`, which is linked after the theme CSS and receives `$themeparam` (`main.inc.php:1971-1990`). All core-path lookups keep working, but no separate entry appears in the theme selector.
- (c2) `MAIN_OVERWRITE_THEME_RES=<module>` redirects eldy/md includes and `img_picto` to `<module>/theme/<module>/` (`eldy/style.css.php:183-186`, `functions.lib.php:6046-6047`).
- (c3) A module that ships `theme/eldy/style.css.php` overrides core eldy's stylesheet, because the module path wins (`main.inc.php:1943-1950`).
- (c4) `MAIN_IHM_CUSTOM_CSS` / `THEME_CUSTOM_CSS` hold free CSS stored in conf.

**Version applicability (from `dev/dolibarr/ChangeLog`, line → section):**

| Change | ChangeLog line | Version |
|---|---|---|
| "An external module can force its theme" | `:12777` | 3.4 |
| "New: Enhance skin engine" and "rename the style sheet into style.css.php" | `:13425,13477` | 2.9 |
| `theme_vars.inc.php` naming | `:8236` | 10.0.0 |
| `showSkins()` rename | `:7528` | 11.0.0 |
| Dark theme started in eldy | `:6834` | 12.0.0 |
| `?THEME_DARKMODEENABLED=2` | `:6445` | 13.0.0 |
| `THEME_ELDY_USEBORDERONTABLE` | `:5454` | 15.0.0 |
| Dark mode option in Display | `:4507` | 17.0.0 |
| `THEME_FONT_FAMILY` | `:2477` | 20.0.0 |

TinyMCE `config.js` is not mentioned in the ChangeLog; its header says © 2026. Whether the 24.0.4 code paths above are unchanged in other versions is **unknown**.

## Yaru design tokens

Where they live:
- Palette: `dev/yaru/gtk/src/default/gtk-4.0/_palette.scss:1-41` (same names in `gtk-3.0/_palette.scss` and `gnome-shell/src/gnome-shell-sass/_yaru-palette.scss:1-36`).
- Semantic colours: `gtk-4.0/_colors.scss:6-91`.
- Accents: `dev/yaru/common/accent-colors.scss.in:3-70`.
- Asset colours: `common/yaru-colors-defs.scss:9-29`.
- Radii and widgets: `gtk-4.0/_common.scss`, `_drawing.scss`, `_tweaks.scss`.
- Shell: `gnome-shell/src/gnome-shell-sass/_color-overrides.scss`, `_yaru-default-colors.scss:9-10`.
- The build uses `sassc` (`meson.build:12`).

The "computed" columns below come from compiling these sources with libsass 3.6.6 (the engine sassc wraps), using the default orange GTK4 theme. They are not literal strings from the repo.

Palette (literal, `_palette.scss`): jet `#181818`, inkstone `#3D3D3D`, slate `#5D5D5D`, graphite `#666666`, white `#FFFFFF`, porcelain `#F7F7F7`, silk `#CCC`, warm_gray `#AEA79F`, ash `#878787`, aubergine `#924D8B`, purple `#762572`, light_aubergine `#77216F`, mid_aubergine `#5E2750`, dark_aubergine `#2C001E`, red `#c7162b`, orange `#E95420`, yellow `#f99b11`, green `#0e8420`, blue `#19B6EE`, linkblue `#007aa6`, darkblue `#335280`. Defaults: `$accent_bg_color: $orange`, `$accent_fg_color: $white` (`:40-41`).

| Token (source) | SCSS expression | Light | Dark |
|---|---|---|---|
| window bg `$bg_color` (`_colors.scss:6-7,11`) | `#FAFAFA` / `lighten($jet,8%)` | `#FAFAFA` | `#2c2c2c` |
| view/entry bg `$base_color` (`:9`) | `#ffffff` / `lighten($jet,6%)` | `#ffffff` | `#272727` |
| view text `$text_color` (`:10`) | black / white | `black` | `white` |
| window fg `$fg_color` (`:12`) | inkstone / porcelain | `#3D3D3D` | `#F7F7F7` |
| headerbar as drawn (`_common.scss:1537`, `_drawing.scss:365-377`) | `darken($bg,6%)` / `darken($bg,10%)` + `lighten(…,6%)` gradient in dark | `#ebebeb` | `#222222` (computed) |
| headerbar bottom border `$alt_borders_color` (`:19`) | `darken($bg,24%)` / `darken($bg,18%)` | `#bdbdbd` | `black` |
| `.sidebar` (`_tweaks.scss:2-4`) | `$bg_color` (overrides `$sidebar_bg_color` from `:46`) | `#FAFAFA` | `#2c2c2c` |
| sidebar selected row (`.navigation-sidebar > row:selected`) | `$menu_selected_color` (`:27`) | `#ebebeb` | `#3c3c3c` |
| borders `$borders_color` (`:18`) | `darken($bg,18%)` / `darken($bg,10%)` | `#cccccc` | `#131313` |
| selection / accent bg (`:14-15`) | `$accent_bg_color` | `#E95420` | `#E95420` |
| selected text bg (`:17`) | accent α 0.3 / 0.8 | `rgba(233,84,32,.3)` | `rgba(233,84,32,.8)` |
| link `$link_color` (`:85-86`) | `optimize-contrast($bg,$accent,6 / 5.5)` | `#ba2501` | `#ff7e43` |
| visited link (`:87-88`) | | `#871b01` | `#f96228` |
| focus ring `$focus_border_color` (`:79`) | `transparentize(lighten($accent,14%),0.3)`, 2px outline, offset −2px (`_drawing.scss:12-25`) | `rgba(239,134,97,.7)` | same |
| focus on coloured buttons `$alt_focus_border_color` (`:80`) | | `rgba(255,255,255,.8)` | `rgba(255,255,255,.3)` |
| button bg (`_drawing.scss:114,138,157`) | `lighten(lighten($bg,2%), 2% / 4%)`, no gradient, no shadow | `white` | `#3c3c3c` |
| button hover (compiled) | | `#fafafa` | `#414141` |
| suggested-action (`:70`) | `lighten/darken($green,5%)` when accent is orange | `#11a428` (border `#073f0f`) | `#0e7f1f` |
| destructive-action | `$red` / `darken($red,10%)` (`:37`) | `#d0172d` | `#ab1325` |
| warning / error / success (`:34-36`) | yellow / red / `lighten($green,5%)` | `#f99b11` / `#c7162b` / `#109b26` | same |
| checked check/radio `$checkradio_bg_color` (`:74`) | `lighten($accent,5%)` / accent | `#eb6637` | `#E95420` |
| insensitive fg (`:54`) | `mix($fg,$bg,50%)` | `#9c9c9c` | `#929292` |
| tooltip (compiled) | `rgba(0,0,0,.8)`, border `rgba(255,255,255,.1)`, white text | same | same |
| scrollbar slider (`:30`) | `mix($fg,$bg,60%)` | `#898989` | `#a6a6a6` |

Sizes:
- Radii: `$button_radius: 6px`, `$menu_radius: 8px`, `$window_radius: 15px`, `$popover_radius: $window_radius` (`gtk-4.0/_common.scss:12-15`; same in `gtk-3.0/_common.scss:9-12`). Selected view items use 3px (`:65`). Scrollbar sliders use 10px.
- Entry: `min-height:32px; padding:0 8px; border:1px solid $borders_color; border-radius:$button_radius; bg $base_color; color $text_color` (`_common.scss:319-331`, `_drawing.scss:43-60`).
- Button: `min-height:24px; padding:4px 9px; border:1px solid; border-radius:6px; transition: all 200ms cubic-bezier(0.25,0.46,0.45,0.94)` (`_common.scss:535-544,5-10`).
- Headerbar: `min-height:46px; padding:0 6px; border-bottom:1px` (`:1528-1537`).

Accent variants (`accent-colors.scss.in:3-33`). An accent build optimises the base colour for contrast against white text (bg) and against `$bg_color` (text). Targets are 4.51 (light) and 4.8 (dark) (`:47-60`). The default orange GTK theme is **not** built through this file (`gtk/src/meson.build:165-167`), so it keeps `#E95420`.

| accent | base | bg light | text light | bg dark | text dark |
|---|---|---|---|---|---|
| default (orange) | `#E95420` | `#d6421d`* | `#d33e05`* | `#d13c1c`* | `#ff6825`* |
| bark | `#787859` | `#787859` | `#767559` | `#747455` | `#9a9a77` |
| sage | `#657B69` | `#657b69` | `#657869` | `#637769` | `#869e88` |
| olive | `#4B8501` | `#4b8501` | `#4b8101` | `#498001` | `#6aa831` |
| viridian | `#03875B` | `#03875b` | `#03845b` | `#03825b` | `#39ab76` |
| prussiangreen | `#308280` | `#308280` | `#2f7f7e` | `#307d80` | `#53a5a1` |
| blue | `#0073E5` | `#0073e5` | `#0071e2` | `#006fe2` | `#3c9aff` |
| purple | `#7764D8` | `#7764d8` | `#7661d6` | `#7460d4` | `#9788fe` |
| magenta | `#B34CB3` | `#b34cb3` | `#b04ab1` | `#af48af` | `#d970d8` |
| red | `#DA3450` | `#da3450` | `#d7324f` | `#d62f4d` | `#ff6276` |
| yellow | `#C88800` | `#a86800` | `#a36600` | `#a26400` | `#cc8b00` |
| wartybrown | `#B39169` | `#927050` | `#8f6d4c` | `#8d6c49` | `#b4926a` |

`mate` = `#87a556` is a separate flavour. *The default row is what `yaru-colors-defs` (asset recolouring) computes, not the orange GTK CSS.

GNOME Shell: panel bg `darken($jet,2%)` = `#131313`, panel fg `darken($porcelain,2%)` = `#f2f2f2` (`_color-overrides.scss:38-39`). Dark base `lighten($jet,4%)` = `#222222` (`_yaru-default-colors.scss:9`). Hover is `transparentize($fg_color,0.9)` (`_color-overrides.scss:9`). Ubuntu's default `accent-color = 'orange'` (ubuntu-settings, see Fonts).

## Fonts

- Yaru does not set a UI font. Its only `font-family` is `.monospace { font-family: monospace; }` (`gtk/src/default/gtk-4.0/_common.scss:4314`). The Shell sass only sets weights and sizes (`gnome-shell/src/gnome-shell-sass/_tweaks.scss:9-33`).
- The fonts are set by the `ubuntu-settings` package (version 26.10.1, `debian/ubuntu-settings.gsettings-override` at https://git.launchpad.net/ubuntu/+source/ubuntu-settings/plain/debian/ubuntu-settings.gsettings-override):
  - `font-name = "Ubuntu Sans 11"`, `monospace-font-name = "Ubuntu Sans Mono 11"` (lines 63-64, 102-103, and 10 global)
  - `titlebar-font = 'Ubuntu Sans Bold 11'` (137), `document-font-name = "Sans 11"` (104)
  - `gtk-theme/icon-theme/cursor-theme = "Yaru"` (99-101), `accent-color = 'orange'` (11)
- Ubuntu Sans: https://github.com/canonical/Ubuntu-Sans-fonts (latest release v1.006, 2024-04-18; `fonts/` has `otf`, `ttf`, `variable`, `webfont`, `webfont-subsets`).
- Ubuntu Sans Mono: https://github.com/canonical/Ubuntu-Sans-Mono-fonts (latest release v1.100, 2026-05-26).
- Licence of both: **Ubuntu Font Licence 1.0** (`LICENCE.txt`), not OFL. It allows use, modification and redistribution, "bundled, embedded". Each copy must carry the copyright notice and the licence. Modified versions must be renamed. The fonts "must be distributed entirely under this licence"; documents made with them are not affected. "This licence does not grant any rights under trademark law."

## Licences and trademark

Yaru (`dev/yaru/debian/copyright`, `README.md`, licence files):
- `Files: *` GPL-3.0+ (Canonical, Red Hat, Intel). This covers the GTK/Shell SCSS sources, including the palette and colour files.
- `common/sass-utils.scss`, `common/colorize-dummy-svg.py` and some scripts: LGPL-2.1+. `common/oklab.scss`: Expat.
- `gnome-shell/upstream/theme/gnome-shell-sass/_common.scss`: LGPL-2.1. The vendored `gnome-shell-sass/COPYING` files are GPL-2 ("version 2 or later" per the upstream README).
- `icons/*`: CC-BY-SA-4.0 (Sam Hewitt). `README.md` says the icon assets (`.svg`/`.png`) are CC BY-SA 4.0 and the scripts are GPL-3. However, `icons/COPYING` says "either the GNU GPL v3 or Creative Commons Attribution-Share Alike 4.0", with attribution "Yaru Icons" and a link to http://snwh.org/. **This discrepancy is unresolved.**
- The icon set includes `distributor-logo.png` (Ubuntu logo) and `ubuntusoftware.png` (`icons/Yaru/*/places|apps/`).
- `sounds/*`: CC-BY-SA-4.0 (Mads Rosendahl).
- `meson.build:4` declares `license: ['GPL3', 'CC BY-SA 4.0']`.

Creative Commons declared GPLv3 a "BY-SA–Compatible License" for BY-SA 4.0 on 2015-10-08. The compatibility is one-way: BY-SA 4.0 material may be adapted into GPLv3 works, not the reverse (https://creativecommons.org/compatible-licenses/).

Canonical: https://ubuntu.com/legal/trademarks (redirects to https://canonical.com/legal/trademarks) lists UBUNTU as a registered trademark, in word and logo form. The IP Rights Policy (https://canonical.com/legal/intellectual-property-policy, dated 15 July 2015) says:
- Trademark use requires Canonical's written permission and must follow the brand guidelines (https://design.ubuntu.com/brand/, linked but not read).
- Permission is required for "any mark ending with the letters UBUNTU or BUNTU which is sufficiently similar to the Trademarks".
- "You cannot use the Trademarks in software titles. If you are producing software for use with or on Ubuntu you may reference Ubuntu, but must avoid: (i) any implication of endorsement, or (ii) any attempt to unfairly or confusingly capitalise on the goodwill".
- Canonical claims rights in "the trade dress and look and feel of Ubuntu … along with various themes".
- Non-commercial community use is allowed "for the purposes of discussion, development and advocacy".

This is not legal advice. The module name `dolibuntu` ends in "buntu", and how that clause applies to it is a question for the maintainers.

## Open questions
- How CKEditor behaves when `theme/<name>/ckeditor/config.js` is a 404 (toolbars come from that file).
- Whether `box_graph_nb_tickets_type.php:70` (`require_once`) is reached on the home page in practice when the theme exists only in `custom/`. It was not exercised in the lab.
- How the `icons/COPYING` dual licence and the README's CC-BY-SA-only statement should be reconciled.
- Whether reusing Yaru values (hex codes, radii) counts as copying GPL-3.0 SCSS, and how the IPR "look and feel"/"BUNTU" clauses apply. This is outside what the sources settle.
- Whether the theme-lookup behaviour is the same in Dolibarr versions other than 24.0.4 (only the ChangeLog milestones above were checked).
