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
 * the colours below replace eldy's with Yaru's light ones (Yaru 27.04.0, default orange accent). Format 'r,g,b' as in
 * eldy. Sources are relative to dev/yaru/ (gtk/src/default/gtk-4.0/ when only a file name is given); "computed" values
 * apply the SCSS functions exactly: see .agents/skills/dolibuntu/yaru-mapping.md.
 */

include DOL_DOCUMENT_ROOT.'/theme/eldy/theme_vars.inc.php';

// Chart palette: Yaru accent colours (common/accent-colors.scss.in:6-30) then palette colours (_palette.scss).
// eldy's colour-blind palettes (MAIN_OPTIMIZEFORCOLORBLIND, set by eldy's file outside the stylesheet) are kept.
if (defined('ISLOADEDBYSTEELSHEET') || !getDolGlobalString('MAIN_OPTIMIZEFORCOLORBLIND')) {
	$theme_datacolor = array(
		array(233, 84, 32),		// #E95420 default (orange), accent-colors.scss.in:6
		array(0, 115, 229),		// #0073E5 blue, :18
		array(3, 135, 91),		// #03875B viridian, :14
		array(200, 136, 0),		// #C88800 yellow, :28
		array(119, 100, 216),	// #7764D8 purple, :20
		array(218, 52, 80),		// #DA3450 red, :26
		array(48, 130, 128),	// #308280 prussiangreen, :16
		array(179, 76, 179),	// #B34CB3 magenta, :22
		array(75, 133, 1),		// #4B8501 olive, :12
		array(179, 145, 105),	// #B39169 wartybrown, :30
		array(101, 123, 105),	// #657B69 sage, :10
		array(120, 120, 89),	// #787859 bark, :8
		array(146, 77, 139),	// #924D8B $aubergine, _palette.scss:15
		array(25, 182, 238)		// #19B6EE $blue, _palette.scss:34
	);
}

// Colors
$colorbackbody = '255,255,255';				// view $base_color #ffffff, _colors.scss:9
$colorbackhmenu1 = '235,235,235';			// headerbar #ebebeb = darken($bg_color, 6%), _common.scss:1537
$colorbackvmenu1 = '250,250,250';			// sidebar $bg_color #FAFAFA, _tweaks.scss:2-4, _colors.scss:6,11
$colortopbordertitle1 = '214,214,214';		// tree/column view lines #d6d6d6 = mix($borders_color, $base_color, 80%), _common.scss:1755
$colorbacktitle1 = '235,235,235';			// $menu_selected_color #ebebeb = darken($bg_color, 6%), _colors.scss:27 (white inputs stay visible on it)
$colorbacktabcard1 = '255,255,255';			// view $base_color #ffffff, _colors.scss:9
$colorbacklineimpair1 = '255,255,255';		// list $base_color #ffffff, _common.scss:3319-3322
$colorbacklineimpair2 = '255,255,255';		// idem
$colorbacklinepair1 = '255,255,255';		// idem
$colorbacklinepair2 = '255,255,255';		// idem
$colorbacklinepairhover = '245,245,245';	// row:hover transparentize($fg_color, 0.95) over #ffffff, _common.scss:3350
$colorbacklinepairchecked = '243,217,208';	// rubberband transparentize(darken($selected_bg_color, 10%), 0.8) over #ffffff, _common.scss:144-147
$colorbacklinebreak = '250,250,250';		// window $bg_color #FAFAFA, _colors.scss:6,11
$colortexttitlenotab = '61,61,61';			// $fg_color = $inkstone #3D3D3D, _colors.scss:12, _palette.scss:3
$colortexttitle = '61,61,61';				// $fg_color #3D3D3D
$colortexttitlelink = '61,61,61';			// $fg_color #3D3D3D
$colortext = '0,0,0';						// view $text_color black, _colors.scss:10
$colortextlink = '186,37,1';				// $link_color #ba2501 = optimize-contrast($bg_color, $accent_bg_color, 6), _colors.scss:85-86
$butactionbg = '214,66,29';					// orange accent bg optimised for white text #d6421d, common/accent-colors.scss.in:47,58-59
$textbutaction = '255,255,255';				// $accent_fg_color white, _palette.scss:41

// text color (text on a view: readable on #ffffff)
$textSuccess = '#0e8420';	// $green, _palette.scss:31 (4.84:1 on white; $success_color #109b26 gives 3.66:1)
$textWarning = '#a36600';	// yellow accent text colour optimised for $bg_color, common/accent-colors.scss.in:27,47-49
$textDanger = '#c7162b';	// $error_color = $red, _colors.scss:35, _palette.scss:22

// Badges colors (white text unless stated): contrast-optimised Yaru colours, at least 4.5:1 with white
$badgePrimary = '#d6421d';		// orange accent bg optimised for white text, common/accent-colors.scss.in:47,58-59
$badgeSecondary = '#5D5D5D';	// $slate, _palette.scss:4
$badgeInfo = '#5D5D5D';			// $slate (eldy uses the same colour for secondary and info)
$badgeSuccess = '#0e8420';		// $green, _palette.scss:31
$badgeWarning = '#a86800';		// yellow accent bg optimised for white text, common/accent-colors.scss.in:27,58-59 ($yellow #f99b11 gives 2.16:1)
$badgeDanger = '#c7162b';		// $error_color = $red, _colors.scss:35
$badgeDark = '#3D3D3D';			// $inkstone, _palette.scss:3
$badgeLight = '#F7F7F7';		// $porcelain, _palette.scss:9 (dark text)

// Status colours (eldy's meaning in comments; eldy picks the text colour itself)
$badgeStatus0 = '#CCCCCC';		// draft: $silk, _palette.scss:10
$badgeStatus1 = '#a86800';		// validated: as $badgeWarning
$badgeStatus1b = '#a86800';		// validated: as $badgeWarning
$badgeStatus2 = '#4b8501';		// approved: olive accent bg optimised for white text, common/accent-colors.scss.in:12,58-59
$badgeStatus3 = '#f99b11';		// $warning_color = $yellow, _colors.scss:34 (outlined badge, no white text)
$badgeStatus4 = '#0e8420';		// ok: as $badgeSuccess
$badgeStatus4b = '#0e8420';		// ok: as $badgeSuccess
$badgeStatus5 = '#CCCCCC';		// $silk
$badgeStatus6 = '#CCCCCC';		// $silk
$badgeStatus7 = '#0e8420';		// as $badgeSuccess
$badgeStatus8 = '#c7162b';		// error: as $badgeDanger
$badgeStatus9 = '#F7F7F7';		// $porcelain, _palette.scss:9
$badgeStatus10 = '#c7162b';		// as $badgeDanger
$badgeStatus11 = '#03875b';		// viridian accent bg optimised for white text, common/accent-colors.scss.in:14,58-59
