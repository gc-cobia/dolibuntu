# Dolibuntu – verified references (Dolibarr theme mechanism, Yaru tokens, licences)

Sources: Dolibarr **develop @ b388828** (`dev/dolibarr/`, `.sync-meta.json` commit b388828dc674620d0f037671917414c6551ab6c4, synced 2026-12-09; `DOL_VERSION` 25.0.0-beta per `htdocs/version.inc.php:27-28`). The project targets Dolibarr 25+ only; 24.x facts are no longer tracked here. develop keeps moving: **every `file:line` below must be rechecked after a new sync** (`dev/setup/sync-refs.py`). Dolibarr paths are relative to `dev/dolibarr/htdocs/` unless they start with `dev/`. Yaru **27.04.0** (`dev/yaru/`, tag `27.04.0`, commit a4f81cf, 2026-11-23). Yaru has no GitHub Releases, only tags: `X.Y.Z` are upstream releases and `X.Y.Zubuntu` are Debian upload tags. `27.04.0` (Ubuntu 27.04 "tenacious" cycle) differs from `26.10.3` (shipped in Ubuntu 26.10 "stonking") only in `debian/*` and `meson.build` version, so the tokens below are the same for both. Anything not verified is marked **unclear**.

## Dolibarr theme mechanism

### Declaring and registering the theme
| Step | Fact | Source |
|---|---|---|
| Descriptor | `module_parts['theme'] => 1`, documented as "module has its own theme directory (/mymodule/theme)" | `core/modules/DolibarrModules.class.php:180-181` |
| Activation | `insert_module_parts()` writes the const `<const_name>_THEME` (e.g. `MAIN_MODULE_DOLIBUNTU_THEME`) = `1`. `const_name` = `MAIN_MODULE_` + class name without `mod`, uppercased | `…/DolibarrModules.class.php:2645,2727,2849` |
| Load | Each `MAIN_MODULE_<X>_<PART>` const is parsed. For `theme`, the value becomes `'/'.strtolower(X).'/'`, so `$conf->modules_parts['theme']['dolibuntu'] = '/dolibuntu/'`. The module dir name is therefore the lowercased const name | `core/class/conf.class.php:598,605-606,620-621,633` |
| Active theme name | `MAIN_THEME`, default `eldy`. `MAIN_FORCETHEME` overrides it. `$conf->css = "/theme/<theme>/style.css.php"` | `conf.class.php:1049-1056` |
| Overrides | `?theme=` on the URL (`main.inc.php:238-242,1349-1353`). The per-user `MAIN_THEME` applies unless `MAIN_FORCETHEME` is set (`main.inc.php:1336-1340`). Saved with `GETPOST('main_theme','aZ09')` (`admin/ihm.php:118`, per user `user/param_ihm.php:149`) | |

### Where theme files are read (what the module theme dir `custom/dolibuntu/theme/dolibuntu/` must or may provide)
| Consumer | Lookup | Effect for a module theme | Source |
|---|---|---|---|
| Main stylesheet | Starts with `dol_buildpath($conf->css,1)`. Then, for each module in `modules_parts['theme']`, if `<reldir>/theme/<name>/style.css.php` exists, it uses that one (first match) and sets `$themesubdir=<reldir>`. A module file wins even over a core theme of the same name. `DISABLE_CSS_DEFAULT_THEME` suppresses the `<link>` | **Required** `style.css.php`. If it is missing (or the module is disabled while `MAIN_THEME=dolibuntu`), the `<link>` points to the nonexistent `/theme/dolibuntu/style.css.php` and there is no fallback to eldy. No code resets `MAIN_THEME` when a module is disabled (grep finds no `MAIN_THEME` in DolibarrModules.class.php, admin.lib.php or admin/modules.php) | `main.inc.php:2100-2116` |
| CSS URL params | `?lang=&theme=&userid=&entity=&<ext>&revision=MAIN_IHM_PARAMS_REV`, plus `optioncss`, `dol_hide_*`, `dol_openinpopup`, `dol_optimize_smallscreen`, `dol_no_mouse_hover`, `dol_use_jmobile`, `THEME_DARKMODEENABLED`, `THEME_SATURATE_RATIO` when they are on the page URL | The stylesheet must read them itself | `main.inc.php:1970-1997` |
| `<html data-theme-mode>` | `top_htmlhead()` prints `data-theme-mode="light|auto|dark"` from `THEME_DARKMODEENABLED` 0/1/2 (global const, or the URL param). New in 25 (ChangeLog `:342`, #42750). No other file mentions `data-theme-mode` (grep), so eldy/md do not use it | Usable as a CSS selector on every page that goes through `top_htmlhead()`, login included | `main.inc.php:1849-1852` |
| Default-theme fallback | Only when `$conf->css` is empty | n/a | `main.inc.php:1843-1845` |
| Login page | `login.tpl.php` calls `top_htmlhead()`, so it uses the same CSS resolution. The old theme lookup in `security2.lib.php` is commented out. The login template comes from `modules_parts['tpl']` or `core/tpl/`, not from the theme | Same `style.css.php` (loaded with `NOLOGIN`) | `core/tpl/login.tpl.php:228`, `core/lib/security2.lib.php:170-185` |
| Password-forgotten / change-password pages | `theme/<name>/tpl/passwordforgotten.tpl.php` and `theme/<name>/img/dolibarr_logo.svg` are looked up under `DOL_DOCUMENT_ROOT` only (after `modules_parts['tpl']`) | Module files are ignored. Falls back to `core/tpl/` and `/theme/dolibarr_logo.svg` | `user/passwordforgotten.php:218-233,241-253`, `user/changepassword.php:93-94` |
| `theme/<name>/tpl/` | eldy/md contain only a README ("store custom templates") | Optional | `theme/eldy/tpl/README` |
| Theme selector | `showSkins()` lists the subdirs of `/theme` and of each `<reldir>theme`. It skips names matching `/common|phones/i`, and `_dev`/`_exp` suffixes depending on `MAIN_FEATURES_LEVEL` | Dir name = theme name | `core/lib/usergroups.lib.php:353,361-366,450-456` |
| Thumbnail | `<dir>/<name>/thumb.png` | Optional. If missing, `public/theme/common/nophoto.png` is shown | `usergroups.lib.php:460-464` |
| Theme settings UI | Always shows the `THEME_ELDY_*` pickers, `THEME_DARKMODEENABLED`, `THEME_TOPMENU_DISABLE_IMAGE`, `THEME_MENU_COLORLOGO`, `THEME_ELDY_USEBORDERONTABLE`/`BORDER_RADIUS`, `THEME_SHOW_BORDER_ON_INPUT`, etc., whatever the theme. Picker defaults come from `dol_getThemeFilePath('theme_vars.inc.php')` of the **current** `$conf->theme` | The module's `theme_vars.inc.php` is read. If the module ships none, the include is skipped and the pickers show empty defaults | `usergroups.lib.php:491-508,510-529,560-1283` |
| Pictos: `img_picto()`/`img_object()` (now in `core/lib/html.lib.php`) | `img_object()` is a plain alias of `img_picto()` and no longer adds `object_` (`html.lib.php:2074-2077`, ChangeLog `:475-477`). A picto name without `.`, `/` or `@` (and without `$srconly`) is rendered as a Font Awesome `<span>` and never reads a theme file (`:1525`). For an image file, `$path` defaults to `theme/<theme>` (`:1436-1438`). In order: `MAIN_OVERWRITE_THEME_PATH` → `<PATH>/theme/<theme>`; else `MAIN_OVERWRITE_THEME_RES` → `<RES>/theme/<RES>` (any active theme); else **if the theme name equals a key of `modules_parts['theme']` (module name)** → `<theme>/theme/<theme>` (`:1800-1806`). `xxx@module` → `<module>/img` (`:1809-1813`). Then it checks alt roots (`custom`) with `file_exists` (`:1820-1831`) | A missing file gives a broken `<img>` (URL under main root), with no eldy fallback. A theme dir whose name differs from the module name gets the wrong path unless `MAIN_OVERWRITE_THEME_PATH` is set | `core/lib/html.lib.php` as listed |
| `img_picto_common()` | `theme/common/`. With `MAIN_MODULE_CAN_OVERWRITE_COMMONICONS`, it checks `DOL_DOCUMENT_ROOT/theme/<theme>/img/` first, then `<reldir>/theme/<theme>/img/` of each theme module | Module files are used (only with that const) | `html.lib.php:2118-2148` |
| `theme_vars.inc.php` (badge/status/graph colours) | Every core include goes through `dol_getThemeFilePath($file,$theme='')` and is guarded (`if ($file)` or `&& is_readable`). Order: `DOL_DOCUMENT_ROOT/theme/<t>/` first, then each `modules_parts['theme']` dir via `dol_buildpath(…,0,1)`, which searches alt roots only (a module installed directly under the main `htdocs/` is not found; `functions.lib.php:1753-1757`). With no theme module registered it returns the core path untested. Callers: `usergroups.lib.php:506`, `core/lib/dashboard.lib.php:37` (`getThemeBadgeStatusColors()`, used by the index pages of adherents, contrat, commande via `order.lib.php`, fichinter, fourn/commande, mrp, product, recruitment, supplier_proposal), `core/lib/{invoice:429,propal:269}.lib.php`, `don/index.php:135`, `projet/index.php:160`, `takepos/css/pos.css.php:68`, `core/class/dolgraph.class.php:230`, `comm/action/{index:1694,peruser:1649,pertype:808,ajax/ajaxrefreshevents:173}.php`, `adherents/stats/geo.php:276`, `core/boxes/{box_funnel_of_prospection:86,box_graph_nb_tickets_type:70,box_graph_nb_ticket_last_x_days:82,box_graph_ticket_by_severity:80}.php` | The module's file is loaded (lab: index.php, projet/index.php; no warning, no fatal in `box_graph_nb_tickets_type.php`). It is `include`d, not `_once`, several times per page, at global scope or inside functions; `getThemeBadgeStatusColors()` collects every `$badgeStatus*` from `get_defined_vars()` (`dashboard.lib.php:31-48`). eldy's file declares `global $theme_bordercolor, $theme_datacolor, …` and branches on `ISLOADEDBYSTEELSHEET` (`theme/eldy/theme_vars.inc.php:34-48`). Precedence is the reverse of the stylesheet: a module overriding a core theme name does not override its `theme_vars` | `core/lib/functions.lib.php:1835-1863` (Dolibarr PR #40130, fixes #34716) |
| Remaining core-only lookups | Hard-coded `DOL_URL_ROOT`/`DOL_DOCUMENT_ROOT.'/theme/'.$conf->theme.'/…'`: date-picker button `img/object_calendarday.png` (`core/class/html.form.class.php:9083`, 404 in the lab on comm/action/index.php), `working.gif` (`main.inc.php:2220`, `core/js/lib_head.js.php:155`, `public/payment/newpayment.php:2519`), `delete.png` (`html.formmail.class.php:1006`, `html.formticket.class.php:653,1960`), `grip.png` (`variants/list.php:889`), `search*.png` (`adherents/type.php:993-995`), password-forgotten tpl/logo and change-password logo (rows above), theme JS (row below). Full table and proposed fix: `dev/issues-to-do/dolibarr-module-theme-hardcoded-paths.md`. Also `img_weather()` for a non-numeric picto builds `/theme/<theme>/img/weather/…` (`html.lib.php:2102`), but no core theme ships `img/weather/` (`find`), so it is broken for every theme (not in the issue file) | 404 / ignored for a module-only theme. Now resolved: `core/tpl/ajaxrow.tpl.php:75` and `subtotal_ajaxrow.tpl.php:95-96` use `img_picto('', 'grip')` (Font Awesome span, no file); `img_picto_common()` (row above) | as listed |
| CKEditor config | `dol_buildpath($themesubdir.'/theme/<theme>/ckeditor/config.js',1)` → `customConfig`. Defines `config.toolbar_Full`, `toolbar_dolibarr_{mailings,notes,details,readonly}` | **Should provide** it (`$themesubdir` points to the module). What CKEditor does with a 404 config is **unclear** | `main.inc.php:2249`, `core/class/doleditor.class.php:300`, `theme/eldy/ckeditor/config.js:37-100` |
| TinyMCE config | `dol_buildpath($themesubdir.'/theme/<theme>/tinymce/config.js',1)` defines `window.dolTinymceToolbars`. DolEditor falls back to a built-in toolbar if it is absent. Its content font is `THEME_FONT_FAMILY` + `arial,…` | Optional (degrades) | `main.inc.php:2278`, `doleditor.class.php:376-377,406-411` |
| CKEditor skin list | `show_skin()` also lists `<reldir>theme/*` subdirs as CKEditor skins. DolEditor passes the bare name (`skin: '<name>'`, default `moono-lisa`) to CKEditor | Side effect: "dolibuntu" shows up as a skin choice. A module skin path is not passed (**unclear** if it would load) | `core/lib/doleditor.lib.php:35,44-48`, `doleditor.class.php:262,313` |
| Theme JS | With `ALLOW_THEME_JS`: `dol_buildpath('/theme/<t>/<t>.js',0)`, printed as `DOL_URL_ROOT.'/theme/<t>/<t>.js'` | No module prefix, so not reachable from a module dir | `main.inc.php:2340-2344` |
| Manifest | `/theme/manifest.json.php` (core). `theme_color` = `MAIN_MANIFEST_APPLI_THEME_COLOR`, falling back to `THEME_ELDY_TOPMENU_BACK1` or `#F05F40`. Hook `hookSetManifest`. `<meta name="theme-color">` = `THEME_ELDY_TOPMENU_BACK1` if set | Not theme-dir based | `main.inc.php:1902-1916`, `theme/manifest.json.php:82-85` |
| Custom CSS | `/theme/custom.css.php` (prints `MAIN_IHM_CUSTOM_CSS`) is loaded after the theme and module CSS. eldy also prints `THEME_CUSTOM_CSS` near its end (`eldy/style.css.php:10785`, `md/style.css.php:10024-10026`) | n/a | `main.inc.php:2172-2176`, `theme/custom.css.php:41,51` |
| Module CSS | `module_parts['css']` files are linked **after** the theme CSS. A non-`.css` file gets `$themeparam` | n/a | `main.inc.php:2115,2131-2153` |
| Favicon | `/theme/dolibarr_256x256_color.png`, company logo, or `MAIN_FAVICON_URL` | Not theme-dir based | `main.inc.php:1885-1898` |
| Name checks | `main.inc.php:1615-1616` opens the menu by default only when the theme is `md`. `main.inc.php:1410-1413` swaps some old themes to eldy under jmobile. The "eldy" **menu handler** (`core/menus/standard/eldy*.php`) is unrelated to the eldy theme | | |

## Anatomy of eldy/md

`theme/eldy/`: `style.css.php` (10822 lines, entry point **and** the whole stylesheet: develop has no `global.inc.php`, its content is inline), `theme_vars.inc.php` (128, PHP colour defaults + badge/status/graph colours), includes `badges.inc.php`, `btn.inc.php`, `dropdown.inc.php`, `emaillayout.inc.php` (CSS for the email-template picker), `flags-sprite.inc.php`, `info-box.inc.php`, `main_menu_fa_icons.inc.php`, `progress.inc.php`, `timeline.inc.php`, `search-input.inc.css`, `tooltips.inc.css`, `input-feedback.css`, plus `img/` (212 files), `ckeditor/config.js`, `tinymce/config.js`, `tpl/README`, `thumb.png`, `AUTHOR`. About 15.8k lines of PHP/CSS in total (`wc`).
`theme/md/`: same layout (`style.css.php` 10072 lines, `theme_vars.inc.php` 122). md has no `emaillayout`, `timeline` or `input-feedback` files of its own: it includes eldy's via `dol_buildpath($path.'/theme/eldy/…')` (`md/style.css.php:10016,10019,10022`), and `md/progress.inc.php:15` is a stub including eldy's. `img/` has 216 files.

`eldy/style.css.php` flow (md is the same at shifted lines):
1. It defines `NOREQUIRESOC`, `NOCSRFCHECK`, `NOTOKENRENEWAL`, `NOLOGIN`, `NOREQUIREHTML`, `NOREQUIREAJAX` if they are not defined yet, plus `ISLOADEDBYSTEELSHEET` (`:33-55`).
2. `require __DIR__.'/theme_vars.inc.php'`. If `THEME_ONLY_CONSTANT` is defined, it returns here (`:58-61`).
3. `session_cache_limiter('public')` (`:101`), then `require_once __DIR__.'/../../main.inc.php'`, with the comment "`__DIR__` allow this script to be included in custom themes" (`:103`). It loads the session user and menu (`:154-163`).
4. Headers: `top_httphead('text/css')`, `Cache-Control: max-age=10800, public, must-revalidate` (`:167-169`). URL `theme`, `lang` and `THEME_DARKMODEENABLED` override conf (`:171-179`).
5. `$path=''; $theme='eldy'`. If `MAIN_OVERWRITE_THEME_RES` is set, `$path='/'.RES` and `$theme=RES` (`:185-189`). `$fontlist='arial,tahoma,verdana,helvetica'`, prefixed by hidden const `THEME_FONT_FAMILY` (`:197-200`; read only by eldy, md and DolEditor, no admin UI found). md uses `roboto,arial,…` (`md/style.css.php:192`).
6. Colours: `theme_vars` values (`'r,g,b'` strings, e.g. `$colorbackhmenu1='38,60,92'`, `$colorbackbody='255,255,255'`, `$colortextlink='10, 20, 100'`, `$butactionbg='116, 96, 170'`, `$fontsize='0.94em'`; `eldy/theme_vars.inc.php:52-79`). Unset `THEME_ELDY_*` globals are seeded in memory from them (`:217-249`); without `THEME_ELDY_ENABLE_PERSONALIZED` some are forced (`:251-258`). Global `THEME_ELDY_*` override them (`TOPMENU_BACK1`, `VERMENU_BACK1`, `BACKBODY`, `BACKTITLE1`, `TOPBORDER_TITLE1`, `BACKTABCARD1`, `BACKTABACTIVE`, `LINEIMPAIR1/2`, `LINEPAIR1/2`, `LINEBREAK`, `TEXTTITLENOTAB`, `TEXTTITLE`, `TEXTTITLELINK`, `TEXT`, `TEXTLINK`, `BTNACTION`, `TEXTBTNACTION`, `FONT_SIZE1/2`, `USECOMOACTROW`, `USE_HOVER`, `USE_CHECKED`). With `THEME_ELDY_ENABLE_PERSONALIZED`, the `$user->conf` values are used instead (`:260-291`). Text colour on menus, titles and tabs is black or white depending on whether r+g+b ≤ 460, then passed through `colorGetReadableTextColor()` (`:294-342`). Values are normalised to `r,g,b` (`:345-367`). Debug values are printed in a CSS comment (`:397-427`).
7. `$borderradius` = `THEME_ELDY_BORDER_RADIUS` (default 6) when `THEME_ELDY_USEBORDERONTABLE` is on, else 0 (`:431`). `:root{}` declares 55 CSS custom properties (`--colorbackhmenu1`, `--colorbackvmenu1`, `--colorbacktitle1`, `--colorbackbody`, `--colortext`, `--colortextlink(-h/-s/-l/-a)`, `--colortextbackhmenu`, `--inputbackgroundcolor`, `--inputbordercolor`, `--tooltipbgcolor`, `--heightrow`, …; `:440-496`). The file uses `var(--…)` 277 times (md: 180). Raw PHP colour prints after `:root` are few (`$textSuccess`, `$textWarning`, `$textDanger` and their colour-blind variants, `$badgeStatus4` `:1026`, `$badgeWarning` `:3549`, `$colorshadowtitle` `:9542`). Most PHP prints are `$left`/`$right` (RTL), `$borderradius` and `$fontlist`.
8. Includes run through `dol_buildpath($path.'/theme/'.$theme.'/<file>', 0)` for badges and flags (`:1827-1828`), menu icons (`:3980`), btn (`:4945`), and dropdown, emaillayout, info-box, progress, timeline, search-input, tooltips and input-feedback (`:10774-10781`). Each `.inc.php` include dies unless `ISLOADEDBYSTEELSHEET` is defined. Then `THEME_CUSTOM_CSS` (`:10785`) and the last `?>` (`:10787`).
9. Closing `$db`: on develop the block `if (is_object($db)) { $db->close(); }` (`:10820-10822`) sits **after** the last `?>`, so it is sent as literal text at the end of the CSS and eldy leaves `$db` open (how browsers treat that text: presumably dropped as an invalid rule, not tested). md closes `$db` inside PHP (`md/style.css.php:10028-10030`) and then prints more CSS.
- Images go through `dol_buildpath($path.'/theme/'.$theme.'/img/…',1)` (e.g. `:203,4424,4428,4911,6841,6847,7648,7696,7703`). Some ignore `$path`: `'/theme/'.$theme.'/img/working.gif'` (`:8412`) and `sort_*.png` (`:8515-8518`). `$path.'/theme/common/…'` (`:895,901,8410-8411`, `flags-sprite.inc.php:37`) and `$path.'/paypal|paybox|stripe/img/…'` (`:906-917`) are prefixed by `$path` too. Module menu icons use `dol_buildpath('/<module>/img/…')` and `MAIN_MODULE_<X>_ICON` (`:4015-4028`).

Other settings read by `eldy/style.css.php` (grep of `getDolGlobal*`/`getDolUser*`): `THEME_SHOW_BORDER_ON_INPUT`, `THEME_TOPMENU_DISABLE_IMAGE`, `THEME_ELDY_WITDHOFFSET_FOR_REDUC3`, `THEME_STICKY_TOPMENU`, `THEME_ADD_BACKGROUND_ON_INPUT`, `THEME_ELDY_TOTAL_BACKGROUND_LIKE_HEAD`, `THEME_ELDY_SHADOW_ON_SMALL_BOXES`, `THEME_ELDY_USEBOLDTITLE`, `THEME_SATURATE_RATIO`, `MAIN_FONTAWESOME_FAMILY`, `MAIN_OPTIMIZEFORTEXTBROWSER`, `MAIN_CSS_USE_SHADOWS`, `MAIN_CSS_{SHORT,LONG}MESSSAGECUT`, `MAIN_LOGIN_BACKGROUND`, `MAIN_MENU_INVERT`, `MAIN_USE_TOP_MENU_{QUICKADD,SEARCH}_DROPDOWN`, `MAIN_JQUERY_JNOTIFY_{BOTTOM,UNDER_MENU}`.

**Dark mode** has one global setting, `THEME_DARKMODEENABLED`: 0 = disabled, 1 = "according to browser", 2 = "always". It is saved in `admin/ihm.php:125-131` and shown only in the global setup, not per user (`usergroups.lib.php:510-529`, which adds the tooltip "DoesNotWorkWithAllThemes"). It can be forced with `?THEME_DARKMODEENABLED=` (`eldy/style.css.php:177-179`, `main.inc.php:1992-1994`), and is mirrored as `<html data-theme-mode>` (see above). eldy implements it by re-declaring the `:root` variables inside `@media (prefers-color-scheme: dark)` (value 1) or `@media not print` (value 2), e.g. `--colorbackbody:#1d1e20`, `--colorbackhmenu1:#3d3e40`, `--colorbackvmenu1:#2b2c2e`, `--colortext:rgb(220,220,220)`, `--colortextlink:#4390dc`, `--inputbackgroundcolor:rgb(70,70,70)`, plus `body,button{color:#bbb}` (`eldy/style.css.php:498-558`). There are extra dark blocks at `:3145-3157` and `:7173-7186`, PHP checks at `:4116,6032,6690`, and blocks in `btn.inc.php:61-65` and `info-box.inc.php:48`. md does the same at `md/style.css.php:475+`. There is no dark class on `<body>` and no per-user setting.

## Implementation options (facts)

The project has decided on a **module theme** (`module_parts['theme']`, files in `custom/dolibuntu/theme/dolibuntu/`; see `.agents/rules/dolibuntu.md`). (c1)–(c4) below are kept as facts only. The choice between (a) and (b) is the user's.

**Path facts that hold for every option.** `dol_buildpath($p,0)` returns the first alt root (`custom`) where `$p` exists, else `DOL_DOCUMENT_ROOT/$p` without testing it. Type 1 returns the matching URL (`functions.lib.php:1730-1820`). `DOL_DOCUMENT_ROOT` only exists after `main.inc.php` is loaded. The location of the custom dir is configurable (`$dolibarr_main_document_root_alt`), so a relative path from `custom/dolibuntu/theme/dolibuntu/` to `htdocs/` is not fixed. The ModuleBuilder CSS template finds `main.inc.php` through `CONTEXT_DOCUMENT_ROOT`, a `SCRIPT_FILENAME` vs `__FILE__` diff, then `../../` and `../../../` (`modulebuilder/template/css/mymodule.css.php:52-77`). PHP `require_once`/`include_once` skip a file that has already been included (https://www.php.net/manual/en/function.include-once.php); whether this holds across symlinked paths is **unclear**.

**(a) Full copy of eldy (adapted).**
- These lines break as-is in the module dir:
  - `require_once __DIR__.'/../../main.inc.php'` (`eldy/style.css.php:103`): from the module theme dir, `../../` is `custom/dolibuntu/`.
  - `$theme='eldy'` / `$path=''` (`:185-186`): includes and images resolve to core eldy unless changed. Using `$path='/dolibuntu'` and `$theme='dolibuntu'` makes `dol_buildpath` find them in `custom/`.
  - The `$path`-less image URLs (`:8412,8515-8518`).
  - The `$path.'/theme/common/…'` and `$path.'/paypal|…'` URLs (`:895-917,8410-8411`, `flags-sprite.inc.php:37`).
- About 15.8k lines of PHP/CSS to maintain. Upstream changes to eldy (new classes, variables, settings) are not inherited.
- The copy's `theme_vars.inc.php` is the one pages read (`dol_getThemeFilePath`). The remaining core-only lookups (issues-to-do file) do not see the copy whatever its content.

**(b) Thin `style.css.php` that runs eldy's and adds overrides.**
- eldy's `style.css.php` explicitly supports being included from a custom theme (`__DIR__` comments at `:103` and `theme/custom.css.php:41`). Once included, it uses its own dir for `theme_vars.inc.php` (`:58`, `__DIR__`), contains the whole stylesheet inline, and sets `$theme='eldy'`. Includes and images therefore come from core eldy, unless `MAIN_OVERWRITE_THEME_RES` is set, which is a global const that also affects eldy/md and `img_picto` for every theme.
- The wrapper must define the `NO*` constants and locate eldy before `DOL_DOCUMENT_ROOT` exists, or load `main.inc.php` first (eldy's `require_once` then skips it).
- eldy reads the PHP colours from its own `theme_vars` and then from `$conf->global->THEME_ELDY_*` / `$user->conf`. Changing them before the include is only possible through those conf values (in memory after `main.inc.php`). `$path`/`$theme` are reassigned inside eldy.
- Two `theme_vars` are in play: CSS badge/status colours (`badges.inc.php`) come from eldy's file, while pages (dashboard pie charts, `DolGraph`, agenda, settings pickers) read the module's `theme_vars.inc.php` through `dol_getThemeFilePath()`. If the module ships none, those pages get no colours (guarded, no error).
- eldy prints headers and the full CSS. On develop it does not close `$db` (step 9 above; md does, and 24.0.4 eldy did), so code after the include can still print CSS (CSS appended after eldy wins at equal specificity) and currently can query the DB; whether that stays true in 25.0.0 is **unclear**.
- Because eldy's colours are mostly `var(--…)`, re-declaring `:root` variables (and the dark `@media` blocks) changes most colours.
- On upgrade, eldy changes are inherited automatically, but selectors and variable names may change between versions (no API contract found; e.g. `global.inc.php` was merged into `style.css.php` between 24.0.4 and develop).

**(c) Other mechanisms found in the code.**
- (c1) Keep `MAIN_THEME=eldy` and ship CSS through `module_parts['css']`, which is linked after the theme CSS and receives `$themeparam` (`main.inc.php:2131-2153`). All core-path lookups keep working, but no separate entry appears in the theme selector.
- (c2) `MAIN_OVERWRITE_THEME_RES=<module>` redirects eldy/md includes and `img_picto` to `<module>/theme/<module>/` (`eldy/style.css.php:187-189`, `html.lib.php:1802-1803`).
- (c3) A module that ships `theme/eldy/style.css.php` overrides core eldy's stylesheet, because the module path wins (`main.inc.php:2103-2110`). `dol_getThemeFilePath()` checks core first, so `theme_vars` would still come from core eldy.
- (c4) `MAIN_IHM_CUSTOM_CSS` / `THEME_CUSTOM_CSS` hold free CSS stored in conf.

**Version applicability (from `dev/dolibarr/ChangeLog`, line → section):**

| Change | ChangeLog line | Version |
|---|---|---|
| "An external module can force its theme" | `:13261` | 3.4 |
| "New: Enhance skin engine" and "rename the style sheet into style.css.php" | `:13909,13961` | 2.9 |
| `theme_vars.inc.php` naming | `:8720` | 10.0.0 |
| `showSkins()` rename | `:8012` | 11.0.0 |
| Dark theme started in eldy | `:7318` | 12.0.0 |
| `?THEME_DARKMODEENABLED=2` | `:6929` | 13.0.0 |
| `THEME_ELDY_USEBORDERONTABLE` | `:5938` | 15.0.0 |
| Dark mode option in Display | `:4991` | 17.0.0 |
| `THEME_FONT_FAMILY` | `:2961` | 20.0.0 |
| `data-theme-mode` on `<html>` (#42750) | `:342` | 25.0.0 |
| `img_object()` no longer adds `object_` | `:475-477` | 25.0.0 |

`dol_getThemeFilePath()` (#40130) and the TinyMCE `config.js` are not mentioned in the ChangeLog (grep); the TinyMCE file header says © 2026. Whether develop @ b388828 matches 25.0.0 final is **unknown**.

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
- Whether eldy's `$db->close()` block printed as CSS text (`eldy/style.css.php:10820-10822`, develop) is fixed before 25.0.0, and how browsers treat that text (not tested).
- Whether upstream fixes the remaining hard-coded `/theme/<theme>/` paths (draft report in `dev/issues-to-do/dolibarr-module-theme-hardcoded-paths.md`).
- How the `icons/COPYING` dual licence and the README's CC-BY-SA-only statement should be reconciled.
- Whether reusing Yaru values (hex codes, radii) counts as copying GPL-3.0 SCSS, and how the IPR "look and feel"/"BUNTU" clauses apply. This is outside what the sources settle.
- Whether the code paths above are unchanged between develop @ b388828 and 25.0.0 final (and later releases).
