<?php
/*
 * Dolibuntu dolibarr module
 * @file       core/modules/modDolibuntu.class.php
 * @license    GPLv3
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	http_response_code(403);
	exit('Access Forbidden');
}

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module Dolibuntu
 */
class modDolibuntu extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		// Provisional number in the free development range (500000+): to replace before publication
		$this->numero = 500100;
		$this->rights_class = 'dolibuntu';
		$this->family = 'interface';
		$this->module_position = '50';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "Dolibarr theme in the style of GNOME applications";
		$this->version = '0.1';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'fa-palette';

		$this->dirs = array();
		$this->config_page_url = array();

		$this->depends = array();
		$this->requiredby = array();
		$this->langfiles = array("dolibuntu@dolibuntu");

		// Dolibarr 25 is the first version that finds theme_vars.inc.php in a module theme (dol_getThemeFilePath())
		$this->phpmin = array(8, 2);
		$this->need_dolibarr_version = array(25, -3);

		// The theme lives in theme/dolibuntu/: its name must equal the module name for img_picto() to find its images
		$this->module_parts = array(
			'theme' => 1,
		);

		$this->const = array();
		$this->rights = array();
		$this->menu = array();
	}

	/**
	 * Disable the module. Dolibarr has no fallback when the selected theme disappears (the page links to a missing
	 * stylesheet), so a real disable puts eldy back wherever Dolibuntu was the global theme and removes the personal
	 * choice of the users who had chosen it (they then follow the global theme).
	 *
	 * @param string $options Options when disabling module ('' for a real disable; 'newboxdefonly' or 'noboxes'
	 *                        when Dolibarr only reloads the module, in which case the theme settings are kept)
	 * @return int            1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		if ($options === '') {
			$sql[] = "UPDATE ".$this->db->prefix()."const SET value = 'eldy' WHERE name = 'MAIN_THEME' AND value = 'dolibuntu'";
			$sql[] = "DELETE FROM ".$this->db->prefix()."user_param WHERE param = 'MAIN_THEME' AND value = 'dolibuntu'";
		}

		return $this->_remove($sql, $options);
	}
}
