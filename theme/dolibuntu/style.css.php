<?php
/*
 * Dolibuntu dolibarr module
 * @file       theme/dolibuntu/style.css.php
 * @license    GPLv3
 *
 * Stylesheet of the Dolibuntu theme: an overlay on Dolibarr's eldy theme.
 * It runs eldy's own style.css.php (which loads main.inc.php, sends the CSS headers and prints the whole eldy CSS),
 * then prints Dolibuntu's CSS after it, so that Dolibuntu's rules win at equal specificity.
 * Mapping of eldy's variables to Yaru's colours, with sources: .agents/skills/dolibuntu/yaru-mapping.md.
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
$dolibuntuYaru = $dolibuntuReadThemeVars(__DIR__.'/theme_vars.inc.php');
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
 * from Dolibuntu's theme_vars.inc.php (single source, with their Yaru sources); the others are Yaru tokens with their
 * source next to them (gtk/src/default/gtk-4.0/ unless stated). null = not overridden in that variant.
 */
$dolibuntuY = static function (string $name) use ($dolibuntuYaru): string {
	return isset($dolibuntuYaru[$name]) ? (string) $dolibuntuYaru[$name] : '';
};
$dolibuntuVars = array(
	// Top menu = headerbar. Dark: darken($bg_color, 10%) drawn with lighten(…, 6%) = #222222, _common.scss:1537, _drawing.scss:374
	'colorbackhmenu1' => array($dolibuntuY('colorbackhmenu1'), '34,34,34', array('THEME_ELDY_TOPMENU_BACK1' => 'colorbackhmenu1')),
	// Text on the headerbar: $fg_color #3D3D3D / $porcelain #F7F7F7, _colors.scss:12
	'colortextbackhmenu' => array('61,61,61', '247,247,247', array('THEME_ELDY_TOPMENU_BACK1' => 'colorbackhmenu1')),
	// Left menu = sidebar: $bg_color #FAFAFA / lighten($jet, 8%) #2c2c2c, _tweaks.scss:2-4, _colors.scss:6-7,11
	'colorbackvmenu1' => array($dolibuntuY('colorbackvmenu1'), '44,44,44', array('THEME_ELDY_VERMENU_BACK1' => 'colorbackvmenu1')),
	'colortextbackvmenu' => array('61,61,61', '247,247,247', array('THEME_ELDY_VERMENU_BACK1' => 'colorbackvmenu1')),	// $fg_color
	'colorbackmobilemenu' => array('250,250,250', '44,44,44', array()),	// left menu on small screens: sidebar $bg_color
	// Body, cards and lists = view: $base_color #ffffff / lighten($jet, 6%) #272727, _colors.scss:9
	'colorbackbody' => array($dolibuntuY('colorbackbody'), '39,39,39', array('THEME_ELDY_BACKBODY' => 'colorbackbody')),
	'colorbacktabcard1' => array($dolibuntuY('colorbacktabcard1'), '39,39,39', array('THEME_ELDY_BACKTABCARD1' => 'colorbacktabcard1')),
	'colortextbacktab' => array('0,0,0', '255,255,255', array('THEME_ELDY_BACKTABCARD1' => 'colorbacktabcard1')),	// $text_color, _colors.scss:10
	'colorbacklineimpair1' => array($dolibuntuY('colorbacklineimpair1'), '39,39,39', array('THEME_ELDY_LINEIMPAIR1' => 'colorbacklineimpair1')),
	'colorbacklineimpair2' => array($dolibuntuY('colorbacklineimpair2'), '39,39,39', array('THEME_ELDY_LINEIMPAIR2' => 'colorbacklineimpair2')),
	'colorbacklinepair1' => array($dolibuntuY('colorbacklinepair1'), '39,39,39', array('THEME_ELDY_LINEPAIR1' => 'colorbacklinepair1')),
	'colorbacklinepair2' => array($dolibuntuY('colorbacklinepair2'), '39,39,39', array('THEME_ELDY_LINEPAIR2' => 'colorbacklinepair2')),
	// Row hover: transparentize($fg_color, 0.95) over the view, #313131 in dark, _common.scss:3350
	'colorbacklinepairhover' => array($dolibuntuY('colorbacklinepairhover'), '49,49,49', array('THEME_ELDY_USE_HOVER' => 'colorbacklinepairhover')),
	// Checked rows: rubberband fill transparentize(darken($selected_bg_color, 10%), 0.8) over the view, #462c23 in dark, _common.scss:144-147
	'colorbacklinepairchecked' => array($dolibuntuY('colorbacklinepairchecked'), '70,44,35', array('THEME_ELDY_USE_CHECKED' => 'colorbacklinepairchecked')),
	// List headers with their filter inputs, box titles: $menu_selected_color #ebebeb / lighten($bg_color, 6%) #3c3c3c, _colors.scss:27
	'colorbacktitle1' => array($dolibuntuY('colorbacktitle1'), '60,60,60', array('THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	// Break lines: window $bg_color #FAFAFA / #2c2c2c
	'colorbacklinebreak' => array($dolibuntuY('colorbacklinebreak'), '44,44,44', array('THEME_ELDY_LINEBREAK' => 'colorbacklinebreak')),
	// Table lines: mix($borders_color, $base_color, 80%) #d6d6d6 / mix($fg_color, $base_color, 20%) #515151, _common.scss:1755
	'colortopbordertitle1' => array($dolibuntuY('colortopbordertitle1'), '81,81,81', array('THEME_ELDY_TOPBORDER_TITLE1' => 'colortopbordertitle1')),
	// Titles: $fg_color #3D3D3D / #F7F7F7
	'colortexttitlenotab' => array($dolibuntuY('colortexttitlenotab'), '247,247,247', array('THEME_ELDY_TEXTTITLENOTAB' => 'colortexttitlenotab')),
	'colortexttitle' => array($dolibuntuY('colortexttitle'), '247,247,247', array('THEME_ELDY_TEXTTITLE' => 'colortexttitle', 'THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	'colortexttitlelink' => array($dolibuntuY('colortexttitlelink'), '247,247,247', array('THEME_ELDY_TEXTTITLELINK' => 'colortexttitlelink', 'THEME_ELDY_BACKTITLE1' => 'colorbacktitle1')),
	// Text: view $text_color black / white, _colors.scss:10
	'colortext' => array($dolibuntuY('colortext'), '255,255,255', array('THEME_ELDY_TEXT' => 'colortext')),
	'oddevencolor' => array('0,0,0', '255,255,255', array()),
	// Links: $link_color #ba2501 / #ff7e43 = optimize-contrast($bg_color, $accent_bg_color, 6 / 5.5), _colors.scss:85-86
	'colortextlink' => array($dolibuntuY('colortextlink'), '255,126,67', array('THEME_ELDY_TEXTLINK' => 'colortextlink')),
	'btncolortext' => array($dolibuntuY('colortextlink'), '255,126,67', array('THEME_ELDY_TEXTLINK' => 'colortextlink')),
	// Action buttons: orange accent bg optimised for white text, #d6421d / #d13c1c, common/accent-colors.scss.in:47,58-59
	'butactionbg' => array($dolibuntuY('butactionbg'), '209,60,28', array('THEME_ELDY_BTNACTION' => 'butactionbg', 'THEME_ELDY_TEXTBTNACTION' => 'textbutaction')),
	'textbutaction' => array($dolibuntuY('textbutaction'), '255,255,255', array('THEME_ELDY_BTNACTION' => 'butactionbg', 'THEME_ELDY_TEXTBTNACTION' => 'textbutaction')),
	// Entries: $base_color (dark: darken($base_color, 2%) #222222 for entries on views, _tweaks.scss:9-13), $borders_color #cccccc / #131313, _drawing.scss:53-57, _colors.scss:18
	'inputbackgroundcolor' => array('255,255,255', '34,34,34', array()),
	'inputbordercolor' => array('204,204,204', '19,19,19', array()),
	// Disabled entries: $insensitive_bg_color #fcfcfc / #2a2a2a, $insensitive_fg_color #9c9c9c / #929292, _colors.scss:54-55
	'inputbackgroundcolordisabled' => array('252,252,252', '42,42,42', array()),
	'inputcolordisabled' => array('156,156,156', '146,146,146', array()),
	// Borders of the statistics boxes: $borders_color #cccccc / #131313, _colors.scss:18
	'colorboxstatsborder' => array('204,204,204', '19,19,19', array()),
	// Chart background in dark mode: the view, $base_color #272727 (light: eldy's transparent value is kept)
	'dolgraphbg' => array(null, '39,39,39', array()),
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

?>

/* ============================================================================================================== */
/* Dolibuntu                                                                                                       */
/* ============================================================================================================== */

/* Colours: Yaru (Ubuntu's GNOME theme), light variant */
:root {
<?php $dolibuntuPrintVars(0); ?>
}

<?php
// Dark variant: same condition and wrapper as eldy's dark block ('' when dark mode is disabled)
$dolibuntuDarkMedia = '';
if (getDolGlobalInt('THEME_DARKMODEENABLED')) {
	$dolibuntuDarkMedia = (getDolGlobalInt('THEME_DARKMODEENABLED') != 2) ? '@media (prefers-color-scheme: dark)' : '@media not print';
}
if ($dolibuntuDarkMedia !== '') {
	print "/* Colours: Yaru, dark variant */\n";
	print $dolibuntuDarkMedia." {\n";
	print ":root {\n";
	$dolibuntuPrintVars(1);
	print "}\n";
	// eldy sets body and button text to #bbb in dark mode: Yaru view text is $text_color white, _colors.scss:10
	print "body, button {\n\tcolor: rgb(255, 255, 255);\n}\n";
	print "}\n";
}

/*
 * Components (stage B): Yaru shapes and states for eldy's components, after the colours above.
 * Yaru tokens that eldy has no CSS variable for are declared as --dolibuntu-* variables (light, then dark), so that
 * the rules below are written once. Every value is a constant of this file (nothing from a setting or the URL), with
 * its Yaru source; Yaru paths are relative to dev/yaru/gtk/src/default/gtk-4.0/ unless they start with common/.
 * "computed" = SCSS function applied exactly (see .agents/skills/dolibuntu/yaru-mapping.md, "Components").
 */
$dolibuntuTokens = array(
	// $fg_color: $inkstone / $porcelain, _colors.scss:12, _palette.scss:3,9
	'fg' => array('#3D3D3D', '#F7F7F7'),
	// $selected_bg_color = $accent_bg_color = $orange, _colors.scss:15, _palette.scss:25,40 (indicators, no text on it)
	'accent' => array('#E95420', '#E95420'),
	// Accent bg optimised for white text (selected items carrying text), common/accent-colors.scss.in:47,58-59
	'accent-bg' => array('#d6421d', '#d13c1c'),
	// $borders_color = darken($bg_color, 18% / 10%), _colors.scss:18
	'borders' => array('#cccccc', '#131313'),
	// $alt_borders_color = darken($bg_color, 24% / 18%), _colors.scss:19 (headerbar bottom border, _common.scss:1532-1534)
	'alt-borders' => array('#bdbdbd', '#000000'),
	// separator: lighten($borders_color, 5%), _common.scss:3309-3313 (computed)
	'separator' => array('#d9d9d9', '#202020'),
	// $menu_selected_color = darken / lighten($bg_color, 6%), _colors.scss:27
	'menu-selected' => array('#ebebeb', '#3c3c3c'),
	// .navigation-sidebar > row:hover = darken / lighten($menu_selected_color, 5%), _common.scss:3818-3820 (computed)
	'menu-hover' => array('#dedede', '#484848'),
	// popover background $menu_color = $bg_color / lighten($jet, 2%), _colors.scss:26 (computed)
	'menu' => array('#fafafa', '#1d1d1d'),
	// popover border transparentize(black, 0.77 / 0.25), _common.scss:1955
	'popover-border' => array('rgba(0, 0, 0, 0.23)', 'rgba(0, 0, 0, 0.75)'),
	// popover separator mix($bg_color, $borders_color, 30%), _common.scss:1978-1979 (computed)
	'popover-separator' => array('#dadada', '#1a1a1a'),
	// $focus_border_color = transparentize(lighten($accent_bg_color, 14%), 0.3), _colors.scss:79 (computed)
	'focus' => array('rgba(239, 134, 97, 0.7)', 'rgba(239, 134, 97, 0.7)'),
	// $alt_focus_border_color (focus ring of coloured buttons), _colors.scss:80
	'alt-focus' => array('rgba(255, 255, 255, 0.8)', 'rgba(255, 255, 255, 0.3)'),
	// $checkradio_bg_color = lighten($accent_bg_color, 5%) / $accent_bg_color, _colors.scss:74 (computed)
	'checkradio' => array('#eb6637', '#E95420'),
	// Button, $c = lighten($bg_color, 2%): normal lighten($c, 2% / 4%), hover darken($c, 2%) / lighten($c, 6%),
	// active darken($c, 14% / 9%), _drawing.scss:113-161 (computed)
	'button' => array('#ffffff', '#3c3c3c'),
	'button-hover' => array('#fafafa', '#414141'),
	'button-active' => array('#dbdbdb', '#1b1b1b'),
	// destructive-action: button(normal/hover/active, $destructive_color, white), $destructive_color = $red / darken($red, 10%),
	// _common.scss:744-760, _colors.scss:37, _drawing.scss:113-161, border _border_color() = darken($c, 20% / 15% on hover) (computed)
	'destructive' => array('#d0172d', '#ab1325'),
	'destructive-hover' => array('#be1529', '#b51427'),
	'destructive-active' => array('#870f1d', '#700c18'),
	'destructive-border' => array('#6b0c17', '#3d070d'),
	'destructive-border-hover' => array('#820e1c', '#540912'),
	// Placeholder = .dim-label: opacity $dim_label_opacity 0.55 of the entry text $text_color, _common.scss:225-228,341-344, _colors.scss:81
	'placeholder' => array('rgba(0, 0, 0, 0.55)', 'rgba(255, 255, 255, 0.55)'),
	// Scrollbar slider mix($fg_color, $bg_color, 60%) and trough $scrollbar_bg_color, _colors.scss:29-30 (computed)
	'scrollbar' => array('#898989', '#a6a6a6'),
	'scrollbar-trough' => array('#d4d4d4', '#2a2a2a'),
	// Text colours on the view. Light: $green, yellow accent text optimised for $bg_color, $red (theme_vars.inc.php).
	// Dark: accent text colours optimised for the dark $bg_color (common/accent-colors.scss.in:47-49, references.md):
	// viridian (the green accent nearest to $green), yellow and red; the light ones fall to 2.5-3.2:1 on the dark view.
	'text-success' => array('#0e8420', '#39ab76'),
	'text-warning' => array('#a36600', '#cc8b00'),
	'text-danger' => array('#c7162b', '#ff6276'),
	'text-olive' => array('#4b8501', '#6aa831'),
	// Grey status text: $slate (6.6:1 on white) / $silk (9.3:1 on the dark view), _palette.scss:4,10
	'text-dim' => array('#5D5D5D', '#CCCCCC'),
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

// Links: Yaru's visited colour only when the link colour is Yaru's (THEME_ELDY_TEXTLINK not customised)
$dolibuntuLinkCustomised = $dolibuntuIsCustomised('THEME_ELDY_TEXTLINK', 'colortextlink');

/*
 * Status badges. eldy prints them from its own theme_vars colours (badges.inc.php, _createStatusBadgeCss()): the same
 * classes are printed again with the Yaru colours of theme_vars.inc.php, with eldy's structure (border-only statuses
 * '0', '1b', '3', '4b', '5', '7', '10'). eldy's colour-blind rules (body[class*="colorblind-"] .badge-statusX) are more
 * specific and keep winning. Text colours: white on the filled Yaru colours (>= 4.5:1, see theme_vars.inc.php), else a
 * token above: status => array(token of the text, token of the .font-status text in dark mode or '' to keep the colour).
 */
$dolibuntuStatusText = array(
	'0' => array('text-dim', ''),
	'1' => array('#ffffff', 'text-warning'),
	'1b' => array('text-warning', 'text-warning'),
	'2' => array('#ffffff', 'text-olive'),
	'3' => array('text-warning', ''),
	'4' => array('#ffffff', 'text-success'),
	'4b' => array('text-success', 'text-success'),
	'5' => array('text-dim', ''),
	'6' => array('fg-light', ''),	// $silk badge: $inkstone text (6.8:1) in both variants
	'7' => array('text-success', 'text-success'),
	'8' => array('#ffffff', 'text-danger'),
	'9' => array('text-dim-light', ''),	// $porcelain badge: $slate text (6.2:1) in both variants
	'10' => array('text-dim', 'text-danger'),
	'11' => array('#ffffff', 'text-success'),
);
$dolibuntuBorderOnly = array('0', '1b', '3', '4b', '5', '7', '10');	// eldy badges.inc.php $TBadgeBorderOnly

/**
 * CSS value of a status text colour: a literal colour, or a token (with the two fixed light-only exceptions).
 *
 * @param string $text Colour or token name
 * @return string
 */
$dolibuntuStatusColor = static function (string $text) use ($dolibuntuTokens): string {
	if ($text === 'fg-light') {
		return $dolibuntuTokens['fg'][0];
	}
	if ($text === 'text-dim-light') {
		return $dolibuntuTokens['text-dim'][0];
	}
	return ($text !== '' && $text[0] === '#') ? $text : 'var(--dolibuntu-'.$text.')';
};

?>

/* Yaru tokens without an eldy variable: light variant */
:root {
<?php $dolibuntuPrintTokens(0); ?>
	/* Tooltips: transparentize(black, 0.2) with white text, _common.scss:4009-4020 */
	--tooltipbgcolor: rgba(0, 0, 0, 0.8);
	--tooltipfontcolor: #ffffff;
	/* eldy's secondary button colours (btn.inc.php): destructive-action and normal Yaru buttons */
	--butactiondeletebg: var(--dolibuntu-destructive);
	--butactioncancelbg: var(--dolibuntu-button);
	/* Scrollbars: Yaru slider and trough, _common.scss:2407-2432 */
	scrollbar-color: var(--dolibuntu-scrollbar) var(--dolibuntu-scrollbar-trough);
}
<?php
if ($dolibuntuDarkMedia !== '') {
	print "/* Yaru tokens: dark variant */\n";
	print $dolibuntuDarkMedia." {\n:root {\n";
	$dolibuntuPrintTokens(1);
	print "\tcolor-scheme: dark;\t/* native controls (unchecked boxes, lists of <select>) drawn for a dark page */\n";
	print "}\n}\n";
}
?>

/* --- Status and badge colours: Yaru colours of theme_vars.inc.php (eldy prints its own, badges.inc.php) --- */
<?php
foreach ($dolibuntuStatusText as $dolibuntuStatus => $dolibuntuText) {
	$dolibuntuStatus = (string) $dolibuntuStatus;	// PHP turns the keys '0'...'11' into integers
	$dolibuntuBg = $dolibuntuCssColor($dolibuntuY('badgeStatus'.$dolibuntuStatus));
	if ($dolibuntuBg === '') {
		continue;
	}
	$dolibuntuSel = '.badge-status'.$dolibuntuStatus;
	$dolibuntuTextColor = $dolibuntuStatusColor($dolibuntuText[0]);
	print $dolibuntuSel.', '.$dolibuntuSel.':focus, '.$dolibuntuSel.":hover {\n";
	print "\tcolor: ".$dolibuntuTextColor." !important;\n";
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
foreach (array('primary' => 'badgePrimary', 'secondary' => 'badgeSecondary', 'success' => 'badgeSuccess', 'danger' => 'badgeDanger', 'warning' => 'badgeWarning', 'info' => 'badgeInfo', 'light' => 'badgeLight', 'dark' => 'badgeDark') as $dolibuntuBadge => $dolibuntuVar) {
	$dolibuntuBg = $dolibuntuCssColor($dolibuntuY($dolibuntuVar));
	$dolibuntuBgHover = $dolibuntuCssColor(colorDarker($dolibuntuY($dolibuntuVar), 10));
	if ($dolibuntuBg === '' || $dolibuntuBgHover === '') {
		continue;
	}
	print '.badge-'.$dolibuntuBadge.($dolibuntuBadge === 'secondary' ? ', .tabs .badge, .liste_titre .badge:not(.nochangebackground)' : '')." {\n\tbackground-color: ".$dolibuntuBg.";\n}\n";
	print 'a.badge-'.$dolibuntuBadge.':focus, a.badge-'.$dolibuntuBadge.":hover {\n\tbackground-color: ".$dolibuntuBgHover.";\n";
	if ($dolibuntuBadge === 'warning') {
		print "\tcolor: #fff !important;\n";	// eldy darkens the text on hover; the Yaru warning badge carries white text
	}
	print "}\n";
}
$dolibuntuBg = $dolibuntuCssColor($dolibuntuY('badgeStatus4'));
if ($dolibuntuBg !== '') {
	print "td.amount.amountbadge, span.amount.amountbadge, div.amount.amountbadge, b.amount.amountbadge {\n\tbackground-color: ".$dolibuntuBg.";\n}\n";
}
?>
.text-success { color: var(--dolibuntu-text-success); }
.text-warning, .pictowarning { color: var(--dolibuntu-text-warning); }
.text-danger, .pictoerror { color: var(--dolibuntu-text-danger); }
<?php
if ($dolibuntuDarkMedia !== '') {
	// Dark: text colours of border-only badges and .font-statusX readable on the dark view
	print $dolibuntuDarkMedia." {\n";
	foreach ($dolibuntuStatusText as $dolibuntuStatus => $dolibuntuText) {
		if ($dolibuntuText[1] !== '') {
			print '.font-status'.$dolibuntuStatus." {\n\tcolor: var(--dolibuntu-".$dolibuntuText[1].") !important;\n}\n";
		}
	}
	print "}\n";
}
?>

/* --- Links: Yaru link states, _common.scss:1031-1059 --- */
<?php if (!$dolibuntuLinkCustomised) { ?>
/* Visited: $link_visited_color = darken($link_color, 10%) #871b01, _colors.scss:87-88 (computed). Light only: the dark
   value (#f96228) gives 4.2:1 on hovered and checked rows, so dark visited links keep $link_color. */
a:visited { color: #871b01; }
<?php if ($dolibuntuDarkMedia !== '') { ?>
<?php print $dolibuntuDarkMedia; ?> {
	a:visited { color: var(--colortextlink); }
}
<?php } ?>
<?php } ?>

/* --- Focus ring: focus-ring() mixin, 2px $focus_border_color, offset -2px (inward), _drawing.scss:12-25 --- */
a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible,
[tabindex]:focus-visible, .button:focus-visible, .butAction:focus-visible, .butActionRefused:focus-visible {
	outline: 2px solid var(--dolibuntu-focus);
	outline-offset: -2px;
}
/* Entries show the ring whenever they have the focus (focus-ring($focus-state: 'focus-within'), _common.scss:331) */
input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="image"]):not(.button):focus,
select:focus, textarea:focus,
.select2-container--focus .select2-selection, .select2-container--open .select2-selection {
	outline: 2px solid var(--dolibuntu-focus) !important;
	outline-offset: -2px;
}
/* Coloured buttons: $alt_focus_border_color, _common.scss:748 */
.butAction:focus-visible, .butActionDelete:focus-visible, .buttonDelete:focus-visible,
#mainbody input.button:not(.buttongen):not(.bordertransp):focus-visible, #mainbody a.button:not(.buttongen):not(.bordertransp):focus-visible {
	outline-color: var(--dolibuntu-alt-focus);
}

/* --- Check boxes and radio buttons: checked fill $checkradio_bg_color, _common.scss:2660-2680, _colors.scss:74 --- */
input[type="checkbox"], input[type="radio"] {
	accent-color: var(--dolibuntu-checkradio);
}

/* --- Headerbar (top menu): bottom border 1px $alt_borders_color, _common.scss:1529-1534. Drawn as an inset line so
   that the height of the top menu, which eldy uses for the sticky offsets, does not change. --- */
#id-top {
	box-shadow: inset 0 -1px 0 var(--dolibuntu-alt-borders);
}
<?php if ($dolibuntuDarkMedia !== '') { ?>
<?php print $dolibuntuDarkMedia; ?> {
	.side-nav-vert { border-bottom: none; }	/* eldy's #888 line in dark mode, replaced by the headerbar border */
}
<?php } ?>
/* Selected top-menu entry: eldy's white triangle becomes the Yaru notebook tab indicator, a 3px inset line in
   $selected_bg_color (hover: $borders_color), _common.scss:2177-2180, as menubar > item:selected (:2125-2135) */
li.tmenusel::after, li.tmenu:hover::after {
	left: 0;
	width: 100%;
	height: 3px;
	border: none;
	background-color: var(--dolibuntu-borders);
}
li.tmenusel::after {
	background-color: var(--dolibuntu-accent);
}

/* --- Sidebar (left menu): border-right 1px $borders_color, no shadow, _common.scss:3738-3752; separators between
   blocks: separator colour; hovered row: .navigation-sidebar > row:hover with radius $menu_margin 8px,
   _common.scss:3805-3820 (Dolibarr marks no selected left-menu entry, so the selected row style has no use) --- */
.side-nav {
	border-color: var(--dolibuntu-borders);	/* eldy draws only the end side (right, left in RTL) and the bottom */
	box-shadow: none;
}
div.blockvmenupair, div.blockvmenuimpair, div.blockvmenubookmarks, div.blockvmenuend {
	border-bottom-color: var(--dolibuntu-separator);
}
.vmenu div.menu_titre:hover, .vmenu div.menu_contenu:hover {
	background-color: var(--dolibuntu-menu-hover);
	border-radius: 8px;
}

/* --- Lists: row separators = tree/column-view lines (--colortopbordertitle1, see the colours above) instead of eldy's
   #f0f0f0, _common.scss:1755,3334-3337 --- */
.noborder > tbody > tr:nth-child(even):not(:last-of-type) td:not(.liste_titre),
.liste > tbody > tr:nth-child(even):not(:last-of-type) td:not(.liste_titre),
.noborder .oddeven.tagtr:nth-child(even):not(:last-of-type) .tagtd:not(.liste_titre),
.noborder > tbody > tr:nth-child(odd):not(:last-child) td:not(.liste_titre),
.liste > tbody > tr:nth-child(odd):not(:last-child) td:not(.liste_titre),
.noborder .oddeven.tagtr:nth-child(odd):not(:last-child) .tagtd:not(.liste_titre),
div.tabBar .fichecenter table.border>tbody>tr>td,
div.tabBar .fichecenter div.border div div.tagtd, div.tabBar div.border div div.tagtd {
	border-bottom-color: var(--colortopbordertitle1);	/* eldy: #E0E0E0 on the field lines of cards */
}
/* Second-level list title: eldy paints it with the top-menu colour and white text; text follows the headerbar */
.liste_titre2 {
	color: var(--colortextbackhmenu);
}
hr {
	border-top-color: var(--dolibuntu-separator);
}
fieldset {
	border-color: var(--dolibuntu-borders) !important;
}

/* --- Placeholders: .dim-label of the entry text, _common.scss:225-228,341-344 --- */
.placeholder, select.placeholder, ::placeholder {
	color: var(--dolibuntu-placeholder);
}
::-webkit-input-placeholder {	/* separate rule: a browser that does not know this selector drops the whole rule */
	color: var(--dolibuntu-placeholder);
}

/* --- Entries (inputs, selects, text areas, select2): Yaru entry, _common.scss:319-331, _drawing.scss:53-57:
   border 1px $borders_color on every side, radius $button_radius 6px, background $base_color (--inputbackgroundcolor);
   focus = the ring above, the border keeps its colour. eldy's heights and paddings are kept (list filters are dense).
   Only with the setting "border on input fields" (THEME_SHOW_BORDER_ON_INPUT, on by default since Dolibarr 25): when
   it is off, eldy's underlined fields stay. --- */
<?php if (getDolGlobalString('THEME_SHOW_BORDER_ON_INPUT')) { ?>
input:where(:not([type="checkbox"]):not([type="radio"]):not([type="image"])), input.flat:where(:not([type="checkbox"]):not([type="radio"])),
textarea, textarea.flat, form.flat select, select, select.flat, .dataTables_length label select {
	border: 1px solid var(--inputbordercolor);
	border-radius: 6px;
}
.liste_titre input:not(#search_component_params_input):not(.select2-search__field):not(.value-input):not(#dateone), .liste_titre select {
	border-width: 1px !important;
	border-color: var(--inputbordercolor) !important;
}
/* eldy's focus rule (border-bottom #666, square bottom corners) has an id in its :not(): :is(*, #d#d) outranks it */
input:not(.button):not([type="submit"]):not([type="button"]):focus:is(*, #dolibuntu#dolibuntu), select:focus:is(*, #dolibuntu#dolibuntu), textarea:focus:is(*, #dolibuntu#dolibuntu),
.select2-container--focus span.selection span.select2-selection:is(*, #dolibuntu#dolibuntu) {
	border-color: var(--inputbordercolor) !important;
	border-radius: 6px !important;
}
.select2-container--default .select2-selection--single:not(.selectwidget),
.select2-container--default .select2-selection--multiple,
.liste_titre .select2-container--default .select2-selection--single:not(.selectwidget),
.liste_titre .select2-container--default .select2-selection--multiple {
	border: 1px solid var(--inputbordercolor);
	border-radius: 6px;
}
.select2-container--focus span.select2-selection.select2-selection--single {
	border-bottom-color: var(--inputbordercolor) !important;
}
/* Open select2: square corners on the side of its list, as in select2's own theme */
.select2-container--open.select2-container--below .select2-selection {
	border-bottom-left-radius: 0 !important;
	border-bottom-right-radius: 0 !important;
}
.select2-container--open.select2-container--above .select2-selection {
	border-top-left-radius: 0 !important;
	border-top-right-radius: 0 !important;
}
<?php } ?>
textarea {
	border-radius: 6px;
}
/* select2 list: popover menu colours, $menu_color with a $borders_color border, hovered option = popover.menu
   modelbutton:selected, $menu_selected_color with $text_color, _common.scss:2101-2110 */
.select2-dropdown {
	background-color: var(--dolibuntu-menu);
	border-color: var(--dolibuntu-borders);
}
.select2-container--default .select2-results__option--highlighted[aria-selected],
.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
	background-color: var(--dolibuntu-menu-selected);
	color: var(--colortext);
}
.select2-container--default .select2-results__option--highlighted[aria-selected] span {
	color: inherit !important;
}

/* --- Buttons: Yaru button, _common.scss:536-544, text-button padding 16px (:623-626), min-height 24px + 2 x 4px +
   2 x 1px border = 34px, radius $button_radius 6px, transition $button_transition (:5,10); labels are neither bold nor
   upper case; no shadow (_drawing.scss:136-161). Colours: _drawing.scss button(). --- */
.butAction.butAction, .butActionRefused.butActionRefused, .butActionDelete.butActionDelete,
.button:not(.bordertransp):not(.buttonpayment), .buttonCancel:not(.bordertransp):not(.buttonpayment), .buttonDelete:not(.bordertransp):not(.buttonpayment) {
	box-sizing: border-box;
	min-height: 34px;
	line-height: 24px;
	padding: 4px 16px;
	border: 1px solid var(--dolibuntu-borders);
	border-radius: 6px;
	text-transform: none !important;
	font-weight: normal !important;
	transition: all 200ms cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.valuefield .button, .valuefieldcreate .button, .refidno .button, th .button, .button.smallpaddingimp, .buttongen {
	min-height: 0;
	line-height: normal;
}
/* Icon-only action buttons (clone, email, delete: label hidden with font-size 0) keep the 24px line */
.butAction .textbutton, .butAction .textbutton::before {
	vertical-align: top;
}
/* Normal button: bg lighten($c, 2%), border $borders_color, text $fg_color; hover darken($c, 2%), active darken($c, 14%) */
.button:not(.bordertransp):not(.buttonpayment), .buttonCancel:not(.bordertransp):not(.buttonpayment),
.button.button-cancel:not(.buttongen) {
	background: var(--dolibuntu-button) !important;
	color: var(--dolibuntu-fg) !important;
	border: 1px solid var(--dolibuntu-borders);
}
.button:hover:not(.nohover), .button.button-cancel:hover:not(.buttongen), input.button:hover {
	background: var(--dolibuntu-button-hover) !important;
	box-shadow: none;
}
.button:active:not(.nohover), .button.button-cancel:active:not(.buttongen) {
	background: var(--dolibuntu-button-active) !important;
}
.button:focus, .buttonDelete:focus {
	box-shadow: none;
}
/* Action buttons (.butAction, main form buttons): eldy's --butactionbg (Yaru accent, or THEME_ELDY_BTNACTION) drawn as a
   Yaru coloured button with --textbutaction: border darken($c, 20%), hover darken($c, 2%) with border darken($c, 15%),
   active darken($c, 14% / 9%), _drawing.scss:113-161 (relative colours give SCSS darken() exactly). The colour is used
   as is, without Yaru's lighten($c, 2%), and hover uses the light rule in dark mode too: both would bring white text
   under 4.5:1 (4.2 and 4.0:1). */
.butAction.butAction, #mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel), #mainbody a.button:not(.buttongen):not(.bordertransp):not(.button-cancel) {
	background: var(--butactionbg) !important;
	color: var(--textbutaction) !important;
	border: 1px solid hsl(from var(--butactionbg) h s calc(l - 20));
}
.butAction.butAction:hover, .dropdown-holder.open > .butAction.butAction,
#mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel):hover, #mainbody a.button:not(.buttongen):not(.bordertransp):not(.button-cancel):hover {
	background: hsl(from var(--butactionbg) h s calc(l - 2)) !important;
	border-color: hsl(from var(--butactionbg) h s calc(l - 15));
	box-shadow: none;
}
.butAction.butAction:active, #mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel):active {
	background: hsl(from var(--butactionbg) h s calc(l - 14)) !important;
}
.butAction.butActionDanger:hover {
	box-shadow: none;
}
/* Destructive action (delete buttons): destructive-action with white text (5.5:1 / 7.4:1) */
.butActionDelete.butActionDelete, .butActionDelete:link, .butActionDelete:visited, .butActionDelete:hover, .butActionDelete:active,
.buttonDelete:not(.bordertransp):not(.buttonpayment), .butActionDanger, .butActionDanger:link, .butActionDanger:visited, .buttonDanger {
	background: var(--dolibuntu-destructive) !important;
	color: #ffffff !important;
	border: 1px solid var(--dolibuntu-destructive-border);
}
.butActionDelete.butActionDelete:hover, .buttonDelete:hover:not(.nohover), .butActionDanger.butActionDanger:hover {
	background: var(--dolibuntu-destructive-hover) !important;
	border-color: var(--dolibuntu-destructive-border-hover);
	box-shadow: none;
}
.butActionDelete.butActionDelete:active, .buttonDelete:active, .butActionDanger.butActionDanger:active {
	background: var(--dolibuntu-destructive-active) !important;
}
/* Refused action: insensitive button, $insensitive_bg_color / $insensitive_fg_color / $borders_color, _drawing.scss:163-170 */
.butActionRefused.butActionRefused, .butActionNewRefused {
	background: var(--inputbackgroundcolordisabled);
	color: var(--inputcolordisabled) !important;
	border-color: var(--dolibuntu-borders);
	opacity: 1;
}
.butActionNewRefused {
	background: none;
}
/* Title buttons (view modes, "new"): flat buttons, outlined like a Yaru button when selected or hovered */
a.btnTitle.btnTitleSelected, .btnTitle:hover, a.btnTitle:hover {
	border-color: var(--dolibuntu-borders);
	border-radius: 6px;
}
<?php if ($dolibuntuDarkMedia !== '') { ?>
<?php print $dolibuntuDarkMedia; ?> {
	.butAction.butAction:active, #mainbody input.button:not(.buttongen):not(.bordertransp):not(.button-cancel):active {
		background: hsl(from var(--butactionbg) h s calc(l - 9)) !important;
	}
	:root {
		--butactiondeletebg: var(--dolibuntu-destructive);
		--butactioncancelbg: var(--dolibuntu-button);
	}
}
<?php } ?>

/* --- Tabs: Yaru notebook tabs, _common.scss:2161-2180,2284-2320: text $fg_color, checked tab underlined 3px with
   $selected_bg_color, hovered tab underlined 3px with $borders_color --- */
a.tabunactive, div.tabunactive a.tab:link, div.tabunactive a.tab:visited, div.tabactive a.tab:link, div.tabactive a.tab:visited {
	color: var(--dolibuntu-fg) !important;
}
.tabactive, a.tab#active {
	border-bottom: 3px solid var(--dolibuntu-accent) !important;
}
div.tabunactive:hover {
	box-shadow: inset 0 -3px 0 var(--dolibuntu-borders);
}

/* --- Popovers and menus (top-menu dropdowns): popover.background > contents, _common.scss:1949-1972 ($menu_color,
   1px border, shadow 0 1px 2px transparentize(black, 0.7), radius $popover_radius 15px); items = popover.menu
   modelbutton, _common.scss:2101-2110 (radius $menu_margin 8px, hover $menu_selected_color with $text_color) --- */
.dropdown-menu, .dropdown-search, .dropdown-bookmark, .dropdown-quickadd {
	background-color: var(--dolibuntu-menu);
	border: 1px solid var(--dolibuntu-popover-border);
	border-radius: 15px !important;
	box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
}
.dropdown-item {
	border-radius: 8px;
}
/* User and bookmark menus: header, body and footer on the popover background, separated by the popover separator;
   footer buttons = normal Yaru buttons; links in eldy's PHP link colour = the Yaru link colour */
.dropdown-menu > .user-header, .dropdown-menu > .user-footer, .dropdown-menu > .bookmark-footer {
	background: transparent;
	color: var(--colortext);
}
.dropdown-menu > .user-footer, .dropdown-menu > .bookmark-footer, .dropdown-menu > .user-body, .dropdown-body {
	border-top-color: var(--dolibuntu-popover-separator);
	border-bottom-color: var(--dolibuntu-popover-separator);
}
.user-footer .button-top-menu-dropdown {
	background-color: var(--dolibuntu-button);
	border-color: var(--dolibuntu-borders);
	color: var(--dolibuntu-fg);
	border-radius: 6px;
}
.user-footer .button-top-menu-dropdown:hover {
	background-color: var(--dolibuntu-button-hover);
}
.dropdown-menu a.top-menu-dropdown-link {
	color: var(--colortextlink) !important;
}
.dropdown-item.active, .dropdown-item:hover, .dropdown-item:hover span::before, .dropdown-item:focus, .dropdown-item:focus span::before {
	background: var(--dolibuntu-menu-selected);
	color: var(--colortext) !important;
}

/* --- jQuery UI: highlighted = $menu_selected_color (eldy's --colorbacktitle1), active/selected (date picker day,
   autocomplete item) = %selected_items, accent with white text (_common.scss:4302-4310), with the accent optimised
   for white text (4.5:1 / 4.8:1) instead of #E95420 (3.6:1) --- */
.ui-state-active, .ui-widget-content .ui-state-active, .ui-widget-header .ui-state-active, a.ui-button:active, .ui-button:active, .ui-button.ui-state-active:hover {
	background: var(--dolibuntu-accent-bg);
	border-color: var(--dolibuntu-accent-bg);
	color: #ffffff !important;
}

/* --- Tooltips: Yaru tooltip, _common.scss:4009-4024 (colours in the variables above; border $tooltip_borders_color,
   radius $window_radius 15px). Links use the Yaru dark link colour #ff7e43 (5.0:1 on the tooltip over a white page). --- */
div.ui-tooltip.mytooltip {
	color: var(--tooltipfontcolor) !important;	/* eldy's .ui-widget-content forces --colortext */
	border: 1px solid rgba(255, 255, 255, 0.1) !important;
	border-radius: 15px;
	box-shadow: none;
}
div.ui-tooltip.mytooltip a, div.ui-tooltip.mytooltip a:visited {
	color: #ff7e43;
}

/* --- Info boxes (home dashboard): Yaru frame border, 1px $borders_color, _common.scss:3250-3252, drawn as a ring
   instead of eldy's drop shadow (no change of size) --- */
.info-box {
	box-shadow: 0 0 0 1px var(--dolibuntu-borders);
}
