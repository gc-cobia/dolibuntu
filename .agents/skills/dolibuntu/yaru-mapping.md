# Dolibuntu – mapping of eldy's colours and components to Yaru (stages A and B)

How Dolibuntu replaces eldy's look with Yaru's. Stage A covers the colours set through eldy's variables, plus the font family. Stage B (section "Components") covers component shapes and states (buttons, entries, tabs, menus, badges, focus…) and the colours eldy hard-codes.

- Sources: Yaru **27.04.0** (`dev/yaru/`) and Dolibarr develop @ b388828 (`dev/dolibarr/htdocs/`); see `references.md`. Yaru paths are relative to `dev/yaru/gtk/src/default/gtk-4.0/` unless they start with `common/`. eldy line numbers refer to `theme/eldy/style.css.php` and must be rechecked after each sync.
- Code:
  - `theme/dolibuntu/theme_vars.inc.php` holds the light values of eldy's PHP variables. It includes eldy's file first, then overrides it. Core code reads it, and so do the theme settings page defaults and Dolibuntu's CSS.
  - `theme/dolibuntu/style.css.php` (Dolibuntu section, after eldy) re-declares the `:root` variables for light and dark, and adds "Ubuntu Sans" to the font list.
- "computed" means that the SCSS functions were applied exactly. `lighten()`/`darken()` change HSL lightness, `mix()` blends linearly, and `transparentize()` composited over the view means `c·α + view·(1−α)`, rounded at the end. They were checked with a throw-away Python reimplementation against the values compiled in `references.md` (headerbar `#ebebeb`/`#222222`, borders `#cccccc`/`#131313`, link `#ba2501`/`#ff7e43`: identical). Accent values "optimised for white text" come from Yaru's `optimize-contrast()` (oklab, `common/sass-utils.scss`) as compiled in `references.md`; their WCAG contrast with white was rechecked (4.51 to 4.84).

## Design decisions

1. **A Dolibarr page is a GNOME application window:**
   - top menu bar = Yaru **headerbar**;
   - left menu = Yaru **sidebar** (`$bg_color`);
   - content area, cards and lists = Yaru **view** (`$base_color`, text `$text_color`);
   - menu and title text = window foreground `$fg_color`;
   - links = Yaru `$link_color`;
   - borders = `$borders_color` and the tree/column-view line colour.
2. **Accent = Ubuntu orange `#E95420`** (Yaru's default `$accent_bg_color`, `_palette.scss:25,40`; Ubuntu's default `accent-color = 'orange'`). When a colour carries white text (action buttons, badges), Dolibuntu uses Yaru's contrast-optimised accent "bg" value (≥ 4.5:1 against white, `common/accent-colors.scss.in:47,58-59`) instead of a raw palette colour that fails. For example, orange `#E95420` gives 3.65:1 with white and `$yellow #f99b11` gives 2.16:1.
3. **Top bar alternative not chosen:** GNOME Shell's dark top panel (`#131313` = `darken($jet,2%)`, `gnome-shell/src/gnome-shell-sass/_color-overrides.scss:38`). Dolibarr's top menu is the application's own header, not the desktop panel.
4. **Action buttons use the orange accent, not Yaru's suggested-action green.** With the orange accent, Yaru draws suggested-action buttons green (`_colors.scss:70`). Dolibarr uses `butAction` for almost every action button, so the accent fits better. Stage B keeps this: `butAction` and the main form buttons are Yaru coloured buttons in `--butactionbg`; the green (`#11a428`, 3.3:1 with white) would fail anyway.
5. **Checked rows use Yaru's rubberband fill** (`transparentize(darken($selected_bg_color,10%),0.8)`, `_common.scss:144-147`), not the text-selection colour `$selected_text_bg_color` (`rgba(233,84,32,.3)` light, `.8` dark, `_colors.scss:17`). Text and links keep their colours on a checked row, and the selection colour fails there:
   - light: `.3` gives links 4.28:1, the rubberband 4.67:1;
   - dark: `.8` gives links 1.92:1 and text 4.85:1, the rubberband 5.06:1 and 12.8:1.
   
   The rubberband is the fill Yaru uses for a selected area whose items keep their own colours.
6. **List header and filter row:** Yaru `$menu_selected_color` (`#ebebeb` / `#3c3c3c`, `_colors.scss:27`) instead of `$bg_color` (`#FAFAFA` / `#2c2c2c`) or the search-bar fill (`%darkbar`, `_common.scss:1423-1427`: `#ececec` / `#242424`). eldy's filter inputs have no visible border of their own and stand out only by their background, white / `#222222`. Contrast with the row behind them:

   | Header colour | light | dark |
   |---|---|---|
   | `$bg_color` | 1.04 | 1.17 |
   | `%darkbar` | – | 1.02 |
   | `$menu_selected_color` | 1.2 | 1.47 |

   eldy's own values (`#f2f2f4` / `#3b3c3e`) are close to this token.
7. **List header text is `$fg_color`, not Yaru's column-header colour.** That colour is `mix($fg_color,$base_color,50%)` = `#9e9e9e` (`_common.scss:1873`), only 2.68:1 on white, and eldy already lowers the opacity of list headers to 0.8.
8. **Page titles are `$fg_color`, as GNOME headings are.** eldy uses an accent colour (teal) for them. An orange-red title would look like a link.
9. **Respecting the user's theme settings:**
   - **Light:** a Dolibuntu value is printed only when the matching `THEME_ELDY_*` setting is not customised. Otherwise eldy's value and its readable text colour stay. The precedence is eldy's: the user's own value when the user enabled `THEME_ELDY_ENABLE_PERSONALIZED`, else the global setting; an empty value means eldy's default.
   - eldy seeds unset global settings in memory with its own defaults (`style.css.php:217-249`), so a setting equal to eldy's default counts as "not customised" and gets the Yaru value.
   - `THEME_ELDY_USE_HOVER` and `THEME_ELDY_USE_CHECKED` have special values (`1`, `0`, `255,255,255`). For them, Dolibuntu compares eldy's computed result with eldy's default.
   - Values from settings are never printed by Dolibuntu. Its own values are checked against a strict `r,g,b` or hex format before output.
   - **Dark:** eldy's dark block ignores the colour settings, and Dolibuntu's dark block does the same. It is printed under exactly eldy's condition: `THEME_DARKMODEENABLED` 1 → `@media (prefers-color-scheme: dark)`, 2 → `@media not print`, 0 → nothing.
   - Tested in the lab: a global `THEME_ELDY_TOPMENU_BACK1=200,0,0` gives a red top bar with eldy's white text; a personal value gives that value; personal mode without a value, or no setting at all, gives the Yaru headerbar.
10. **Font:** when `THEME_FONT_FAMILY` is not set, `"Ubuntu Sans"` is added before eldy's list (`arial,tahoma,verdana,helvetica`).
    - Ubuntu's UI font is `font-name = "Ubuntu Sans 11"` (ubuntu-settings, see `references.md` › Fonts).
    - eldy prints its list raw in about 35 rules, so Dolibuntu buffers eldy's output and completes the list where it appears, without copying eldy's selectors.
    - **No font file is shipped** (Ubuntu Font Licence; the rules forbid adding third-party assets without the user's approval). The font is used only when it is installed on the user's computer, as on Ubuntu; elsewhere eldy's fonts apply. This lab machine has no Ubuntu Sans, so screenshots show Liberation Sans/Arial.
    - When `THEME_FONT_FAMILY` is set, eldy's choice is left unchanged.

## CSS variables overridden (`:root`, light and dark)

"Setting" names the `THEME_ELDY_*` setting that, when customised, keeps eldy's light value (eldy variable compared in brackets).

| eldy CSS variable (PHP var) | Dolibarr UI area | Yaru token | Light | Dark | Yaru source | Setting |
|---|---|---|---|---|---|---|
| `--colorbackhmenu1` (`$colorbackhmenu1`) | top menu bar | headerbar fill | `#ebebeb` (235,235,235) = `darken($bg_color,6%)` | `#222222` = `lighten(darken($bg_color,10%),6%)` | `_common.scss:1537`, `_drawing.scss:365-377` (computed) | `TOPMENU_BACK1` |
| `--colortextbackhmenu` (derived by eldy) | top menu text and icons | `$fg_color` | `#3D3D3D` | `#F7F7F7` | `_colors.scss:12`, `_palette.scss:3,9` | `TOPMENU_BACK1` |
| `--colorbackvmenu1` | left menu | sidebar = `$bg_color` | `#FAFAFA` | `#2c2c2c` = `lighten($jet,8%)` | `_tweaks.scss:2-4`, `_colors.scss:6-7,11` | `VERMENU_BACK1` |
| `--colortextbackvmenu` (derived) | left menu text | `$fg_color` | `#3D3D3D` | `#F7F7F7` | `_colors.scss:12` | `VERMENU_BACK1` |
| `--colorbackmobilemenu` | left menu on phones | sidebar `$bg_color` | `#FAFAFA` | `#2c2c2c` | as above | – |
| `--colorbackbody` (`$colorbackbody`) | page background | view `$base_color` | `#ffffff` | `#272727` = `lighten($jet,6%)` | `_colors.scss:9` | `BACKBODY` |
| `--colorbacktabcard1` | card under tabs | `$base_color` | `#ffffff` | `#272727` | `_colors.scss:9` | `BACKTABCARD1` |
| `--colortextbacktab` (derived) | text on cards, active tab | `$text_color` | black | white | `_colors.scss:10` | `BACKTABCARD1` |
| `--colorbacklineimpair1/2`, `--colorbacklinepair1/2` | list rows | list = `$base_color` | `#ffffff` | `#272727` | `_common.scss:3319-3322` | `LINEIMPAIR1/2`, `LINEPAIR1/2` |
| `--colorbacklinepairhover` | hovered list row | `row.activatable:hover` = `transparentize($fg_color,0.95)` over the view | `#f5f5f5` (245,245,245) | `#313131` | `_common.scss:3350` (computed; its `if(variant == light, …)` lacks the `$`, so the 0.95 branch always applies) | `USE_HOVER` |
| `--colorbacklinepairchecked` | checked list rows (`.highlight`), edited lines | rubberband fill over the view | `#f3d9d0` (243,217,208) | `#462c23` | `_common.scss:144-147` (computed; decision 5) | `USE_CHECKED` |
| `--colorbacktitle1` | list header and filter row, box titles, jQuery UI highlight | `$menu_selected_color` | `#ebebeb` | `#3c3c3c` = `lighten($bg_color,6%)` | `_colors.scss:27` (decision 6) | `BACKTITLE1` |
| `--colorbacklinebreak` | group "break" rows in lists | window `$bg_color` | `#FAFAFA` | `#2c2c2c` | `_colors.scss:6-7,11` | `LINEBREAK` |
| `--colortopbordertitle1` | table and list lines, under the banner | tree/column-view lines `$_treeview_borders_color` | `#d6d6d6` = `mix($borders_color,$base_color,80%)` | `#515151` = `mix($fg_color,$base_color,20%)` | `_common.scss:1755` (computed) | `TOPBORDER_TITLE1` |
| `--colortexttitlenotab` | page titles, title pictos, ref ids | `$fg_color` | `#3D3D3D` | `#F7F7F7` | `_colors.scss:12` (decision 8) | `TEXTTITLENOTAB` |
| `--colortexttitle` | list header text | `$fg_color` | `#3D3D3D` | `#F7F7F7` | `_colors.scss:12` (decision 7) | `TEXTTITLE`, `BACKTITLE1` |
| `--colortexttitlelink` | sort links in list headers | `$fg_color` (GTK header buttons) | `#3D3D3D` | `#F7F7F7` | `_colors.scss:12` | `TEXTTITLELINK`, `BACKTITLE1` |
| `--colortext` | text of inputs and content | view `$text_color` | black | white | `_colors.scss:10` | `TEXT` |
| `--oddevencolor` | text of list rows | `$text_color` | black | white | `_colors.scss:10` | – |
| `--colortextlink`, `-h`, `-s`, `-l` | links | `$link_color` = `optimize-contrast($bg_color,$accent_bg_color,6 / 5.5)` | `#ba2501` (186,37,1) | `#ff7e43` | `_colors.scss:85-86` (compiled, `references.md`) | `TEXTLINK` |
| `--btncolortext` (`btn.inc.php`, from `$colortextlink`) | text of secondary buttons | `$link_color` | `#ba2501` | `#ff7e43` | as above | `TEXTLINK` |
| `--butactionbg` (`btn.inc.php`, `$butactionbg`) | action buttons (`butAction`) | orange accent bg optimised for white text | `#d6421d` (214,66,29), 4.51:1 | `#d13c1c` (dark target 4.8), 4.80:1 | `common/accent-colors.scss.in:47,58-59` (`references.md`) | `BTNACTION`, `TEXTBTNACTION` |
| `--textbutaction` | text of action buttons | `$accent_fg_color` | white | white | `_palette.scss:41` | `BTNACTION`, `TEXTBTNACTION` |
| `--inputbackgroundcolor` | inputs and selects | entry: `$base_color`; dark: `darken($base_color,2%)` ("entries drown on views") | `#ffffff` | `#222222` | `_drawing.scss:53-57`, `_tweaks.scss:6-13` | – |
| `--inputbordercolor` | input borders | `$borders_color` | `#cccccc` | `#131313` | `_colors.scss:18` | – |
| `--inputbackgroundcolordisabled` | disabled inputs | `$insensitive_bg_color` = `mix($bg_color,$base_color,60%)` | `#fcfcfc` | `#2a2a2a` | `_colors.scss:55` | – |
| `--inputcolordisabled` | disabled input text | `$insensitive_fg_color` = `mix($fg_color,$bg_color,50%)` | `#9c9c9c` | `#929292` | `_colors.scss:54` | – |
| `--colorboxstatsborder` | home statistics boxes | `$borders_color` | `#cccccc` | `#131313` | `_colors.scss:18` | – |
| `--dolgraphbg` | chart background | view `$base_color` | eldy's transparent kept | `#272727` | `_colors.scss:9` | – |
| `body, button { color }` (eldy dark block: `#bbb`) | default text in dark mode | `$text_color` | – (eldy sets none) | white | `_colors.scss:10` | – |

Contrast checks (WCAG):

| Pair | Light | Dark |
|---|---|---|
| `$fg_color` on the headerbar | 9.1 | 14.8 |
| `$fg_color` on the sidebar | 10.4 | 13.0 |
| links on the view | 6.3 | 5.9 |
| links on the headerbar | 5.2 | 6.3 |
| links on a hovered row | 5.7 | 5.1 |
| links on a checked row | 4.7 | 5.1 |
| title text on the list header | 9.1 | 11.1 |

## `theme_vars.inc.php` (read by core code)

Same light values as above for `$colorbackbody`, `$colorbackhmenu1`, `$colorbackvmenu1`, `$colortopbordertitle1`, `$colorbacktitle1`, `$colorbacktabcard1`, `$colorbacklineimpair1/2`, `$colorbacklinepair1/2`, `$colorbacklinepairhover`, `$colorbacklinepairchecked`, `$colorbacklinebreak`, `$colortexttitlenotab`, `$colortexttitle`, `$colortexttitlelink`, `$colortext`, `$colortextlink`, `$butactionbg`, `$textbutaction`. The theme settings page (`admin/ihm.php?mode=template`) shows these as defaults; checked in the lab (`ebebeb`, `fafafa`, `ffffff`, `3d3d3d`, `ba2501`, `f5f5f5`, `f3d9d0`, `d6421d`…).

Status and badge colours. Core code uses them for dashboard pie charts (`getThemeBadgeStatusColors()`); stage B prints the CSS badges from them (section "Components"). Unless stated, the badge carries white text and the value passes 4.5:1 against white.

| Variable | eldy | Dolibuntu | Yaru source |
|---|---|---|---|
| `$badgePrimary` | `#007bff` | `#d6421d` | orange accent bg optimised for white, `common/accent-colors.scss.in:6,47,58-59` |
| `$badgeSecondary`, `$badgeInfo` | `#aaaabb` | `#5D5D5D` (6.6:1) | `$slate`, `_palette.scss:4` (eldy uses one colour for both) |
| `$badgeSuccess` | `#55a580` | `#0e8420` (4.84:1) | `$green`, `_palette.scss:31` (`$success_color` `#109b26` gives 3.66:1) |
| `$badgeWarning` | `#bc9526` | `#a86800` (4.52:1) | yellow accent bg optimised for white, `accent-colors.scss.in:28,58-59` |
| `$badgeDanger` | `#994013` | `#c7162b` (5.87:1) | `$error_color = $red`, `_colors.scss:35`, `_palette.scss:22` |
| `$badgeDark` / `$badgeLight` | `#343a40` / `#f8f9fa` | `#3D3D3D` / `#F7F7F7` | `$inkstone` / `$porcelain`, `_palette.scss:3,9` |
| `$badgeStatus0` (draft), `5`, `6` | `#cbd3d3`, `#cad2d2` | `#CCCCCC` | `$silk`, `_palette.scss:10` (eldy prints grey text) |
| `$badgeStatus1`, `1b` (validated) | `#bc9526` | `#a86800` | as `$badgeWarning` |
| `$badgeStatus2` (approved) | `#9c9c26` | `#4b8501` | olive accent bg, `accent-colors.scss.in:12,58-59` |
| `$badgeStatus3` | `#bca52b` | `#f99b11` | `$warning_color = $yellow`, `_colors.scss:34` (outlined badge, eldy's own text colour) |
| `$badgeStatus4`, `4b`, `7` (ok) | `#25a580` | `#0e8420` | `$green` |
| `$badgeStatus8` (error), `10` | `#994013`, `#993013` | `#c7162b` | `$red` |
| `$badgeStatus9` | `#e7f0f0` | `#F7F7F7` | `$porcelain` (eldy prints grey text) |
| `$badgeStatus11` | `#15a540` | `#03875b` | viridian accent bg, `accent-colors.scss.in:14,58-59` |
| `$textSuccess` / `$textWarning` / `$textDanger` (text on the view) | `#28a745` / `#bc9526` / `#af4705` | `#0e8420` / `#a36600` / `#c7162b` | `$green`; yellow accent text colour optimised for `$bg_color` (`accent-colors.scss.in:47-49`); `$red` |
| `$theme_datacolor` (14 chart colours) | eldy palette | orange `#E95420`, blue `#0073E5`, viridian `#03875B`, yellow `#C88800`, purple `#7764D8`, red `#DA3450`, prussiangreen `#308280`, magenta `#B34CB3`, olive `#4B8501`, wartybrown `#B39169`, sage `#657B69`, bark `#787859`, `$aubergine #924D8B`, `$blue #19B6EE` | accent base colours `accent-colors.scss.in:6-30`, then `_palette.scss:15,34`. Charts carry no text on these colours. Replaced only when eldy did not switch to its colour-blind palettes (`MAIN_OPTIMIZEFORCOLORBLIND`) |

The colour-blind variants (`$colorblind_deuteranopes_*`) are eldy's, unchanged: there is no Yaru reason to change them.

## eldy variables deliberately kept

- `--colorbacktabactive` (`$colorbacktabactive`): declared by eldy but used by no CSS rule (grep).
- `--colortexttitlenotab2` (`.tertiary` text): Yaru has no matching token.
- `--colorbackgrey`, `--listetotal`, `--fieldrequiredcolor`, `--colorboxiconbg`, `--refidnocolor`, `--tableforfieldcolor`, `--amount*`, `--productline*`, `--infoboxmoduleenabledbgcolor`, `--tablevalidbgcolor`, `--colorblack/white/whitelight`, `--colorphone`: these are semantic or component colours with no direct Yaru token. Stage B left them (no Yaru component to map them to).
- `--tooltipbgcolor` / `--tooltipfontcolor`: set by stage B (section "Components", tooltips).
- `$fontsize`, `$toolTipBgColor`, `$toolTipFontColor`, `$theme_bordercolor`, `$theme_bgcolor`, `$theme_bgcoloronglet`: not colours of the look, or charts only.

## Components (stage B)

Code: `theme/dolibuntu/style.css.php`, after stage A's `:root` blocks. Yaru tokens that eldy has no variable for are declared once as `--dolibuntu-*` variables (light `:root`, then the same dark wrapper as stage A), so each rule is written once for both variants. All values are constants of the file; nothing from a setting is printed. Yaru paths are relative to `dev/yaru/gtk/src/default/gtk-4.0/`; "computed" as above.

| Component (eldy selectors) | Yaru source | Values (light / dark) |
|---|---|---|
| Status badges `.badge-statusX`, `.font-statusX` (eldy `badges.inc.php`) | colours of `theme_vars.inc.php` (table above) | Printed again from Dolibuntu's `$badgeStatusX`, with eldy's structure (border-only statuses `0`, `1b`, `3`, `4b`, `5`, `7`, `10`). Text: white on filled colours; border-only text = `--dolibuntu-text-*` (warning `#a36600` / `#cc8b00`, success `#0e8420` / `#39ab76`, grey `$slate #5D5D5D` / `$silk #CCCCCC`); status 6 `$inkstone` on `$silk`, status 9 `$slate` on `$porcelain`. `.font-statusX` in dark: the dark text colours. eldy's colour-blind rules (`body[class*="colorblind-"] …`) are more specific and still win (checked in the lab). Focus box-shadow removed (focus ring instead) |
| `.badge-primary…dark`, `.tabs .badge`, `.liste_titre .badge`, `.amountbadge` | `theme_vars.inc.php` | background = Dolibuntu's `$badgeX`; hover darkened by eldy's own `colorDarker(…, 10)` |
| `.text-success/warning/danger`, `.pictowarning`, `.pictoerror` | `$green`, yellow accent text, `$red`; dark: viridian / yellow / red accent text colours optimised for the dark `$bg_color` (`common/accent-colors.scss.in:47-49`, `references.md`; viridian is the green accent nearest to `$green`) | `#0e8420` `#a36600` `#c7162b` / `#39ab76` `#cc8b00` `#ff6276` (5.16:1 on the dark view; the light ones give 2.5-3.2:1 there) |
| Links `a:visited` | `$link_visited_color` = `darken($link_color,10%)`, `_colors.scss:87-88` | `#871b01` light only, and only when `THEME_ELDY_TEXTLINK` is not customised. Dark keeps `$link_color`: Yaru's `#f96228` gives 4.2:1 on hovered and checked rows |
| Focus ring (`:focus-visible` on links, buttons, fields; `:focus` on entries and select2, as `focus-within`) | `focus-ring()` `_drawing.scss:12-25`, `$focus_border_color` `_colors.scss:79`; coloured buttons `$alt_focus_border_color` `:80`, `_common.scss:748` | `outline: 2px solid rgba(239,134,97,.7); outline-offset: -2px`; coloured buttons `rgba(255,255,255,.8)` / `.3` |
| Check boxes and radios | `$checkradio_bg_color`, `_colors.scss:74` | `accent-color: #eb6637` / `#E95420`; dark also `color-scheme: dark` on `:root` (native unchecked boxes and `<select>` lists drawn dark) |
| Headerbar `#id-top` | `border-bottom 1px $alt_borders_color`, `_common.scss:1529-1534` | inset line `#bdbdbd` / `#000000` (box-shadow, so the top-menu height used by eldy's sticky offsets is unchanged); eldy's dark `.side-nav-vert` `#888` line removed |
| Selected top-menu entry `li.tmenusel::after` (eldy: white triangle), hover `li.tmenu:hover::after` | notebook tab `:checked`/`:hover` `inset 0 -3px`, `_common.scss:2177-2180`; same as `menubar > item:selected` `:2125-2135` | 3px line, `$selected_bg_color #E95420`; hover `$borders_color` |
| Left menu `.side-nav`, block separators, entries | `.sidebar` border `_common.scss:3738-3752`; `separator` `lighten($borders_color,5%)` `:3309-3313`; `.navigation-sidebar > row:hover` `:3805-3820` | border `#cccccc` / `#131313`, no shadow; separators `#d9d9d9` / `#202020`; hovered entry `#dedede` / `#484848`, radius 8px |
| List and card lines (eldy `#f0f0f0`, `#E0E0E0`) | tree/column-view lines, `_common.scss:1755` | `var(--colortopbordertitle1)` (stage A token, respects `THEME_ELDY_TOPBORDER_TITLE1`) |
| `hr`, `fieldset` | `separator`; `$borders_color` | `#d9d9d9` / `#202020`; `#cccccc` / `#131313` |
| Placeholders (eldy `#ccc`) | `.dim-label` opacity 0.55, `_common.scss:225-228,341-344` | `rgba(0,0,0,.55)` (4.7:1) / `rgba(255,255,255,.55)` (5.8:1 on the entry) |
| Entries: inputs, selects, textareas, select2 | entry `_common.scss:319-331`, `_drawing.scss:53-57` | border 1px `--inputbordercolor` on every side, radius 6px, focus = ring (border unchanged). Only when `THEME_SHOW_BORDER_ON_INPUT` is on (default on since Dolibarr 25, `conf.class.php:1001-1002`); off = eldy's underlined fields (checked). eldy's heights and paddings kept (dense list filters; Yaru's 32px would grow every filter row). eldy's focus rule has an id in its `:not()`: Dolibuntu outranks it with `:is(*, #dolibuntu#dolibuntu)` |
| select2 list | popover `$menu_color` + modelbutton `:selected` `_common.scss:2101-2110` | list `#fafafa` / `#1d1d1d`, border `$borders_color`; highlighted option `$menu_selected_color` with `$text_color` (eldy: top-menu colour) |
| Buttons (shape): `.butAction*`, `.button`, `.buttonCancel`, `.buttonDelete` | `button` `_common.scss:536-544`, text-button `:623-626`, `$button_transition` `:5,10` | `min-height` 34px (24 + 2×4 + 2×1), padding 4px 16px, line-height 24px, border 1px, radius 6px, no shadow, labels neither bold nor upper case. eldy's small buttons (`.valuefield`, `.refidno`, `th`, `.smallpaddingimp`, `.buttongen`) keep their height |
| Normal buttons `.button`, `.button-cancel`, user-menu footer buttons | `button()` with `$c = lighten($bg_color,2%)`, `_drawing.scss:113-161` | `#ffffff` / `#3c3c3c`, hover `#fafafa` / `#414141`, active `#dbdbdb` / `#1b1b1b`, border `$borders_color`, text `$fg_color` (≥ 7.8:1); eldy's `--butactioncancelbg` mapped to it |
| Action buttons `.butAction`, `#mainbody input.button` (not cancel) | coloured `button(normal/hover/active, $c, white)` | `$c` = `--butactionbg` (stage A accent, or `THEME_ELDY_BTNACTION`), text `--textbutaction`; border `darken($c,20%)`, hover `darken($c,2%)` + border `darken($c,15%)`, active `darken($c,14%)` / `darken($c,9%)`, written as CSS relative colours `hsl(from var(--butactionbg) h s calc(l - N))` (checked in the lab: same values as SCSS). Deviations: `$c` drawn as is (Yaru's `lighten($c,2%)` gives 4.2:1) and the light hover rule in dark too (Yaru's `lighten($c,6%)` gives 4.0:1). Hover 4.86 / 5.18:1 |
| Delete / danger buttons `.butActionDelete`, `.buttonDelete`, `.butActionDanger` (also "merge") | destructive-action `_common.scss:744-760`, `$destructive_color` `_colors.scss:37` | `#d0172d` / `#ab1325`, hover `#be1529` / `#b51427`, active `#870f1d` / `#700c18`, border `#6b0c17` / `#3d070d` (hover `#820e1c` / `#540912`), white text (≥ 5.5:1); eldy's `--butactiondeletebg` mapped to it |
| Refused buttons `.butActionRefused` | insensitive `button()` `_drawing.scss:163-170` | `$insensitive_bg_color`, `$insensitive_fg_color` (stage A's `--inputbackgroundcolordisabled`, `--inputcolordisabled`), border `$borders_color`, no opacity (disabled: no contrast requirement) |
| Title buttons `.btnTitle` (view modes) | button border and radius | selected/hovered border `$borders_color`, radius 6px |
| Tabs `div.tabactive`, `div.tabunactive`, `a.tab` | notebook tabs `_common.scss:2161-2180,2284-2320` | text `$fg_color` for every tab (eldy: link colour); checked tab 3px `$selected_bg_color` line (eldy: top-menu colour, invisible on the light headerbar); hovered tab 3px `$borders_color` line. The notebook header fill `$dark_fill` is not painted (Dolibarr's tab bar sits on the view) |
| Top-menu dropdowns `.dropdown-menu`, `.dropdown-search/bookmark/quickadd`, user menu | `popover.background > contents` `_common.scss:1949-1972`, separator `:1978-1979`, `popover.menu modelbutton` `:2101-2110` | background `$menu_color` `#fafafa` / `#1d1d1d`, border `rgba(0,0,0,.23)` / `.75`, shadow `0 1px 2px rgba(0,0,0,.3)`, radius `$popover_radius` 15px; items radius 8px, hover `$menu_selected_color` with `$text_color` (eldy: PHP top-menu blue); user-menu header/footer transparent (eldy: hard-coded `#f9f9f9`/black, also in dark), separators `mix($bg_color,$borders_color,30%)` `#dadada` / `#1a1a1a`; menu links `--colortextlink` (eldy: its PHP link colour) |
| jQuery UI `.ui-state-active` (date picker day, autocomplete item, active button) | `%selected_items` `_common.scss:4302-4310` | accent bg optimised for white text `#d6421d` / `#d13c1c` with white (4.5 / 4.8:1; `#E95420` gives 3.6:1) |
| `.liste_titre2` | headerbar | text `--colortextbackhmenu` (eldy: white on the top-menu colour) |
| Tooltips `div.ui-tooltip.mytooltip` | `tooltip` `_common.scss:4009-4024` | eldy's `--tooltipbgcolor: rgba(0,0,0,.8)`, `--tooltipfontcolor: #ffffff` (forced over eldy's `.ui-widget-content` text colour), border `rgba(255,255,255,.1)`, radius `$window_radius` 15px, no shadow; links `#ff7e43` (Yaru dark link: 5.0:1 on the tooltip over a white page). eldy's 20px padding kept (Dolibarr tooltips are cards, not one-line labels) |
| Info boxes `.info-box` (home) | `frame` border `_common.scss:3250-3252` | ring `0 0 0 1px $borders_color` instead of eldy's drop shadow (no size change); eldy's radius kept |
| Scrollbars (`:root scrollbar-color`) | `$scrollbar_slider_color`, `$scrollbar_bg_color` `_colors.scss:29-30` | `#898989` on `#d4d4d4` / `#a6a6a6` on `#2a2a2a` |

Contrast of the text Dolibuntu changes (WCAG, checked with a script): all ≥ 4.5:1 (lowest: action buttons and the orange/yellow/olive/viridian badges at 4.51-4.54:1, placeholders 4.74:1).

Decisions taken in stage B, for the user to review:
- Buttons lose eldy's upper case and bold (Yaru labels have neither).
- Every tab label is `$fg_color`, the active one marked only by the accent line.
- Tooltips follow Yaru (translucent black, white text): the page shows faintly through them, as in GNOME.
- The entry border follows `THEME_SHOW_BORDER_ON_INPUT`, the Dolibarr setting for it.
- The colours of top-menu-like places (select2, dropdown items, tabs, jQuery UI) follow Yaru, even when `THEME_ELDY_TOPMENU_BACK1` is customised: that setting colours the top menu only.

## Not styled (left to eldy) and remaining work

- **Login page background:** an inline style built by core `core/tpl/login.tpl.php:232-279` from its own `'60,70,100'` (or `THEME_ELDY_TOPMENU_BACK1`), with the white version text above it. Changing it needs several rules (background, text above the box) and must respect `MAIN_LOGIN_BACKGROUND*` / `ADD_UNSPLASH_LOGIN_BACKGROUND`: not done. The login box itself already gets the stage A/B colours, entries and button.
- **Sidebar selected row:** Dolibarr marks no selected left-menu entry (`core/menus/standard/eldy.lib.php`), so only the hover row is styled.
- `a.pictosubstatus:hover` and `.helppresentcircle` keep eldy's rules (the first now gives a light `#ebebeb` hover, the second already uses the headerbar text colour).
- Components with no Yaru counterpart keep eldy's look: third-party nature badges (`.customer-back`, `.prospect-back`…), module switches (`fa-toggle`), `.integrated-radio` toggles, statistics boxes, kanban cards, calendar (agenda) grids, `span.badgeneutral`, `.badge-thirdpartytype`, CKEditor/TinyMCE, other hard-coded greys listed by `grep 'solid #[a-f0-9]{3,6}'` in eldy (about 60, mostly in rarely seen pages).
- eldy still branches in PHP on its own `$colorbackhmenu1` (`style.css.php:3700`, `:4896`); Dolibuntu's rules override what those branches print.
- Not checked in the lab yet: RTL languages, `MAIN_OPTIMIZEFORTEXTBROWSER`, jmobile, the agenda, POS (`takepos`), public pages.
