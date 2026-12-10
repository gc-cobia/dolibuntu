Title: Module-provided themes: remaining hard-coded `/theme/<theme>/` paths (follow-up to #40130)

### Bug

A theme shipped inside an external module (`module_parts['theme'] => 1`, files in `custom/<module>/theme/<module>/`) is selectable globally or per user, and its stylesheet, `img_picto()` images, CKEditor and TinyMCE configs are resolved through `$conf->modules_parts['theme']`.

#40130 (fix for #34716) added `dol_getThemeFilePath()` and fixed every `theme_vars.inc.php` include. `ajaxrow.tpl.php` and `img_picto_common()` are module-aware too now. Thanks for that!

A few places in `develop` still build the path as `DOL_URL_ROOT.'/theme/'.$conf->theme.'/...'` or `DOL_DOCUMENT_ROOT.'/theme/'.$conf->theme.'/...'`. With a module theme selected, they point to `htdocs/theme/<module-theme>/`, which does not exist:

| File (develop) | Resource | Effect with a module theme |
|---|---|---|
| `htdocs/core/class/html.form.class.php:9083` | `img/object_calendarday.png` (`selectDate()` datepicker `buttonImage`) | Broken calendar button next to every date input (default setup, `MAIN_POPUP_CALENDAR_ON_FOCUS` off) |
| `htdocs/main.inc.php:2220` | `img/working.gif` (`indicatorInPlace`) | Broken image (404) while an inline edit is saved |
| `htdocs/core/js/lib_head.js.php:155` | `img/working.gif` (`dolBlockUI()` default) | Broken image (404) in the blocking "Loading..." overlay |
| `htdocs/public/payment/newpayment.php:2519` | `img/working.gif` | Broken image (404) on the public payment page |
| `htdocs/variants/list.php:889` | `img/grip.png` | No drag handle when reordering variant attributes |
| `htdocs/core/class/html.formmail.class.php:1006` | `img/delete.png` | Broken "remove attached file" button in the mail form |
| `htdocs/core/class/html.formticket.class.php:653`, `:1960` | `img/delete.png` | Same, in the ticket forms |
| `htdocs/adherents/type.php:995` | `img/searchclear.png` | Broken "remove filter" button (line 993 points to `img/search.png`, which eldy does not ship either) |
| `htdocs/user/passwordforgotten.php:229-230` | `tpl/passwordforgotten.tpl.php` | A theme template is never used: falls back to `core/tpl/` |
| `htdocs/user/passwordforgotten.php:250-251`, `htdocs/user/changepassword.php:93-94` | `img/dolibarr_logo.svg` | The theme logo is never used |
| `htdocs/main.inc.php:2341-2343` (`ALLOW_THEME_JS`) | `<theme>.js` | Never loaded: `dol_buildpath('/theme/...', 0)` does not look in the module dirs, and the URL is built from `DOL_URL_ROOT` |

Nothing crashes. The first rows give 404s in the browser console and missing icons. The last three silently ignore files the theme provides.

### Dolibarr Version

develop (25.0.0-beta, b388828dc674620d0f037671917414c6551ab6c4). Also in 24.0.4, except `user/changepassword.php`, which does not exist there.

### Environment PHP

8.5

### Environment Database

MariaDB 12.3

### Steps to reproduce the behavior and expected behavior

1. Create a module `mytheme` whose descriptor sets `$this->module_parts = array('theme' => 1);`, with `theme/mytheme/style.css.php` (for example one that requires `htdocs/theme/eldy/style.css.php`) and `theme/mytheme/img/{working.gif,grip.png,delete.png}`.
2. Enable the module and select the `mytheme` theme (Setup > Display, or in a user's profile).
3. Open the browser network tab, then open any page with a date input (e.g. `comm/action/index.php`), edit a field in place, open the mail form of an invoice and attach a file, or reorder variant attributes.

**Actual:** requests to `/theme/mytheme/img/object_calendarday.png`, `/theme/mytheme/img/working.gif`, `/theme/mytheme/img/delete.png`, `/theme/mytheme/img/grip.png` return 404.

**Expected:** these resources are resolved the same way as the stylesheet: `htdocs/theme/<theme>/` first, then the theme dirs in `$conf->modules_parts['theme']` (giving `/custom/mytheme/theme/mytheme/img/...`).

Possible approach: a URL counterpart of `dol_getThemeFilePath()` (for example `dol_getThemeFileUrl($file, $theme = '')`, returning `dol_buildpath($reldir.'/theme/<theme>/'.$file, 1)` for the first dir that has the file), used at the call sites above. `dol_getThemeFilePath()` would cover the template and the JS file existence checks. I can open a PR if this approach suits you.

### Attached files

_None_
