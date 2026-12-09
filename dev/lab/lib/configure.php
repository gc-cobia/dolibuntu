<?php
/*
 * Lab Dolibuntu : configuration de base de Dolibarr après l'installation, activation des modules et choix du thème
 * de toute l'instance (MAIN_THEME, comme Accueil > Configuration > Affichage).
 * Lancé par dev/lab/up.sh avec le PHP local (dev/php/php), jamais par le serveur web.
 *
 * Usage : php configure.php <htdocs Dolibarr> <login admin> <thème> [<module>...]
 * Exemple : php configure.php dev/lab/var/dolibarr/htdocs admin dolibuntu modDolibuntu
 */

if (PHP_SAPI !== 'cli') {
	echo "Ce script se lance en ligne de commande.\n";
	exit(1);
}
if ($argc < 4) {
	echo "Usage : php ".basename(__FILE__)." <htdocs Dolibarr> <login admin> <thème> [<module>...]\n";
	exit(1);
}

define('NOSESSION', '1');
define('NOREQUIREMENU', '1');
define('NOREQUIREHTML', '1');

$htdocs = rtrim($argv[1], '/');
$adminLogin = $argv[2];
$theme = $argv[3];
$modules = array_slice($argv, 4);

require_once $htdocs.'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';

/** @var DoliDB $db */
/** @var Conf $conf */
/** @var User $user */

$user->fetch(0, $adminLogin);
if (empty($user->id)) {
	echo "❌ Utilisateur administrateur introuvable : ".$adminLogin."\n";
	exit(1);
}
$user->loadRights();
$error = 0;

// Société du lab : sans nom ni pays, Dolibarr signale une configuration obligatoire incomplète dans le menu
if (getDolGlobalString('MAIN_INFO_SOCIETE_NOM') === '') {
	dolibarr_set_const($db, 'MAIN_INFO_SOCIETE_NOM', 'Dolibuntu Lab', 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'MAIN_INFO_SOCIETE_COUNTRY', '1:FR:France', 'chaine', 0, '', $conf->entity);
	dolibarr_set_const($db, 'MAIN_MONNAIE', 'EUR', 'chaine', 0, '', $conf->entity);
	echo "✅ Société du lab configurée (France, EUR)\n";
}

foreach ($modules as $module) {
	// modDolibuntu -> dolibuntu
	$key = strtolower(preg_replace('/^mod/', '', $module));
	if (isModEnabled($key)) {
		echo "✅ Module ".$module." déjà actif\n";
		continue;
	}
	$result = activateModule($module);
	if (!empty($result['errors'])) {
		$error++;
		echo "❌ Activation de ".$module." impossible : ".implode(' ; ', $result['errors'])."\n";
		continue;
	}
	echo "✅ Module ".$module." activé\n";
}

// Thème de toute l'instance (up.sh a vérifié qu'il existe). Un thème choisi par l'utilisateur dans sa fiche
// l'emporterait, mais le lab n'en définit pas.
if (getDolGlobalString('MAIN_THEME') === $theme) {
	echo "✅ Thème ".$theme." déjà choisi\n";
} else {
	dolibarr_set_const($db, 'MAIN_THEME', $theme, 'chaine', 0, '', $conf->entity);
	echo "✅ Thème ".$theme." choisi pour toute l'instance\n";
}

exit($error ? 1 : 0);
