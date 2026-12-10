<?php
/*
 * Dolibuntu dolibarr module
 * @file       theme/dolibuntu/style.css.php
 * @license    GPLv3
 *
 * Stylesheet of the Dolibuntu theme: an overlay on Dolibarr's eldy theme.
 * It runs eldy's own style.css.php (which loads main.inc.php, sends the CSS headers and prints the whole eldy CSS),
 * then prints Dolibuntu's CSS after it, so that Dolibuntu's rules win at equal specificity.
 * Look: libadwaita (GNOME applications) with Ubuntu's orange accent; mapping and sources: .agents/skills/dolibuntu/adwaita-mapping.md.
 */

// Locate Dolibarr's htdocs directory: DOL_DOCUMENT_ROOT does not exist before main.inc.php is loaded, and the
// custom directory holding this module may be inside htdocs (standard) or elsewhere (alternative root).
$dolibuntuCandidates = array(
	dirname(__DIR__, 4),	// htdocs/custom/dolibuntu/theme/dolibuntu/
	empty($_SERVER['CONTEXT_DOCUMENT_ROOT']) ? '' : str_replace('..', '', (string) $_SERVER['CONTEXT_DOCUMENT_ROOT']),
	empty($_SERVER['DOCUMENT_ROOT']) ? '' : str_replace('..', '', (string) $_SERVER['DOCUMENT_ROOT']),
);
$dolibuntuEldy = '';
foreach ($dolibuntuCandidates as $dolibuntuRoot) {
	if ($dolibuntuRoot !== '' && is_file($dolibuntuRoot.'/main.inc.php') && is_file($dolibuntuRoot.'/theme/eldy/style.css.php')) {
		$dolibuntuEldy = $dolibuntuRoot.'/theme/eldy/style.css.php';
		break;
	}
}
if ($dolibuntuEldy === '') {
	http_response_code(500);
	header('Content-Type: text/css');
	print '/* Dolibuntu: Dolibarr theme eldy not found */';
	exit;
}

// eldy's CSS is buffered so that its font list can be completed below (eldy prints it raw in about 35 rules).
$dolibuntuObLevel = ob_get_level();
ob_start();

require $dolibuntuEldy;

$dolibuntuEldyCss = '';
while (ob_get_level() > $dolibuntuObLevel) {
	$dolibuntuEldyCss = (string) ob_get_clean().$dolibuntuEldyCss;
}
if (defined('THEME_ONLY_CONSTANT')) {	// eldy stopped after its theme_vars, before main.inc.php: nothing to add
	print $dolibuntuEldyCss;
	return;
}

/**
 * Variables computed by eldy's style.css.php.
 * @var string $fontlist
 * @var string $colorbacklinepairhover
 * @var string $colorbacklinepairchecked
 * @var int $disableimages
 * @var int $nbtopmenuentries
 */

// Font: Ubuntu's desktop UI font (ubuntu-settings: font-name "Ubuntu Sans 11") first, then eldy's own list. Used only
// when installed on the user's computer: Dolibuntu ships no font file. A font chosen in THEME_FONT_FAMILY wins.
if (!getDolGlobalString('THEME_FONT_FAMILY') && $fontlist !== '') {
	$dolibuntuEldyCss = str_replace($fontlist, '"Ubuntu Sans", '.$fontlist, $dolibuntuEldyCss);
}
print $dolibuntuEldyCss;
unset($dolibuntuEldyCss);

/**
 * Read the variables set by a theme_vars.inc.php file in a function scope, so that eldy's computed variables are not
 * overwritten (eldy's file only rebinds its 4 global chart arrays, which this stylesheet does not use).
 *
 * @param string $file Path of the file
 * @return array<string,mixed>
 */
$dolibuntuReadThemeVars = static function (string $file): array {
	include $file;
	return get_defined_vars();
};
$dolibuntuOwn = $dolibuntuReadThemeVars(__DIR__.'/theme_vars.inc.php');
$dolibuntuEldyDefaults = $dolibuntuReadThemeVars(dirname($dolibuntuEldy).'/theme_vars.inc.php');

/**
 * Validate a colour before printing it: strict 'r,g,b' (0-255, spaces allowed) or hex '#rrggbb' / 'rrggbb'.
 *
 * @param mixed $value Colour
 * @return string 'rgb(r, g, b)', or '' when the value is not a valid colour
 */
$dolibuntuCssColor = static function ($value): string {
	if (!is_string($value)) {
		return '';
	}
	$reg = array();
	if (preg_match('/^\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*$/', $value, $reg)) {
		$rgb = array((int) $reg[1], (int) $reg[2], (int) $reg[3]);
	} elseif (preg_match('/^#?([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/', $value, $reg)) {
		$rgb = array((int) hexdec($reg[1]), (int) hexdec($reg[2]), (int) hexdec($reg[3]));
	} else {
		return '';
	}
	if (max($rgb) > 255) {
		return '';
	}
	return 'rgb('.implode(', ', $rgb).')';
};

/**
 * Tell whether the admin or the user customised an eldy colour setting, with eldy's precedence: the user's own value
 * when the user enabled THEME_ELDY_ENABLE_PERSONALIZED, else the global setting; an empty value means eldy's default.
 * eldy seeds some unset global settings in memory with its default values, so a setting equal to eldy's default
 * counts as not customised.
 *
 * @param string $setting Name of the THEME_ELDY_* setting
 * @param string $eldyvar Name of the matching variable of eldy's theme_vars.inc.php
 * @return bool
 */
$dolibuntuIsCustomised = static function (string $setting, string $eldyvar) use ($dolibuntuEldyDefaults): bool {
	global $user;

	$userconf = (isset($user) && is_object($user) && isset($user->conf) && is_object($user->conf)) ? $user->conf : null;
	if ($userconf !== null && !empty($userconf->THEME_ELDY_ENABLE_PERSONALIZED)) {
		$value = empty($userconf->$setting) ? '' : (string) $userconf->$setting;
	} else {
		$value = getDolGlobalString($setting);
	}
	if ($value === '') {
		return false;
	}
	$default = isset($dolibuntuEldyDefaults[$eldyvar]) ? (string) $dolibuntuEldyDefaults[$eldyvar] : '';

	return colorStringToArray($value, array()) != colorStringToArray($default, array());
};


/*
 * CSS variables overridden by Dolibuntu: name => array(light value, dark value, settings that keep eldy's light value
 * when customised: THEME_ELDY_* setting => eldy theme_vars variable). Light values of eldy's theme_vars variables come
 * from Dolibuntu's theme_vars.inc.php (single source, with their sources); the others are libadwaita values with their
 * source next to them (dev/libadwaita/src/stylesheet/). null = not overridden in that variant.
 * Dark values: libadwaita's dark colours, _colors.scss:82-141; "resolved" = translucent colour composited over the
 * surface it is drawn on: the dark card is card_bg_color RGB(255 255 255 / 8%) over window_bg_color #222226 = #343437.
 */
$dolibuntuOwnVar = static function (string $name) use ($dolibuntuOwn): string {
	return isset($dolibuntuOwn[$name]) ? (string) $dolibuntuOwn[$name] : '';
};
$dolibuntuVars = array(
	// Top menu = header bar: headerbar_bg_color #ffffff / #2e2e32, headerbar_fg_color RGB(0 0 6 / 80%) / white, _colors.scss:40-41,103-104
	'colorbackhmenu1' => array($dolibuntuOwnVar('colorbackhmenu1'), '46,46,50', array('THEME_ELDY_TOPMENU_BACK1' => 'colorbackhmenu1')),
	'colortextbackhmenu' => array('51,51,56', '255,255,255', array('THEME_ELDY_TOPMENU_BACK1' => 'colorbackhmenu1')),	// resolved #333338
	// Left menu = sidebar: sidebar_bg_color #ebebed / #2e2e32, sidebar_fg_color RGB(0 0 6 / 80%) / white, _colors.scss:48-49,110-111
	'colorbackvmenu1' => array($dolibuntuOwnVar('colorbackvmenu1'), '46,46,50', array('THEME_ELDY_VERMENU_BACK1' => 'colorbackvmenu1')),
	'colortextbackvmenu' => array('47,47,52', '255,255,255', array('THEME_ELDY_VERMENU_BACK1' => 'colorbackvmenu1')),	// resolved #2f2f34
	'colorbackmobilemenu' => array('235,235,237', '46,46,50', array()),	// left menu on small screens: sidebar_bg_color
	// Page = window: window_bg_color #fafafb / #222226, _colors.scss:32,95
	'colorbackbody' => array($dolibuntuOwnVar('colorbackbody'), '34,34,38', array('THEME_ELDY_BACKBODY' => 'colorbackbody')),
	// Cards (tab content, lists): card_bg_color #ffffff / resolved #343437, card_fg_color, _colors.scss:61-62,123-124
	'colorbacktabcard1' => array($dolibuntuOwnVar('colorbacktabcard1'), '52,52,55', array('THEME_ELDY_BACKTABCARD1' => 'colorbacktabcard1')),
	'colortextbacktab' => array('51,51,56', '255,255,255', array('THEME_ELDY_BACKTABCARD1' => 'colorbacktabcard1')),
	'colorbacklineimpair1' => array($dolibuntuOwnVar('colorbacklineimpair1'), '52,52,55', array('THEME_ELDY_LINEIMPAIR1' => 'colorbacklineimpair1')),
	'colorbacklineimpair2' => array($dolibuntuOwnVar('colorbacklineimpair2'), '52,52,55', array('THEME_ELDY_LINEIMPAIR2' => 'colorbacklineimpair2')),
	'colorbacklinepair1' => array($dolibuntuOwnVar('colorbacklinepair1'), '52,52,55', array('THEME_ELDY_LINEPAIR1' => 'colorbacklinepair1')),
	'colorbacklinepair2' => array($dolibuntuOwnVar('colorbacklinepair2'), '52,52,55', array('THEME_ELDY_LINEPAIR2' => 'colorbacklinepair2')),
	// Row hover: boxed list row color-mix(currentColor 3%) on the card, resolved #3a3a3d in dark, _lists.scss:353-355
	'colorbacklinepairhover' => array($dolibuntuOwnVar('colorbacklinepairhover'), '58,58,61', array('THEME_ELDY_USE_HOVER' => 'colorbacklinepairhover')),
	// Checked rows: $view_selected_color color-mix(accent_bg 25%) on the card, resolved #613c31 in dark, _colors.scss:276
	'colorbacklinepairchecked' => array($dolibuntuOwnVar('colorbacklinepairchecked'), '97,60,49', array('THEME_ELDY_USE_CHECKED' => 'colorbacklinepairchecked')),
	// List headers and box titles: column view header, no fill of its own (the card), _column-view.scss:11-17
	'colorbacktitle1' => array($dolibuntuOwnVar('colorbacktitle1'), '52,52,55', array('THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	'colorbacklinebreak' => array($dolibuntuOwnVar('colorbacklinebreak'), '34,34,38', array('THEME_ELDY_LINEBREAK' => 'colorbacklinebreak')),	// window_bg_color
	// Row separators: card_shade_color RGB(0 0 6 / 7%) / RGB(0 0 6 / 36%) on the card, resolved #212125 in dark, _lists.scss:346
	'colortopbordertitle1' => array($dolibuntuOwnVar('colortopbordertitle1'), '33,33,37', array('THEME_ELDY_TOPBORDER_TITLE1' => 'colortopbordertitle1')),
	// Titles and text: window/card fg RGB(0 0 6 / 80%) resolved / white
	'colortexttitlenotab' => array($dolibuntuOwnVar('colortexttitlenotab'), '255,255,255', array('THEME_ELDY_TEXTTITLENOTAB' => 'colortexttitlenotab')),
	'colortexttitle' => array($dolibuntuOwnVar('colortexttitle'), '255,255,255', array('THEME_ELDY_TEXTTITLE' => 'colortexttitle', 'THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	'colortexttitlelink' => array($dolibuntuOwnVar('colortexttitlelink'), '255,255,255', array('THEME_ELDY_TEXTTITLELINK' => 'colortexttitlelink', 'THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	'colortext' => array($dolibuntuOwnVar('colortext'), '255,255,255', array('THEME_ELDY_TEXT' => 'colortext')),
	'oddevencolor' => array('51,51,56', '255,255,255', array()),
	// Links: $link_color = accent_color, oklab(from #E95420 min(l, 0.5) a b) / max(l, 0.85): #b71f00 / #ff9a6a (computed), _colors.scss:25,88,265
	'colortextlink' => array($dolibuntuOwnVar('colortextlink'), '255,154,106', array('THEME_ELDY_TEXTLINK' => 'colortextlink')),
	'btncolortext' => array($dolibuntuOwnVar('colortextlink'), '255,154,106', array('THEME_ELDY_TEXTLINK' => 'colortextlink')),
	// Suggested action: accent_bg_color = Yaru's orange optimised for white text, #d6421d / #d13c1c, Yaru common/accent-colors.scss.in:57-59
	'butactionbg' => array($dolibuntuOwnVar('butactionbg'), '209,60,28', array('THEME_ELDY_BTNACTION' => 'butactionbg', 'THEME_ELDY_TEXTBTNACTION' => 'textbutaction')),
	'textbutaction' => array($dolibuntuOwnVar('textbutaction'), '255,255,255', array('THEME_ELDY_BTNACTION' => 'butactionbg', 'THEME_ELDY_TEXTBTNACTION' => 'textbutaction')),
	// Entries: fill color-mix(currentColor 10%) on the card, resolved #ebebeb / #48484b, no border (drawn in the fill colour), widgets/_entries.scss:4-10
	'inputbackgroundcolor' => array('235,235,235', '72,72,75', array()),
	'inputbordercolor' => array('235,235,235', '72,72,75', array()),
	// Disabled entries: filter Opacity(--disabled-opacity 50%), widgets/_entries.scss:40, _colors.scss:320, resolved
	'inputbackgroundcolordisabled' => array('245,245,245', '62,62,65', array()),
	'inputcolordisabled' => array('147,147,149', '158,158,160', array()),
	// Borders of the statistics boxes: $border_color color-mix(currentColor 15%) on the card, resolved #e0e0e1 / #525255, _colors.scss:263
	'colorboxstatsborder' => array('224,224,225', '82,82,85', array()),
	// Chart background in dark mode: the dark card (light: eldy's transparent value is kept)
	'dolgraphbg' => array(null, '52,52,55', array()),
);

/**
 * Print the CSS variables of one variant.
 *
 * @param int $variant 0 = light, 1 = dark
 * @return void
 */
$dolibuntuPrintVars = static function (int $variant) use ($dolibuntuVars, $dolibuntuCssColor, $dolibuntuIsCustomised, $colorbacklinepairhover, $colorbacklinepairchecked, $dolibuntuEldyDefaults): void {
	foreach ($dolibuntuVars as $name => $def) {
		$value = $def[$variant];
		if ($value === null) {
			continue;
		}
		if ($variant === 0) {
			// Respect the theme settings (eldy ignores them in dark mode, Dolibuntu does the same)
			$customised = false;
			foreach ($def[2] as $setting => $eldyvar) {
				if ($setting === 'THEME_ELDY_USE_HOVER' || $setting === 'THEME_ELDY_USE_CHECKED') {
					// eldy maps these settings itself ('1', '0', '255,255,255' = special values): compare its result
					$eldyvalue = ($setting === 'THEME_ELDY_USE_HOVER') ? $colorbacklinepairhover : $colorbacklinepairchecked;
					$eldydefault = isset($dolibuntuEldyDefaults[$eldyvar]) ? implode(',', colorStringToArray((string) $dolibuntuEldyDefaults[$eldyvar])) : '';
					$customised = $customised || ($eldyvalue !== $eldydefault);
				} else {
					$customised = $customised || $dolibuntuIsCustomised($setting, $eldyvar);
				}
			}
			if ($customised) {
				print "\t/* --".$name.": customised in the theme settings, eldy's value kept */\n";
				continue;
			}
		}
		$color = $dolibuntuCssColor($value);
		if ($color === '') {
			continue;
		}
		print "\t--".$name.': '.$color.";\n";
		if ($name === 'colortextlink') {
			$hsl = colorHexToHsl($value, false, true);
			if (is_array($hsl)) {
				print "\t--colortextlink-h: ".((int) $hsl['h']).";\n";
				print "\t--colortextlink-l: ".((int) $hsl['l'])."%;\n";
				print "\t--colortextlink-s: ".((int) $hsl['s'])."%;\n";
			}
		}
	}
};

// Dark variant: same condition and wrapper as eldy's dark block ('' when dark mode is disabled)
$dolibuntuDarkMedia = '';
if (getDolGlobalInt('THEME_DARKMODEENABLED')) {
	$dolibuntuDarkMedia = (getDolGlobalInt('THEME_DARKMODEENABLED') != 2) ? '@media (prefers-color-scheme: dark)' : '@media not print';
}

/*
 * libadwaita values that eldy has no CSS variable for, declared as --dolibuntu-* variables (light, then dark) so that
 * the rules below are written once. Every value is a constant of this file (nothing from a setting or the URL), with
 * its source in dev/libadwaita/src/stylesheet/ (Yaru: dev/yaru/). libadwaita's colours that depend on the colour of
 * the element (color-mix() with currentColor) are written as is in the rules below, in both variants.
 */
$dolibuntuTokens = array(
	// window_fg_color / card_fg_color RGB(0 0 6 / 80%) / white, _colors.scss:33,62,96,124
	'fg' => array('rgb(0 0 6 / 80%)', '#ffffff'),
	// Ubuntu's orange, libadwaita's accent_bg_color for indicators (no text on it), Yaru common/accent-colors.scss.in:6
	'accent' => array('#E95420', '#E95420'),
	// accent_bg_color under white text: Yaru's orange optimised for white text, Yaru common/accent-colors.scss.in:57-59
	'accent-bg' => array('#d6421d', '#d13c1c'),
	// accent_color (text, links, focus): oklab(from #E95420 min(l, 0.5) / max(l, 0.85) a b), _colors.scss:25,88 (computed)
	'accent-color' => array('#b71f00', '#ff9a6a'),
	// Destructive buttons: destructive_bg_color $red_3 / $red_4 with destructive_fg_color white, _colors.scss:12-13,83 (4.83:1 / 6.11:1)
	'destructive-bg' => array('#e01b24', '#c01c28'),
	// Standalone text colours from success_bg_color $green_4 / $green_5, warning_bg_color $yellow_5 / #cd9309,
	// error_bg_color $red_3 / $red_4, _colors.scss:16-29,84-93 (computed; 5.1:1 or more on the window and the card)
	'text-success' => array('#007c3d', '#78e9ab'),
	'text-warning' => array('#905400', '#ffc252'),
	'text-danger' => array('#c30000', '#ff938c'),
	// Grey status text: $dark_2 (6.6:1 on white), _palette.scss:42 / fg dimmed by --dim-opacity 55% on the dark card (resolved #a4a4a5, 5.0:1), _colors.scss:319
	'text-dim' => array('#5e5c64', '#a4a4a5'),
	// card_shade_color, _colors.scss:63,125
	'card-shade' => array('rgb(0 0 6 / 7%)', 'rgb(0 0 6 / 36%)'),
	// headerbar_shade_color, _colors.scss:44,106
	'headerbar-shade' => array('rgb(0 0 6 / 12%)', 'rgb(0 0 6 / 36%)'),
	// sidebar_border_color, _colors.scss:52,114
	'sidebar-border' => array('rgb(0 0 6 / 7%)', 'rgb(0 0 6 / 36%)'),
	// popover_bg_color, popover_fg_color, _colors.scss:70-71,132-133
	'popover-bg' => array('#ffffff', '#36363a'),
	'popover-fg' => array('rgb(0 0 6 / 80%)', '#ffffff'),
	// dialog_bg_color, dialog_fg_color, _colors.scss:66-67,128-129
	'dialog-bg' => array('#fafafb', '#36363a'),
	'dialog-fg' => array('rgb(0 0 6 / 80%)', '#ffffff'),
	// Card surface (lists, tab content, boxes): card_bg_color #ffffff / resolved #343437, _colors.scss:61,123
	'card-bg' => array('#ffffff', '#343437'),
	// $window_outline_color, dark dialogs only (light: none), _colors.scss:303, widgets/_dialogs.scss:82-83
	'window-outline' => array('transparent', 'rgb(255 255 255 / 7%)'),
	// Dimming behind dialogs: RGB(from shade_color r g b / calc(alpha * 2)), widgets/_dialogs.scss:72-74, shade_color _colors.scss:79,141
	'dimming' => array('rgb(0 0 6 / 14%)', 'rgb(0 0 6 / 50%)'),
);

/**
 * Print the --dolibuntu-* variables of one variant.
 *
 * @param int $variant 0 = light, 1 = dark
 * @return void
 */
$dolibuntuPrintTokens = static function (int $variant) use ($dolibuntuTokens): void {
	foreach ($dolibuntuTokens as $name => $values) {
		print "\t--dolibuntu-".$name.': '.$values[$variant].";\n";
	}
};

// Links: libadwaita's visited colour only when the link colour is Dolibuntu's (THEME_ELDY_TEXTLINK not customised)
$dolibuntuLinkCustomised = $dolibuntuIsCustomised('THEME_ELDY_TEXTLINK', 'colortextlink');
// Action buttons: drawn as libadwaita buttons unless their colour is customised (THEME_ELDY_BTNACTION / TEXTBTNACTION)
$dolibuntuButActionCustomised = $dolibuntuIsCustomised('THEME_ELDY_BTNACTION', 'butactionbg') || $dolibuntuIsCustomised('THEME_ELDY_TEXTBTNACTION', 'textbutaction');

/*
 * Status badges. eldy prints them from its own theme_vars colours (badges.inc.php, _createStatusBadgeCss()): the same
 * classes are printed again with the colours of theme_vars.inc.php, with eldy's structure (border-only statuses '0',
 * '1b', '3', '4b', '5', '7', '10'). eldy's colour-blind rules (body[class*="colorblind-"] .badge-statusX) are more
 * specific and keep winning. status => array(text colour: literal or token, token of the .font-status text in dark
 * mode or '' to keep the badge colour). Dark text on light fills: warning_fg_color RGB(0 0 0 / 80%), _colors.scss:20,
 * or window_fg_color RGB(0 0 6 / 80%); contrasts in theme_vars.inc.php.
 */
$dolibuntuStatusText = array(
	'0' => array('text-dim', ''),
	'1' => array('rgb(0 0 0 / 80%)', 'text-warning'),
	'1b' => array('text-warning', 'text-warning'),
	'2' => array('rgb(0 0 6 / 80%)', 'text-success'),
	'3' => array('text-warning', 'text-warning'),
	'4' => array('#ffffff', 'text-success'),
	'4b' => array('text-success', 'text-success'),
	'5' => array('text-dim', ''),
	'6' => array('rgb(0 0 6 / 80%)', ''),
	'7' => array('text-success', 'text-success'),
	'8' => array('#ffffff', 'text-danger'),
	'9' => array('rgb(0 0 6 / 80%)', ''),
	'10' => array('text-danger', 'text-danger'),
	'11' => array('rgb(0 0 6 / 80%)', ''),
);
$dolibuntuBorderOnly = array('0', '1b', '3', '4b', '5', '7', '10');	// eldy badges.inc.php $TBadgeBorderOnly

/**
 * CSS value of a status text colour: a literal colour, or a token name.
 *
 * @param string $text Colour or token name
 * @return string
 */
$dolibuntuStatusColor = static function (string $text): string {
	return ($text !== '' && ($text[0] === '#' || strpos($text, 'rgb(') === 0)) ? $text : 'var(--dolibuntu-'.$text.')';
};

?>

/* ============================================================================================================== */
/* Dolibuntu: libadwaita look with Ubuntu's orange accent                                                         */
/* ============================================================================================================== */

/* Colours, light variant */
:root {
<?php $dolibuntuPrintVars(0); ?>
<?php $dolibuntuPrintTokens(0); ?>
	/* Tooltips: background RGB(0 0 6 / 80%), white text, widgets/_tooltip.scss:5-11 */
	--tooltipbgcolor: rgb(0 0 6 / 80%);
	--tooltipfontcolor: #ffffff;
	/* Scrollbars: slider color-mix(currentColor 20%) on a transparent trough, widgets/_scrolling.scss:6-19 */
	scrollbar-color: color-mix(in srgb, currentColor 20%, transparent) transparent;
}
<?php
if ($dolibuntuDarkMedia !== '') {
	print "/* Colours, dark variant */\n";
	print $dolibuntuDarkMedia." {\n";
	print ":root {\n";
	$dolibuntuPrintVars(1);
	$dolibuntuPrintTokens(1);
	print "\tcolor-scheme: dark;\t/* native controls (check boxes, lists of <select>) drawn for a dark page */\n";
	print "}\n";
	// eldy sets body and button text to #bbb in dark mode: window_fg_color white, _colors.scss:96
	print "body, button {\n\tcolor: rgb(255, 255, 255);\n}\n";
	print "}\n";
}
?>

/* --- Text selection: color-mix(accent_bg_color 30%), _common.scss:63-70 --- */
::selection {
	background-color: color-mix(in srgb, var(--dolibuntu-accent) 30%, transparent);
}

/* --- Status and badge colours (eldy prints its own, badges.inc.php) --- */
<?php
foreach ($dolibuntuStatusText as $dolibuntuStatus => $dolibuntuText) {
	$dolibuntuStatus = (string) $dolibuntuStatus;	// PHP turns the keys '0'...'11' into integers
	$dolibuntuBg = $dolibuntuCssColor($dolibuntuOwnVar('badgeStatus'.$dolibuntuStatus));
	if ($dolibuntuBg === '') {
		continue;
	}
	$dolibuntuSel = '.badge-status'.$dolibuntuStatus;
	print $dolibuntuSel.', '.$dolibuntuSel.':focus, '.$dolibuntuSel.":hover {\n";
	print "\tcolor: ".$dolibuntuStatusColor($dolibuntuText[0])." !important;\n";
	if (in_array($dolibuntuStatus, $dolibuntuBorderOnly, true)) {
		print "\tborder-color: ".$dolibuntuBg." !important;\n";
	} else {
		print "\tbackground-color: ".$dolibuntuBg." !important;\n";
	}
	print "}\n";
	print $dolibuntuSel.".focus, ".$dolibuntuSel.":focus {\n\tbox-shadow: none !important;\n}\n";	// focus ring below instead
	print '.font-status'.$dolibuntuStatus." {\n\tcolor: ".$dolibuntuBg." !important;\n}\n";
}
// Bootstrap-like badges (eldy: background from its theme_vars, hover darkened by 10 with eldy's colorDarker())
$dolibuntuBadgeDarkText = array('warning' => 'rgb(0 0 0 / 80%)', 'light' => 'rgb(0 0 6 / 80%)');
foreach (array('primary' => 'badgePrimary', 'secondary' => 'badgeSecondary', 'success' => 'badgeSuccess', 'danger' => 'badgeDanger', 'warning' => 'badgeWarning', 'info' => 'badgeInfo', 'light' => 'badgeLight', 'dark' => 'badgeDark') as $dolibuntuBadge => $dolibuntuVar) {
	$dolibuntuBg = $dolibuntuCssColor($dolibuntuOwnVar($dolibuntuVar));
	$dolibuntuBgHover = $dolibuntuCssColor(colorDarker($dolibuntuOwnVar($dolibuntuVar), 10));
	if ($dolibuntuBg === '' || $dolibuntuBgHover === '') {
		continue;
	}
	$dolibuntuText = isset($dolibuntuBadgeDarkText[$dolibuntuBadge]) ? "\tcolor: ".$dolibuntuBadgeDarkText[$dolibuntuBadge]." !important;\n" : '';
	print '.badge-'.$dolibuntuBadge.($dolibuntuBadge === 'secondary' ? ', .tabs .badge, .liste_titre .badge:not(.nochangebackground)' : '')." {\n\tbackground-color: ".$dolibuntuBg.";\n".$dolibuntuText."}\n";
	print 'a.badge-'.$dolibuntuBadge.':focus, a.badge-'.$dolibuntuBadge.":hover {\n\tbackground-color: ".$dolibuntuBgHover.";\n".$dolibuntuText."}\n";
}
$dolibuntuBg = $dolibuntuCssColor($dolibuntuOwnVar('badgeStatus4'));
if ($dolibuntuBg !== '') {
	print "td.amount.amountbadge, span.amount.amountbadge, div.amount.amountbadge, b.amount.amountbadge {\n\tbackground-color: ".$dolibuntuBg.";\n}\n";
}
?>
.text-success { color: var(--dolibuntu-text-success); }
.text-warning, .pictowarning { color: var(--dolibuntu-text-warning); }
.text-danger, .pictoerror { color: var(--dolibuntu-text-danger); }
<?php
if ($dolibuntuDarkMedia !== '') {
	// Dark: text colours of .font-statusX readable on the dark surfaces
	print $dolibuntuDarkMedia." {\n";
	foreach ($dolibuntuStatusText as $dolibuntuStatus => $dolibuntuText) {
		if ($dolibuntuText[1] !== '') {
			print '.font-status'.$dolibuntuStatus." {\n\tcolor: var(--dolibuntu-".$dolibuntuText[1].") !important;\n}\n";
		}
	}
	print "}\n";
}
?>

/* --- Links: $link_color = accent_color (the --colortextlink variable), hover HSL(from link h s*1.1 l*1.1), visited
   color-mix(accent_color 80%, view_fg_color), widgets/_links.scss:1-18, _colors.scss:265-266. Dolibarr's links stay
   without underline (eldy): dense lists and cards would be hard to read with every link underlined. The hover colour is
   used in the dark variant only: in the light one it is lighter than the link (#c92200, 4.1:1 on checked rows), so
   hovered links keep the link colour, as libadwaita's :active state. --- */
<?php if (!$dolibuntuLinkCustomised) { ?>
a:visited { color: color-mix(in srgb, var(--dolibuntu-accent-color) 80%, var(--dolibuntu-fg)); }
<?php if ($dolibuntuDarkMedia !== '') { ?>
<?php print $dolibuntuDarkMedia; ?> {
	a:link:hover { color: hsl(from var(--colortextlink) h calc(s * 1.1) calc(l * 1.1)); }
}
<?php } ?>
<?php } ?>

/* --- Focus ring: focus-ring() mixin, outline 2px $focus_border_color = color-mix(accent_color 50%), offset -2px
   (inward), _drawing.scss:12-25, _colors.scss:307 --- */
a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible,
[tabindex]:focus-visible, .button:focus-visible, .butAction:focus-visible, .butActionRefused:focus-visible {
	outline: 2px solid color-mix(in srgb, var(--dolibuntu-accent-color) 50%, transparent);
	outline-offset: -2px;
}
/* Entries show the ring whenever they have the focus (focus-ring($focus-state: ':focus-within'), widgets/_entries.scss:17) */
input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="image"]):not(.button):focus,
select:focus, textarea:focus,
.select2-container--focus .select2-selection, .select2-container--open .select2-selection {
	outline: 2px solid color-mix(in srgb, var(--dolibuntu-accent-color) 50%, transparent) !important;
	outline-offset: -2px;
}

/* --- Check boxes and radio buttons: checked fill accent_bg_color, widgets/_checks.scss:52-55 --- */
input[type="checkbox"], input[type="radio"] {
	accent-color: var(--dolibuntu-accent);
}

/* --- Header bar (top menu): bottom line inset 0 -1px headerbar_shade_color, widgets/_header-bar.scss:5-7 --- */
#id-top {
	border-bottom: none;
	box-shadow: inset 0 -1px var(--dolibuntu-headerbar-shade);
}
<?php if (!$disableimages) { ?>
/* Height: min-height 47px, padding 6px 7px 7px, so a 34px button, widgets/_header-bar.scss:2,20-22 (eldy: 52px). An entry
   (picto line 17px, moved down 2px by eldy, + label line 15px) fits in the 34px button. With the text-only top menu
   (THEME_TOPMENU_DISABLE_IMAGE), eldy's 34px bar is kept. The offsets eldy computes from its height ($heighttopmenu)
   follow, with eldy's same conditions. */
div.tmenucenter {
	box-sizing: border-box;
	height: 47px;
	padding-top: 6px;
}
div.tmenuleft {
	height: 47px;
}
a.tmenuimage, div.mainmenu, div.mainmenu span.fas {
	height: 17px;
	line-height: 17px;
}
div.login_block_tools, div.login_block_user {	/* eldy: 51px and 50px, centred in its bar */
	height: 47px;
	line-height: 47px;
}
<?php if (getDolGlobalString('THEME_STICKY_TOPMENU') != 'disabled') { ?>
.liste_titre.sticky {
	top: 47px;
}
.side-nav {
	top: 47px;
	height: calc(100vh - 47px);
}
<?php } ?>
@media only screen and (min-width: <?php echo(getDolGlobalInt('THEME_ELDY_WITDHOFFSET_FOR_REDUC3', (int) round($nbtopmenuentries * 47, 0) + 130) + 1); ?>px)	/* eldy's "no reduction 3" */
{
	#id-right {
		height: calc(100vh - 47px);
	}
}
<?php if (getDolGlobalString('MAIN_JQUERY_JNOTIFY_UNDER_MENU')) { ?>
.jnotify-container {
	top: 49px;	/* eldy: bar height - 2 + 4 */
}
<?php } ?>
<?php } ?>
<?php if ($dolibuntuDarkMedia !== '') { ?>
<?php print $dolibuntuDarkMedia; ?> {
	.side-nav-vert { border-bottom: none; }	/* eldy's #888 line in dark mode, replaced by the header bar line */
}
<?php } ?>
/* Top-menu entries = flat buttons of a header bar (view switcher): radius $button_radius 9px, hover $hover_color
   color-mix(currentColor 7%), selected $selected_color color-mix(currentColor 10%), widgets/_buttons.scss:233-260,
   widgets/_toolbars.scss:1-8, _common.scss:8, _colors.scss:268-271. The button is drawn by li::after (eldy's triangle
   under the entry), inset in the bar like the header bar padding 6px 7px 7px, widgets/_header-bar.scss:21-22. */
li.tmenusel::after, li.tmenu:hover::after {
	top: 6px;
	bottom: 7px;
	left: 2px;
	right: 2px;
	width: auto;
	height: auto;
	border: none;
	border-radius: 9px;
	z-index: -1;	/* behind the entry: the entry is its own stacking context (below) */
	color: var(--colortextbackhmenu);
	background-color: color-mix(in srgb, currentColor 7%, transparent);
}
li.tmenusel::after {
	background-color: color-mix(in srgb, currentColor 10%, transparent);
}
li.tmenu, li.tmenusel {
	isolation: isolate;
}
li.tmenusel:hover::after {
	background-color: color-mix(in srgb, currentColor 13%, transparent);	/* $selected_hover_color, _colors.scss:271 */
}

/* --- Sidebar (left menu): end border inset 1px sidebar_border_color, widgets/_sidebars.scss:21-29; rows of the
   navigation sidebar: min-height 36px, radius $menu_radius 9px, margin 0 $menu_margin (6px) 2px, hover $hover_color,
   widgets/_sidebars.scss:126-127,189-194, _common.scss:11 (eldy: 29px rows, 4px above a block title, 1px below it).
   The line of text is centred in the 36px row. --- */
.side-nav {
	border: none;
	box-shadow: inset -1px 0 var(--dolibuntu-sidebar-border);
}
.side-nav:dir(rtl) {
	box-shadow: inset 1px 0 var(--dolibuntu-sidebar-border);
}
div.blockvmenupair, div.blockvmenuimpair, div.blockvmenubookmarks, div.blockvmenuend, div.blockvmenufirst, div.blockvmenulast {
	border: none !important;
	background: transparent;
}
.vmenu div.menu_titre, .vmenu div.menu_contenu {
	box-sizing: border-box;
	min-height: 36px;
	padding-top: max(0px, calc((36px - 1lh) / 2));
	padding-bottom: max(0px, calc((36px - 1lh) / 2));
	margin: 0 6px 2px;
	border-radius: 9px;
	transition: background-color 200ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.vmenu div.menu_titre:hover, .vmenu div.menu_contenu:hover {
	background-color: color-mix(in srgb, currentColor 7%, transparent);
}
.vmenu div.menu_titre:active, .vmenu div.menu_contenu:active {
	background-color: color-mix(in srgb, currentColor 16%, transparent);	/* $active_color, _colors.scss:269 */
}
/* Block titles = sidebar headings: .heading font-weight 700, widgets/_labels.scss:55-57 */
.vmenu div.menu_titre a.vmenu, .vmenu div.menu_titre span.vmenu {
	font-weight: 700;
}

/* --- Cards: card, radius $card_radius 12px, background card_bg_color, shadow, widgets/_misc.scss:201-208,
   _common.scss:9. Used for the content of tabs (tabBar), the info boxes and, outside tabs, the list tables
   (boxed lists, widgets/_lists.scss:520-554): the card ends with the last row. --- */
div.tabBar, .info-box, div.boxstats,
:is(div.div-table-responsive, div.div-table-responsive-no-min, div.box) > table:is(.liste, .noborder):not(.tabBar *),
div.liste_titre_bydiv:not(.tabBar *) {
	background-color: var(--dolibuntu-card-bg);
	border-radius: 12px;
	box-shadow: 0 0 0 1px rgb(0 0 6 / 3%), 0 1px 3px 1px rgb(0 0 6 / 7%), 0 2px 6px 2px rgb(0 0 6 / 3%);
}
:is(div.div-table-responsive, div.div-table-responsive-no-min, div.box) > table:is(.liste, .noborder):not(.tabBar *) {
	border-collapse: separate;
	border-spacing: 0;
	overflow: hidden;	/* rounded corners over the first and last rows */
}
/* Filter bar above a list: top of the card, the table continues it (eldy draws them the same way) */
div.liste_titre_bydiv:not(.tabBar *) {
	border: none;
	border-bottom-left-radius: 0;
	border-bottom-right-radius: 0;
}
div.liste_titre_bydiv ~ :is(div.div-table-responsive, div.div-table-responsive-no-min) > table:not(.tabBar *) {
	border-top-left-radius: 0;
	border-top-right-radius: 0;
}
/* The table wrappers scroll horizontally, which clips the card shadow: room for it inside, same outer size */
:is(div.div-table-responsive, div.div-table-responsive-no-min):not(.tabBar *) {
	padding: 1px 8px 8px;
	margin: -1px -8px -8px;
}
div.tabBar {
	border: none;
	padding-left: 12px;
	padding-right: 12px;
	padding-top: 12px;
}
div.tabBar.tabBarNoTop {
	padding-top: 12px;
}
div.tabBarWithBottom {
	border-bottom: none;
}

/* --- Lists = boxed lists: rows separated by 1px card_shade_color (--colortopbordertitle1), hover
   color-mix(currentColor 3%) (--colorbacklinepairhover), widgets/_lists.scss:343-356 --- */
.noborder > tbody > tr:nth-child(even):not(:last-of-type) td:not(.liste_titre),
.liste > tbody > tr:nth-child(even):not(:last-of-type) td:not(.liste_titre),
.noborder .oddeven.tagtr:nth-child(even):not(:last-of-type) .tagtd:not(.liste_titre),
.noborder > tbody > tr:nth-child(odd):not(:last-child) td:not(.liste_titre),
.liste > tbody > tr:nth-child(odd):not(:last-child) td:not(.liste_titre),
.noborder .oddeven.tagtr:nth-child(odd):not(:last-child) .tagtd:not(.liste_titre),
div.tabBar .fichecenter table.border>tbody>tr>td,
div.tabBar .fichecenter div.border div div.tagtd, div.tabBar div.border div div.tagtd {
	border-bottom-color: var(--colortopbordertitle1);
}
table.liste, table.noborder {
	border-top: none;
	border-bottom: none;
}
/* Column titles = column view header: .caption-heading (bold, 82%) with currentColor 40%, widgets/_column-view.scss:11-30,
   widgets/_labels.scss:64-67. Kept at eldy's size and in the full text colour: 40% gives 2.5:1, under the 4.5:1 that
   sortable titles (links) need. */
tr.liste_titre th, tr.liste_titre td, tr.liste_titre_sel th, tr.liste_titre_sel td {
	font-weight: 700;
	border-bottom: 1px solid var(--colortopbordertitle1) !important;
}
tr.liste_titre th a, tr.liste_titre_sel th a {
	font-weight: 700 !important;	/* eldy: th a { font-weight: normal !important } */
}
tr.liste_titre th.liste_titre:not(.maxwidthsearch), tr.liste_titre td.liste_titre:not(.maxwidthsearch),
tr.liste_titre th.liste_titre_sel:not(.maxwidthsearch), tr.liste_titre td.liste_titre_sel:not(.maxwidthsearch) {
	opacity: 1;
}
tr.liste_titre_filter td, tr.liste_titre_filter th {
	border-bottom: 1px solid var(--colortopbordertitle1) !important;
}
/* Second-level list title: eldy paints it with the top-menu colour and white text; text follows the header bar */
.liste_titre2 {
	color: var(--colortextbackhmenu);
}
hr {
	border-top-color: var(--colortopbordertitle1);
}
fieldset {
	border-color: color-mix(in srgb, currentColor 15%, transparent) !important;	/* $border_color, _colors.scss:263 */
	border-radius: 12px;
}

/* --- Page titles: .title-4, font-weight 700, size 118%, widgets/_labels.scss:50-53 --- */
div.titre, .titre.inline-block {
	font-weight: 700;
}
/* eldy: 1.1em (its small titles, div.titre.small, keep 1em); the second and third selectors outrank eldy's rule that
   sizes every div of the first title table */
div.titre:not(.small), div.fiche > table.table-fiche-title:first-of-type div.titre:not(.small), div.fiche > form > table.table-fiche-title:first-of-type div.titre:not(.small) {
	font-size: 118%;
}

/* --- Placeholders: .dimmed (opacity --dim-opacity), widgets/_entries.scss:20-22, widgets/_labels.scss:13-15.
   libadwaita's 55% gives 3.1:1 (light) / 4.1:1 (dark) on the entry fill: 70% of the text colour instead, the smallest
   whole percentage that gives 4.5:1 on the light entry fill #ebebeb (4.52:1; dark: 5.45:1 on #48484b). --- */
.placeholder, select.placeholder, ::placeholder {
	color: color-mix(in srgb, currentColor 70%, transparent);
}
::-webkit-input-placeholder {	/* separate rule: a browser that does not know this selector drops the whole rule */
	color: color-mix(in srgb, currentColor 70%, transparent);
}

/* --- Entries (inputs, selects, text areas, select2): libadwaita entry, widgets/_entries.scss:3-17: min-height 34px,
   padding 0 9px, radius $button_radius 9px, fill color-mix(currentColor 10%) (--inputbackgroundcolor), no border;
   focus = the ring above. The same in list filter rows and select2 combos. Only with the setting "border on input fields"
   (THEME_SHOW_BORDER_ON_INPUT, on by default since Dolibarr 25): when it is off, eldy's underlined fields stay. --- */
<?php if (getDolGlobalString('THEME_SHOW_BORDER_ON_INPUT')) { ?>
input:where(:not([type="checkbox"]):not([type="radio"]):not([type="image"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not(.button)),
input.flat:where(:not([type="checkbox"]):not([type="radio"])),
textarea, textarea.flat, form.flat select, select, select.flat, .dataTables_length label select {
	border: 1px solid var(--inputbordercolor);
	border-radius: 9px;
	background-color: var(--inputbackgroundcolor);
}
div.tabBar input:where(:not([type="checkbox"]):not([type="radio"]):not([type="image"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not(.button)),
div.tabBar select, div.fiche > form > table.border input:where([type="text"], [type="email"], [type="url"], [type="tel"], [type="number"], [type="password"]),
div.fiche > form > table.border select {
	min-height: 34px;
	padding-left: 9px;
	padding-right: 9px;
	box-sizing: border-box;
}
.liste_titre input:not(#search_component_params_input):not(.select2-search__field):not(.value-input):not(#dateone), .liste_titre select {
	border-width: 1px !important;
	border-color: var(--inputbordercolor) !important;
	border-radius: 9px;
	background-color: var(--inputbackgroundcolor);
}
.liste_titre input:not(#search_component_params_input):not(.select2-search__field):not(.value-input):not(#dateone):where(:not([type="checkbox"]):not([type="radio"]):not([type="image"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not(.button)),
.liste_titre select {
	min-height: 34px;	/* eldy: 28px */
	padding-left: 9px;
	padding-right: 9px;
	box-sizing: border-box;
}
/* select2 combos: the same 34px entry (eldy and select2: 28px; select2's text line 28px, arrow 26px, select2.css:14,135-149) */
.select2-container .select2-selection--single {
	height: 34px;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
	line-height: 32px;	/* 34px less the 1px borders */
	padding-left: 9px;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
	height: 32px;
}
.select2-container .select2-selection--multiple {
	min-height: 34px !important;	/* eldy: 2em !important */
}
/* eldy's focus rule (border-bottom #666, square bottom corners) has an id in its :not(): :is(*, #d#d) outranks it */
input:not(.button):not([type="submit"]):not([type="button"]):focus:is(*, #dolibuntu#dolibuntu), select:focus:is(*, #dolibuntu#dolibuntu), textarea:focus:is(*, #dolibuntu#dolibuntu),
.select2-container--focus span.selection span.select2-selection:is(*, #dolibuntu#dolibuntu) {
	border-color: var(--inputbordercolor) !important;
	border-radius: 9px !important;
}
.select2-container--default .select2-selection--single:not(.selectwidget),
.select2-container--default .select2-selection--multiple,
.liste_titre .select2-container--default .select2-selection--single:not(.selectwidget),
.liste_titre .select2-container--default .select2-selection--multiple {
	border: 1px solid var(--inputbordercolor);
	border-radius: 9px;
	background-color: var(--inputbackgroundcolor);
}
.select2-container--focus span.select2-selection.select2-selection--single {
	border-bottom-color: var(--inputbordercolor) !important;
}
<?php } ?>
textarea {
	border-radius: 9px;
}
/* Disabled entries: filter Opacity(--disabled-opacity), widgets/_entries.scss:40 */
input:disabled, select:disabled, textarea:disabled {
	opacity: 0.5;
}

/* --- Popover lists of select2 and jQuery UI autocomplete: popover menu, popover_bg_color, radius $popover_radius 15px,
   shadow, padding 8px; options = modelbutton, min-height 32px, radius $menu_radius 9px, hover $selected_color,
   widgets/_popovers.scss:10-20, widgets/_menus.scss:134-144, _common.scss:10-13 --- */
.select2-dropdown {
	background-color: var(--dolibuntu-popover-bg);
	color: var(--dolibuntu-popover-fg);
	border: none !important;
	border-radius: 15px !important;
	box-shadow: 0 0 0 1px rgb(0 0 0 / 5%), 0 1px 5px 1px rgb(0 0 0 / 9%), 0 2px 14px 3px rgb(0 0 0 / 5%);
	padding: 8px;
	overflow: hidden;
}
.select2-results__option {
	border-radius: 9px;
}
.select2-container--default .select2-results__option--highlighted[aria-selected],
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
	background-color: color-mix(in srgb, currentColor 10%, transparent);
	color: inherit;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] span {
	color: inherit !important;
}
.select2-container--default .select2-search--dropdown .select2-search__field {
	border: 1px solid var(--inputbordercolor);
	border-radius: 9px;
	background-color: var(--inputbackgroundcolor);
}

/* --- Buttons: libadwaita button, widgets/_buttons.scss:17-60: min-height 24px + padding 5px, text buttons 17px on the
   sides (:69-72), radius $button_radius 9px, bold, no border; fill color-mix(currentColor 10%), hover 15%, active 30%;
   transition $button_transition, _common.scss:6-7. --- */
<?php if (!$dolibuntuButActionCustomised) { ?>
.butAction.butAction, .butActionRefused.butActionRefused, .butActionDelete.butActionDelete,
<?php } else { ?>
.butActionRefused.butActionRefused, .butActionDelete.butActionDelete,
<?php } ?>
.button:not(.bordertransp):not(.buttonpayment), .buttonCancel:not(.bordertransp):not(.buttonpayment), .buttonDelete:not(.bordertransp):not(.buttonpayment) {
	box-sizing: border-box;
	min-height: 34px;
	line-height: 24px;
	padding: 5px 17px;
	border: none !important;
	border-radius: 9px;
	text-transform: none !important;
	font-weight: 700 !important;
	box-shadow: none !important;
	transition: background 200ms cubic-bezier(0.25, 0.46, 0.45, 0.94), box-shadow 200ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
/* eldy rounds the form buttons with an id selector (#mainbody input.button: 4px) */
#mainbody input.button:not(.buttongen):not(.bordertransp), #mainbody a.button:not(.buttongen):not(.bordertransp) {
	border-radius: 9px;
}
.valuefield .button, .valuefieldcreate .button, .refidno .button, th .button, .button.smallpaddingimp, .buttongen {
	min-height: 0;
	line-height: normal;
}
/* Icon-only action buttons (clone, email, delete: label hidden with font-size 0) keep the 24px line */
.butAction .textbutton, .butAction .textbutton::before {
	vertical-align: top;
}
/* Normal buttons: card actions (.butAction), cancel buttons. GNOME applications show one suggested action at most: the
   card actions of Dolibarr are normal buttons, the submit button of a form is the suggested action. */
<?php if (!$dolibuntuButActionCustomised) { ?>
.butAction.butAction, .dropdown-holder > .butAction.butAction,
<?php } ?>
.button.button-cancel:not(.buttongen), .buttonCancel:not(.bordertransp):not(.buttonpayment), input.button.button-cancel {
	background: color-mix(in srgb, currentColor 10%, transparent) !important;
	color: var(--dolibuntu-fg) !important;
}
<?php if (!$dolibuntuButActionCustomised) { ?>
.butAction.butAction:hover, .dropdown-holder.open > .butAction.butAction,
<?php } ?>
.button.button-cancel:not(.buttongen):hover, .buttonCancel:not(.bordertransp):not(.buttonpayment):hover {
	background: color-mix(in srgb, currentColor 15%, transparent) !important;
}
<?php if (!$dolibuntuButActionCustomised) { ?>
.butAction.butAction:active,
<?php } ?>
.button.button-cancel:not(.buttongen):active, .buttonCancel:not(.bordertransp):not(.buttonpayment):active {
	background: color-mix(in srgb, currentColor 30%, transparent) !important;
}
/* Suggested action (submit buttons): accent_bg_color (--butactionbg) with accent_fg_color, active RGB(0 0 6 / 20%),
   widgets/_buttons.scss:155-178,220-227. libadwaita's hover lightens the fill (color-mix(currentColor 10%): white text
   at 3.9:1 / 4.2:1): it darkens it instead, with the colour of the active state at the strength of the hover,
   RGB(0 0 6 / 10%) (white text 5.4:1 / 5.7:1). */
.button:not(.bordertransp):not(.buttonpayment):not(.button-cancel):not(.buttonDelete):not(.buttongen),
#mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel),
#mainbody a.button:not(.buttongen):not(.bordertransp):not(.button-cancel) {
	background: var(--butactionbg) !important;
	color: var(--textbutaction) !important;
}
.button:not(.bordertransp):not(.buttonpayment):not(.button-cancel):not(.buttonDelete):not(.buttongen):hover,
#mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel):hover,
#mainbody a.button:not(.buttongen):not(.bordertransp):not(.button-cancel):hover {
	background: linear-gradient(rgb(0 0 6 / 10%), rgb(0 0 6 / 10%)), var(--butactionbg) !important;
}
.button:not(.bordertransp):not(.buttonpayment):not(.button-cancel):not(.buttonDelete):not(.buttongen):active,
#mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel):active,
#mainbody a.button:not(.buttongen):not(.bordertransp):not(.button-cancel):active {
	background: linear-gradient(rgb(0 0 6 / 20%), rgb(0 0 6 / 20%)), var(--butactionbg) !important;
}
/* Destructive action (delete buttons). libadwaita's .destructive-action (red text destructive_color on
   color-mix(currentColor 15%), hover 20%, active 35%, widgets/_buttons.scss:10-12,183-196) gives 3.0 to 4.8:1: drawn
   instead as an opaque button in libadwaita's destructive pair, destructive_bg_color with destructive_fg_color white,
   _colors.scss:12-13,83, with the states of the suggested action above (hover RGB(0 0 6 / 10%), active 20%):
   white text 4.83:1 or more in every state. */
.butActionDelete.butActionDelete, .butActionDelete:link, .butActionDelete:visited,
.buttonDelete:not(.bordertransp):not(.buttonpayment), .butActionDanger, .butActionDanger:link, .butActionDanger:visited, .buttonDanger {
	background: var(--dolibuntu-destructive-bg) !important;
	color: #ffffff !important;
}
.butActionDelete.butActionDelete:hover, .buttonDelete:hover:not(.nohover), .butActionDanger.butActionDanger:hover {
	background: linear-gradient(rgb(0 0 6 / 10%), rgb(0 0 6 / 10%)), var(--dolibuntu-destructive-bg) !important;
	box-shadow: none;
}
.butActionDelete.butActionDelete:active, .buttonDelete:active, .butActionDanger.butActionDanger:active {
	background: linear-gradient(rgb(0 0 6 / 20%), rgb(0 0 6 / 20%)), var(--dolibuntu-destructive-bg) !important;
}
/* Refused action: disabled button, filter Opacity(--disabled-opacity 50%), widgets/_buttons.scss:58-59 */
.butActionRefused.butActionRefused, .butActionNewRefused {
	background: color-mix(in srgb, currentColor 10%, transparent) !important;
	color: var(--dolibuntu-fg) !important;
	opacity: 0.5;
}
.butActionNewRefused {
	background: none !important;
}
/* Title buttons (view modes, "new"): flat buttons, hover $hover_color, selected $selected_color, widgets/_buttons.scss:233-260 */
a.btnTitle, .btnTitle {
	border: none !important;
	border-radius: 9px;
}
/* (currentColor of libadwaita = the text colour of the button: eldy colours these buttons with the link colour) */
.btnTitle:hover, a.btnTitle:hover {
	background-color: color-mix(in srgb, var(--dolibuntu-fg) 7%, transparent);
}
a.btnTitle.btnTitleSelected {
	background-color: color-mix(in srgb, var(--dolibuntu-fg) 10%, transparent);
}
/* Pagination: flat buttons */
.pagination li a, .pagination li span {
	border: none !important;
	border-radius: 9px;
}
.pagination li a:hover {
	background-color: color-mix(in srgb, var(--dolibuntu-fg) 7%, transparent);
}
.pagination li .active, .pagination li.pagination .active {
	background-color: color-mix(in srgb, var(--dolibuntu-fg) 10%, transparent);
}

/* --- Tabs = view switcher: flat toggle buttons, padding 2px 12px, radius $button_radius 9px, text in the window colour,
   hover $hover_color, checked $selected_color, widgets/_view-switcher.scss:1-27, widgets/_buttons.scss:233-260.
   eldy's underline of the active tab is removed. --- */
div.tabs {
	margin-bottom: 6px;
}
div.tab.tabactive, div.tab.tabunactive {
	border: none !important;
	border-radius: 9px;
	transition: background-color 200ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
div.tab.tabactive {
	background-color: color-mix(in srgb, currentColor 10%, transparent);
}
div.tab.tabactive:hover {
	background-color: color-mix(in srgb, currentColor 13%, transparent);
}
div.tab.tabunactive:hover {
	background-color: color-mix(in srgb, currentColor 7%, transparent);
}
a.tabunactive, div.tabunactive a.tab:link, div.tabunactive a.tab:visited, div.tabactive a.tab:link, div.tabactive a.tab:visited {
	color: var(--dolibuntu-fg) !important;
}
.tabactive, a.tab#active {
	border-bottom: none !important;
}
a.tab:link, a.tab:visited, a.tab:hover, a.tab#active {
	padding: 8px 12px;
	margin: 0;
	font-weight: 700 !important;
}

/* --- Popovers (top-menu dropdowns, user and bookmark menus): popover, popover_bg_color, radius $popover_radius 15px,
   shadow, widgets/_popovers.scss:10-20; items = modelbutton, radius $menu_radius 9px, min-height 32px, padding 0 12px,
   hover $selected_color, widgets/_menus.scss:134-144 --- */
.dropdown-menu, .dropdown-search, .dropdown-bookmark, .dropdown-quickadd {
	background-color: var(--dolibuntu-popover-bg);
	color: var(--dolibuntu-popover-fg);
	border: none !important;
	border-radius: 15px !important;
	box-shadow: 0 0 0 1px rgb(0 0 0 / 5%), 0 1px 5px 1px rgb(0 0 0 / 9%), 0 2px 14px 3px rgb(0 0 0 / 5%);
}
.dropdown-item {
	border-radius: 9px;
	min-height: 32px;
}
.dropdown-menu > .user-header, .dropdown-menu > .user-footer, .dropdown-menu > .bookmark-footer {
	background: transparent;
	color: inherit;
}
.dropdown-menu > .user-footer, .dropdown-menu > .bookmark-footer, .dropdown-menu > .user-body, .dropdown-body {
	border-top-color: color-mix(in srgb, currentColor 15%, transparent);
	border-bottom-color: color-mix(in srgb, currentColor 15%, transparent);
}
/* Footer buttons of the user menu = libadwaita buttons */
.user-footer .button-top-menu-dropdown {
	background-color: color-mix(in srgb, currentColor 10%, transparent);
	border: none;
	color: inherit;
	border-radius: 9px;
	font-weight: 700;
}
.user-footer .button-top-menu-dropdown:hover {
	background-color: color-mix(in srgb, currentColor 15%, transparent);
}
.dropdown-menu a.top-menu-dropdown-link {
	color: var(--colortextlink) !important;
}
.dropdown-item.active, .dropdown-item:hover, .dropdown-item:hover span::before, .dropdown-item:focus, .dropdown-item:focus span::before {
	background: color-mix(in srgb, currentColor 10%, transparent);
	color: inherit !important;
}

/* --- jQuery UI: menus and autocomplete = popover menus (above); highlighted item $selected_color; selected day of the
   date picker and active items = accent_bg_color with white text; dialogs = AdwDialog sheet: dialog_bg_color, radius
   $dialog_radius 15px, shadow and outline, widgets/_dialogs.scss:76-83, _common.scss:14 --- */
.ui-menu, ul.ui-autocomplete {
	background-color: var(--dolibuntu-popover-bg) !important;
	color: var(--dolibuntu-popover-fg);
	border: none !important;
	border-radius: 15px;
	box-shadow: 0 0 0 1px rgb(0 0 0 / 5%), 0 1px 5px 1px rgb(0 0 0 / 9%), 0 2px 14px 3px rgb(0 0 0 / 5%);
	padding: 8px;
}
.ui-menu .ui-menu-item-wrapper {
	border-radius: 9px;
}
.ui-menu .ui-state-active, .ui-menu .ui-state-focus, .ui-autocomplete .ui-state-active {
	background: color-mix(in srgb, currentColor 10%, transparent) !important;
	border-color: transparent !important;
	color: inherit !important;
}
.ui-state-active:not(.ui-menu-item-wrapper), .ui-widget-content .ui-state-active:not(.ui-menu-item-wrapper), .ui-widget-header .ui-state-active, a.ui-button:active, .ui-button:active, .ui-button.ui-state-active:hover {
	background: var(--dolibuntu-accent-bg);
	border-color: var(--dolibuntu-accent-bg);
	color: #ffffff !important;
}
/* :is(*, #dolibuntu) outranks eldy's dialog rules (up to 7 classes) without !important */
.ui-dialog:is(*, #dolibuntu) {
	background: var(--dolibuntu-dialog-bg) !important;
	color: var(--dolibuntu-dialog-fg);
	border: none !important;
	border-radius: 15px;
	box-shadow: 0 0 14px 2px rgb(0 0 6 / 3%), 0 0 5px 2px rgb(0 0 6 / 10%), 0 0 0 1px rgb(0 0 0 / 5%);
	outline: 1px solid var(--dolibuntu-window-outline);
	outline-offset: -1px;
	overflow: hidden;
}
.ui-widget-overlay {
	background: var(--dolibuntu-dimming);
	opacity: 1;
}
.ui-dialog .ui-dialog-titlebar {
	background: transparent;
	border: none;
	color: inherit;
}
.ui-dialog .ui-dialog-buttonpane {
	background: transparent;
	border-top: none;
}
/* The content and the button area take the dialog surface (eldy gives every .ui-widget-content the page colour) */
.ui-dialog .ui-dialog-content.ui-widget-content, .ui-dialog .ui-dialog-buttonpane.ui-widget-content {
	background: transparent !important;
	color: inherit !important;
}
.ui-dialog .ui-dialog-buttonpane button {
	border: none;
	border-radius: 9px;
	font-weight: 700;
	background: color-mix(in srgb, currentColor 10%, transparent);
	color: inherit;
	padding: 5px 17px;
	min-height: 34px;
}
.ui-dialog .ui-dialog-buttonpane button:hover {
	background: color-mix(in srgb, currentColor 15%, transparent);
}

/* --- Tooltips: tooltip, padding 6px 10px, radius 9px, border 1px $tooltip_border_color, widgets/_tooltip.scss:1-17
   (colours in the variables above). Links use accent_color of the dark variant (#ff9a6a, 6.0:1 on the tooltip over a white page). --- */
div.ui-tooltip.mytooltip {
	color: var(--tooltipfontcolor) !important;	/* eldy's .ui-widget-content forces --colortext */
	border: 1px solid rgb(255 255 255 / 10%) !important;
	border-radius: 9px;
	padding: 6px 10px;
	box-shadow: none;
}
div.ui-tooltip.mytooltip a, div.ui-tooltip.mytooltip a:visited {
	color: #ff9a6a;
}
