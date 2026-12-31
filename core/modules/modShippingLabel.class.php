<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	exit;	// Opened by its URL
}

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descriptor of the ShippingLabel module.
 */
class modShippingLabel extends DolibarrModules
{
	/**
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;

		// Picked at random above 500000, the range that Dolibarr leaves free. Do not change it: it identifies the module.
		// https://wiki.dolibarr.org/index.php/List_of_modules_id
		$this->numero = 892299;
		$this->rights_class = 'shippinglabel';
		$this->family = 'products';
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = 'ModuleShippingLabelDesc';
		$this->editor_name = 'Dites Telecom';
		$this->editor_url = '';
		$this->version = '1.2.1';
		// Read by Dolibarr when an administrator looks for updates. Attached to each release by .github/workflows/release.yml.
		$this->url_last_version = 'https://github.com/Dites-Telecom/dolibarr-shipping-label/releases/latest/download/version.txt';
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);
		$this->picto = 'dklabel.svg@shippinglabel';

		$this->module_parts = array('hooks' => array('expeditioncard', 'thirdpartycard', 'contactcard', 'thirdpartycontact'));
		$this->dirs = array('/shippinglabel/templates');
		$this->config_page_url = array('setup.php@shippinglabel');
		$this->depends = array('modExpedition');
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('shippinglabel@shippinglabel');
		$this->phpmin = array(8, 1);
		$this->need_dolibarr_version = array(24, 0);
		$this->need_javascript_ajax = 1;

		// Added only when missing, and kept when the module is disabled (last value = 0).
		$this->const = array(
			array('SHIPPINGLABEL_PRINTER', 'chaine', 'Brother QL-700', '', 0, 'current', 0),
			array('SHIPPINGLABEL_COPIES', 'chaine', '1', '', 0, 'current', 0),
			array('SHIPPINGLABEL_AUTOCUT', 'chaine', '1', '', 0, 'current', 0),
		);
		$this->tabs = array();
		$this->boxes = array();
		$this->rights = array();
		$this->menu = array(
			array(
				'fk_menu' => 'fk_mainmenu=tools',
				'type' => 'left',
				'titre' => 'ShippingLabelPage',
				'prefix' => img_picto('', 'printer', 'class="paddingright pictofixedwidth"'),
				'mainmenu' => 'tools',
				'leftmenu' => 'shippinglabel',
				'url' => '/shippinglabel/labels.php?mainmenu=tools&leftmenu=shippinglabel',
				'langs' => 'shippinglabel@shippinglabel',
				'position' => 201,	// After the barcodes
				'enabled' => 'isModEnabled("shippinglabel")',
				'perms' => '1',
				'target' => '',
				'user' => 0,	// Internal users
			),
		);
	}

	/**
	 * Called when the module is enabled.
	 *
	 * @param string $options Options
	 * @return int 1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
			global $langs;
			$langs->load('shippinglabel@shippinglabel');
			$this->error = $langs->trans('ShippingLabelErrorPhpExtensions');
			return 0;
		}

		$result = $this->_init(array(), $options);
		if ($result > 0) {
			dol_include_once('/shippinglabel/class/shippinglabeltemplates.class.php');
			$templates = new ShippingLabelTemplates($this->db);
			if ($templates->activateInitialTemplate() < 0) {
				$this->error = $templates->error;
				return 0;
			}
		}
		return $result;
	}

	/**
	 * Called when the module is disabled. Settings and templates are kept.
	 *
	 * @param string $options Options
	 * @return int 1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		return $this->_remove(array(), $options);
	}
}
