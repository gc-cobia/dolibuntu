# Dolibuntu – mapping of eldy's colours and components to libadwaita

How Dolibuntu replaces eldy's look with the look of GNOME applications (libadwaita), with Ubuntu's orange accent. Decided by the user: libadwaita style, Ubuntu orange accent, overlay on eldy pushed beyond colours (shapes and sizes).

- Sources: libadwaita **1.10.0** (`dev/libadwaita/src/stylesheet/`, paths below are relative to it), Yaru **27.04.0** for the accent (`dev/yaru/`), Dolibarr develop @ b388828 (`dev/dolibarr/htdocs/`).
- Code: `theme/dolibuntu/theme_vars.inc.php` (light colours of eldy's PHP variables, chart and badge colours) and `theme/dolibuntu/style.css.php` (CSS variables light and dark, `--dolibuntu-*` tokens, component rules). Every value has its source in a comment next to it.
- "resolved": libadwaita draws many colours translucent (`RGB(0 0 6 / 80%)` text, `color-mix(currentColor N%)` fills). Where Dolibarr needs an opaque `r,g,b` value (eldy's variables, PHP), the colour is composited over the surface it is drawn on. Where a rule can stay translucent, it is written as in libadwaita (`color-mix(in srgb, currentColor 10%, transparent)`), so it follows the colour of the element in both variants.
- "computed": a libadwaita formula applied exactly, e.g. `accent_color = oklab(from accent_bg_color min(l, 0.5) a b)` (light) / `max(l, 0.85)` (dark), `_colors.scss:25,88`. Computed with a throw-away Python script (sRGB ↔ OKLab, channels clipped to the sRGB gamut).
- Browser requirement: `color-mix()`, `hsl(from …)` (relative colours) and `:is()`; all current browsers have them.

## Surfaces and colours

| Dolibarr area (eldy variable) | libadwaita | Light | Dark |
|---|---|---|---|
| Page (`--colorbackbody`, `--colorbacklinebreak`) | `window_bg_color` | `#fafafb` | `#222226` |
| Top menu (`--colorbackhmenu1`, text `--colortextbackhmenu`) | header bar `headerbar_bg_color` / `headerbar_fg_color` | `#ffffff` / `#333338` (resolved) | `#2e2e32` / white |
| Left menu (`--colorbackvmenu1`, `--colortextbackvmenu`, `--colorbackmobilemenu`) | sidebar `sidebar_bg_color` / `sidebar_fg_color` | `#ebebed` / `#2f2f34` (resolved) | `#2e2e32` / white |
| Tab content, list rows, list headers (`--colorbacktabcard1`, `--colorbackline*`, `--colorbacktitle1`) | card `card_bg_color`; the column view header has no fill of its own | `#ffffff` | `RGB(255 255 255 / 8%)` over the window = `#343437` (resolved) |
| Row separators (`--colortopbordertitle1`) | boxed list row border `card_shade_color` (`widgets/_lists.scss:346`) | `#ededee` (resolved) | `#212125` (resolved) |
| Row hover (`--colorbacklinepairhover`) | boxed list row hover `color-mix(currentColor 3%)` (`widgets/_lists.scss:353-355`) | `#f9f9f9` | `#3a3a3d` |
| Checked rows (`--colorbacklinepairchecked`) | `$view_selected_color` = `color-mix(accent_bg 25%)` (`_colors.scss:276`) | `#fad4c7` | `#613c31` |
| Text, titles (`--colortext`, `--colortexttitle*`) | `window_fg_color` / `card_fg_color` `RGB(0 0 6 / 80%)` | `#333338` on the card, `#323237` on the window (resolved) | white |
| Links (`--colortextlink`) | `$link_color` = `accent_color`, computed from `#E95420`; visited `color-mix(accent_color 80%, fg)`; hover `HSL(from link h s*1.1 l*1.1)`, dark only | `#b71f00` (6.5:1 on white, 4.77:1 on checked rows) | `#ff9a6a` (6.0:1 on the dark card, 4.59:1 on checked rows), hover `#ffb28e` |
| Entries (`--inputbackgroundcolor`, `--inputbordercolor`) | entry fill `color-mix(currentColor 10%)`, no border (`widgets/_entries.scss:4-10`) | `#ebebeb` | `#48484b` |
| Disabled entries | `filter: Opacity(--disabled-opacity 50%)` | `#f5f5f5`, text `#939395` | `#3e3e41`, text `#9e9ea0` |
| Statistics box borders (`--colorboxstatsborder`) | `$border_color` `color-mix(currentColor 15%)` | `#e0e0e1` | `#525255` |
| Popovers, dialogs | `popover_bg_color`, `dialog_bg_color` | `#ffffff`, `#fafafb` | `#36363a` |

User settings: every eldy variable above that has a `THEME_ELDY_*` setting keeps eldy's value when the admin or the user customised it (same precedence as eldy), as before.

## Accent

- Indicators without text on them (check boxes, text selection, the base of the focus ring and of the links): Ubuntu orange `#E95420` (Yaru `common/accent-colors.scss.in:6`), used as libadwaita's `accent_bg_color`. libadwaita's own orange `#ed5b00` is not used.
- Fills that carry white text (suggested-action buttons, primary badge, selected date in the date picker): Yaru's orange optimised for white text, `#d6421d` light / `#d13c1c` dark (`accent-colors.scss.in:57-59`), because white on `#E95420` is 3.65:1.
- Text and links: `accent_color` computed from `#E95420` (see the table).

## Components

| Component (eldy selectors) | libadwaita source | What Dolibuntu does |
|---|---|---|
| Top menu `#id-top`, `li.tmenu` | header bar `widgets/_header-bar.scss:1-23`, flat buttons `widgets/_buttons.scss:233-260` | bottom line `inset 0 -1px headerbar_shade_color`; each entry is a flat button drawn by `li::after` inset 6px/7px (header bar padding), radius 9px, hover `color-mix(currentColor 7%)`, selected 10%, selected hover 13%; eldy's triangle removed. Height 47px (`min-height`, padding 6px 7px 7px, `:2,20-22`; eldy 52px): picto line 17px (eldy 28px), login block 47px, and eldy's offsets computed from its height (`.liste_titre.sticky`, `.side-nav`, `#id-right`, jnotify under the menu) reset to 47px under eldy's same conditions. Not with the text-only top menu (`THEME_TOPMENU_DISABLE_IMAGE`): eldy's 34px bar kept |
| Left menu `.side-nav`, `div.menu_titre`, `div.menu_contenu` | `.sidebar-pane` `widgets/_sidebars.scss:1-29`, navigation sidebar rows `:126-127,189-194` | end line `inset -1px 0 sidebar_border_color`; block borders removed; rows min-height 36px (eldy 29px), text line centred, radius 9px, margin 0 6px 2px, hover 7%, active 16%; block titles bold (`.heading`) |
| Cards `div.tabBar`, `.info-box`, `div.boxstats`, list tables outside tabs, `div.liste_titre_bydiv` | `.card` `widgets/_misc.scss:201-208`, boxed list `widgets/_lists.scss:520-554` | card background, radius 12px, card shadow. The card is drawn on the table itself, so it ends with the last row (eldy's table wrapper keeps its 392px `min-height`, which leaves room for the column selector). The filter bar above a list is the top of the card. The wrappers get 8px of padding (with the same negative margin) so that their horizontal scrolling does not clip the shadow |
| Column titles `tr.liste_titre` | column view header `widgets/_column-view.scss:11-30`, `.caption-heading` | bold (also the sortable links, over eldy's `th a { font-weight: normal !important }`); bottom line = row separator |
| Tabs `div.tab.tabactive/tabunactive`, `a.tab` | view switcher `widgets/_view-switcher.scss:1-27` (flat toggle buttons) | no underline; radius 9px, padding 8px 12px, bold, window text colour; active tab filled 10% (hover 13%), other tabs hover 7% |
| Entries: inputs, selects, textareas, select2 | entry `widgets/_entries.scss:3-17` | fill `--inputbackgroundcolor`, border in the fill colour, radius 9px; in cards, forms and list filter rows min-height 34px (eldy 28px in filter rows) and padding 0 9px; select2 combos 34px everywhere (eldy 28px); focus ring below. Only when `THEME_SHOW_BORDER_ON_INPUT` is on (Dolibarr 25 default), as before |
| Focus ring | `focus-ring()` `_drawing.scss:12-25`, `$focus_border_color` `_colors.scss:307` | outline 2px `color-mix(accent_color 50%)`, offset -2px |
| Check boxes, radios | `widgets/_checks.scss:52-55` | native controls with `accent-color` `#E95420` (libadwaita's check mark is an image asset, not reused) |
| Placeholders | `.dimmed` `--dim-opacity` 55% | `color-mix(currentColor 70%)`: 55% gives 3.1:1 / 4.1:1 on the entry fill; 70% is the smallest whole percentage giving 4.5:1 on the light fill (4.52:1; dark 5.45:1) |
| Buttons (shape) | `widgets/_buttons.scss:17-60,69-72` | min-height 34px (24 + 2 × 5), padding 5px 17px, radius 9px, bold, no border, no upper case, transition 200ms |
| Normal buttons: card actions `.butAction`, cancel | raised button: fill `color-mix(currentColor 10%)`, hover 15%, active 30% | grey buttons with the window text colour. When `THEME_ELDY_BTNACTION` or `THEME_ELDY_TEXTBTNACTION` is customised, `.butAction` keeps eldy's look (checked in the lab) |
| Suggested action: form submit buttons (`input.button` except cancel) | `.suggested-action` `widgets/_buttons.scss:155-178,220-227` | `--butactionbg` (accent fill for white text) with white text; hover `RGB(0 0 6 / 10%)` over it (libadwaita lightens with `color-mix(currentColor 10%)`: 3.9:1 / 4.2:1), active `RGB(0 0 6 / 20%)`; white text 5.4:1 or more when hovered or pressed |
| Destructive: `.butActionDelete`, `.buttonDelete`, `.butActionDanger` | `.destructive-action` `widgets/_buttons.scss:10-12,183-196`; `destructive_bg_color` / `destructive_fg_color` `_colors.scss:12-13,83` | libadwaita's tinted style (red text on `color-mix(currentColor 15/20/35%)`) gives 3.0 to 4.8:1: drawn as an opaque button in the destructive pair, `$red_3` `#e01b24` / `$red_4` `#c01c28` with white text, hover and active as the suggested action; white text 4.83:1 or more |
| Refused action `.butActionRefused` | disabled button `filter: Opacity(50%)` | normal button at 50% opacity |
| Title buttons (view modes, new), pagination | flat buttons | radius 9px, hover 7%, selected 10% of the text colour (eldy colours them with the link colour) |
| Popovers: top-menu dropdowns, user/bookmark menus, select2 lists, jQuery UI menus | `popover` `widgets/_popovers.scss:10-20`, `modelbutton` `widgets/_menus.scss:134-144` | popover background, radius 15px, popover shadow, padding 8px (select2, jQuery UI); items radius 9px, hover/selected 10% |
| Dialogs `.ui-dialog` | AdwDialog sheet `widgets/_dialogs.scss:71-83` | dialog background, radius 15px, sheet shadow, dark outline `RGB(255 255 255 / 7%)`; content and button area on the dialog surface; buttons = normal buttons; overlay = dimming `shade_color` × 2 (`RGB(0 0 6 / 14%)` / `50%`) |
| Tooltips | `tooltip` `widgets/_tooltip.scss:1-17` | `RGB(0 0 6 / 80%)`, white text, border `RGB(255 255 255 / 10%)`, padding 6px 10px, radius 9px; links `#ff9a6a` |
| Scrollbars | `widgets/_scrolling.scss:6-19` | `scrollbar-color: color-mix(currentColor 20%) transparent` |
| Text selection | `_common.scss:63-70` | `color-mix(accent_bg 30%)` |
| Badges and statuses | no libadwaita widget: libadwaita colours (table below) | as eldy's structure (filled or border-only) |
| Chart colours `$theme_datacolor` | accent list `_colors.scss:156-164`, palette `_palette.scss` | Ubuntu orange, then blue, green, yellow, purple, teal, red, pink, slate, then `$brown_3`, `$blue_5`, `$green_5`, `$purple_2`, `$dark_1` |

### Badge and status colours

| eldy | Meaning | Colour | Text | Contrast |
|---|---|---|---|---|
| primary | | `#d6421d` (accent fill) | white | 4.51 |
| secondary, info | | `$dark_2` `#5e5c64` | white | 6.58 |
| success, status 4 | ok | `success_color` `#007c3d` (`success_bg_color` `$green_4` gives 2.3:1 with white) | white | 5.32 |
| warning, status 1 | validated | `warning_bg_color` `$yellow_5` `#e5a50a` | `warning_fg_color` `RGB(0 0 0 / 80%)` | 7.27 |
| danger, status 8 | error | `destructive_bg_color` `$red_3` `#e01b24` | white | 4.83 |
| dark / light | | `$dark_3` `#3d3846` / `$light_2` `#f6f5f4` | white / window text | 11.3 / 11.9 |
| status 2 | approved | `$green_5` `#26a269` | window text | 5.24 |
| status 6, 9 | | `$light_3` `#deddda`, `$light_2` | window text | 10.2, 11.9 |
| status 11 | | `--accent-teal` `#2190a4` | window text | 4.61 |
| border-only 0, 5 / 1b, 3 / 4b, 7 / 10 | | border `$light_4` / `#e5a50a` / `#007c3d` / `#e01b24` | `$dark_2` / `warning_color` `#905400` / `success_color` / `error_color` `#c30000` (dark: dimmed text, `#ffc252`, `#78e9ab`, `#ff938c`) | ≥ 5.0 |

The colour picks for statuses without a libadwaita meaning (2, 6, 9, 11, the greys) are Dolibuntu's choice among libadwaita colours: to review.

## Deviations from libadwaita and points to review

1. **Contrast: every text Dolibuntu sets is at least 4.5:1**, in all states. Four libadwaita values fell below and were changed (decided by the user):
   - suggested-action hover: darkened with `RGB(0 0 6 / 10%)` instead of lightened (libadwaita: 3.94:1 light, 4.15:1 dark);
   - destructive buttons: opaque red with white text instead of red text on a red tint (libadwaita: 3.0 to 4.8:1);
   - placeholders: 70% of the text colour instead of 55% (libadwaita: 3.13:1 light, 4.06:1 dark);
   - link hover: libadwaita's lighter hover colour in the dark variant only (light: `#c92200`, 4.12:1 on checked rows; hovered links keep the link colour).
   Disabled controls (refused actions, disabled entries, 50% opacity) are left to libadwaita: WCAG does not require contrast for inactive controls.
2. **Card actions are normal buttons, form submit buttons are the suggested action.** GNOME applications show one suggested action at most; eldy colours every card action.
3. **Links are not underlined** (libadwaita underlines them): Dolibarr's lists and cards are full of links.
4. **Column titles keep the full text colour** (libadwaita: 40% of it, 2.5:1).
5. **Sizes kept from eldy**: the text-only top menu (34px bar); small titles `div.titre.small` (1em). Page titles `div.titre` are `.title-4` (`widgets/_labels.scss:50-53`): bold, 118% (eldy 1.1em).
6. **Accent fill for white text** is Yaru's optimised orange, not `#E95420` (see Accent).
7. The dark card is opaque (`#343437`), not translucent, so that cards inside cards do not get lighter.

## Not styled (left to eldy) and not checked

- Login page background (inline style built by core `core/tpl/login.tpl.php`), with `MAIN_LOGIN_BACKGROUND*`.
- Dolibarr marks no selected left-menu entry, so the sidebar has hover rows only.
- Components without a libadwaita counterpart keep eldy's look: third-party nature badges, module switches, kanban cards, agenda grids, CKEditor/TinyMCE, about 60 hard-coded greys in rarely seen pages.
- Not checked in the lab: RTL languages, `MAIN_OPTIMIZEFORTEXTBROWSER`, jmobile, the agenda, TakePOS, public pages, `THEME_SHOW_BORDER_ON_INPUT` off.
