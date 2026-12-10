<?php
/*
 * Dolibuntu dolibarr module
 * @file       theme/dolibuntu/theme_vars.inc.php
 * @license    GPLv3
 *
 * Colour variables of the Dolibuntu theme read by Dolibarr's core code (charts, dashboards, status pie charts, default
 * values shown on the theme settings page), found through dol_getThemeFilePath() since Dolibarr 25. It is also the
 * source of the light colours that style.css.php prints into CSS.
 * Included several times per page, sometimes inside a function: keep it to variable assignments.
 *
 * eldy's file is included first (it defines every variable, including the colour-blind variants kept unchanged), then
 * the colours below replace eldy's with libadwaita's light ones (libadwaita 1.10.0), with Ubuntu's orange accent from
 * Yaru (27.04.0). Format 'r,g,b' as in eldy. Sources are relative to dev/libadwaita/src/stylesheet/ unless they start
 * with "Yaru"; "resolved" = a translucent libadwaita colour composited over the background it is drawn on, "computed" =
 * a libadwaita formula applied exactly: see .agents/skills/dolibuntu/adwaita-mapping.md.
 */

include DOL_DOCUMENT_ROOT.'/theme/eldy/theme_vars.inc.php';

// Chart palette: Ubuntu's orange accent, then libadwaita's accent colours (_colors.scss:156-164, its own orange left
// out: too close to Ubuntu's), then palette colours (_palette.scss). eldy's colour-blind palettes
// (MAIN_OPTIMIZEFORCOLORBLIND, set by eldy's file outside the stylesheet) are kept.
if (defined('ISLOADEDBYSTEELSHEET') || !getDolGlobalString('MAIN_OPTIMIZEFORCOLORBLIND')) {
	$theme_datacolor = array(
		array(233, 84, 32),		// #E95420 Ubuntu orange, Yaru common/accent-colors.scss.in:6
		array(53, 132, 228),	// #3584e4 --accent-blue
		array(58, 148, 74),		// #3a944a --accent-green
		array(200, 136, 0),		// #c88800 --accent-yellow
		array(145, 65, 172),	// #9141ac --accent-purple
		array(33, 144, 164),	// #2190a4 --accent-teal
		array(230, 45, 66),		// #e62d42 --accent-red
		array(213, 97, 153),	// #d56199 --accent-pink
		array(111, 131, 150),	// #6f8396 --accent-slate
		array(152, 106, 68),	// #986a44 $brown_3
		array(26, 95, 180),		// #1a5fb4 $blue_5
		array(38, 162, 105),	// #26a269 $green_5
		array(192, 97, 203),	// #c061cb $purple_2
		array(119, 118, 123)	// #77767b $dark_1
	);
}

// Colors
$colorbackbody = '250,250,251';				// window_bg_color #fafafb, _colors.scss:32
$colorbackhmenu1 = '255,255,255';			// headerbar_bg_color #ffffff, _colors.scss:40
$colorbackvmenu1 = '235,235,237';			// sidebar_bg_color #ebebed, _colors.scss:48
$colortopbordertitle1 = '237,237,238';		// boxed list row separator card_shade_color RGB(0 0 6 / 7%) on the card, _lists.scss:346, _colors.scss:63 (resolved #ededee)
$colorbacktitle1 = '255,255,255';			// column view header: no fill of its own, on the card card_bg_color #ffffff, _column-view.scss:11-17
$colorbacktabcard1 = '255,255,255';			// card_bg_color #ffffff, _colors.scss:61
$colorbacklineimpair1 = '255,255,255';		// boxed list rows on the card, card_bg_color #ffffff
$colorbacklineimpair2 = '255,255,255';		// idem
$colorbacklinepair1 = '255,255,255';		// idem
$colorbacklinepair2 = '255,255,255';		// idem
$colorbacklinepairhover = '249,249,249';	// boxed list row hover color-mix(currentColor 3%) on the card, _lists.scss:353-355 (resolved #f9f9f9)
$colorbacklinepairchecked = '250,212,199';	// $view_selected_color color-mix(accent_bg 25%) on the card, _colors.scss:276 (resolved #fad4c7)
$colorbacklinebreak = '250,250,251';		// window_bg_color #fafafb
$colortexttitlenotab = '50,50,55';			// window_fg_color RGB(0 0 6 / 80%) on the window, _colors.scss:33 (resolved #323237)
$colortexttitle = '51,51,56';				// card_fg_color RGB(0 0 6 / 80%) on the card, _colors.scss:62 (resolved #333338)
$colortexttitlelink = '51,51,56';			// idem
$colortext = '51,51,56';					// view/card fg RGB(0 0 6 / 80%) on the card (resolved #333338)
$colortextlink = '183,31,0';				// $link_color = accent_color = oklab(from #E95420 min(l, 0.5) a b), _colors.scss:25,265 (computed #b71f00)
$butactionbg = '214,66,29';					// suggested-action accent_bg_color: Yaru's orange optimised for white text #d6421d, Yaru common/accent-colors.scss.in:57-59
$textbutaction = '255,255,255';				// accent_fg_color white, Yaru common/accent-colors.scss.in:55

// text color (text on the card): libadwaita standalone colours, oklab(from X_bg_color min(l, 0.5) a b), _colors.scss:25-29
$textSuccess = '#007c3d';	// success_color from success_bg_color $green_4 (computed, 5.3:1 on white)
$textWarning = '#905400';	// warning_color from warning_bg_color $yellow_5 (computed, 6.1:1)
$textDanger = '#c30000';	// error_color from error_bg_color $red_3 (computed, 6.3:1)

// Badges colors (white text unless stated): at least 4.5:1 with their text
$badgePrimary = '#d6421d';		// accent_bg_color, as $butactionbg
$badgeSecondary = '#5e5c64';	// $dark_2, _palette.scss:42 (6.6:1)
$badgeInfo = '#5e5c64';			// $dark_2 (eldy uses the same colour for secondary and info)
$badgeSuccess = '#007c3d';		// success_color (success_bg_color $green_4 gives 2.3:1 with white)
$badgeWarning = '#e5a50a';		// warning_bg_color $yellow_5 with warning_fg_color RGB(0 0 0 / 80%), _colors.scss:19-20 (7.3:1)
$badgeDanger = '#e01b24';		// destructive_bg_color / error_bg_color $red_3 with white, _colors.scss:12-13,22-23 (4.8:1)
$badgeDark = '#3d3846';			// $dark_3, _palette.scss:43
$badgeLight = '#f6f5f4';		// $light_2, _palette.scss:37 (dark text)

// Status colours (eldy's meaning in comments; text colours are set in style.css.php)
$badgeStatus0 = '#c0bfbc';		// draft (border only): $light_4, _palette.scss:39
$badgeStatus1 = '#e5a50a';		// validated: warning_bg_color, as $badgeWarning
$badgeStatus1b = '#e5a50a';		// validated (border only): idem
$badgeStatus2 = '#26a269';		// approved: $green_5, _palette.scss:10 (dark text, 5.2:1)
$badgeStatus3 = '#e5a50a';		// border only: warning_bg_color
$badgeStatus4 = '#007c3d';		// ok: as $badgeSuccess
$badgeStatus4b = '#007c3d';		// ok (border only): idem
$badgeStatus5 = '#c0bfbc';		// border only: $light_4
$badgeStatus6 = '#deddda';		// $light_3, _palette.scss:38 (dark text)
$badgeStatus7 = '#007c3d';		// border only: as $badgeSuccess
$badgeStatus8 = '#e01b24';		// error: as $badgeDanger
$badgeStatus9 = '#f6f5f4';		// $light_2 (dark text)
$badgeStatus10 = '#e01b24';		// border only: as $badgeDanger
$badgeStatus11 = '#2190a4';		// --accent-teal, _colors.scss:157 (dark text, 4.6:1)
