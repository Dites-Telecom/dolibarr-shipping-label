<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	exit;	// Opened by its URL
}

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/functions2.lib.php';
require_once __DIR__.'/lbxfile.class.php';

/**
 * Manages the label templates of the current entity.
 *
 * A template is a .lbx file. Shipped templates are read-only in the module directory. Uploaded ones go
 * to the documents directory, which wins when both hold the same name. As for Dolibarr document
 * templates, a row in llx_document_model means "enabled" and a constant names the default.
 */
class ShippingLabelTemplates
{
	const TYPE = 'shippinglabel';
	const DEFAULT_CONST = 'SHIPPINGLABEL_ADDON_LBX';
	const BY_ROLL_CONST = 'SHIPPINGLABEL_BY_ROLL';
	const ROLL_DEFAULTS_CONST = 'SHIPPINGLABEL_ROLL_DEFAULTS';	// JSON: name of the template by number of roll
	const INITIAL = 'DK-22205';
	const MAX_NAME_LENGTH = 50;	// Size of llx_document_model.nom
	const NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9 ._-]*$/D';

	/** @var string Last error */
	public $error = '';
	/** @var DoliDB */
	private $db;
	/** @var string */
	private $shippedDir;
	/** @var string */
	private $uploadDir;

	/**
	 * @param DoliDB $db         Database handler
	 * @param string $shippedDir Directory of shipped templates (tests only)
	 */
	public function __construct($db, $shippedDir = '')
	{
		global $conf;

		$this->db = $db;
		$this->shippedDir = $shippedDir ? $shippedDir : dirname(__DIR__).'/templates';
		// $conf->shippinglabel does not exist yet while the module is being enabled.
		$this->uploadDir = DOL_DATA_ROOT.($conf->entity > 1 ? '/'.((int) $conf->entity) : '').'/shippinglabel/templates';
	}

	/**
	 * @return string Name of the default template
	 */
	public function getDefault()
	{
		return getDolGlobalString(self::DEFAULT_CONST);
	}

	/**
	 * @return string[] Names of the enabled templates whose file exists, sorted
	 */
	public function getEnabledNames()
	{
		$models = getListOfModels($this->db, self::TYPE);
		$names = is_array($models) ? array_map('strval', array_keys($models)) : array();
		return array_values(array_intersect($this->getNames(), $names));
	}

	/**
	 * @return string[] Names of all templates, sorted
	 */
	public function getNames()
	{
		$names = array_unique(array_merge($this->listDir($this->shippedDir), $this->listDir($this->uploadDir)));
		natcasesort($names);
		return array_values($names);
	}

	/**
	 * @return array<string,array{name:string,origin:string,enabled:bool,default:bool,file:?LbxFile}> Templates by name
	 */
	public function getAll()
	{
		$enabled = $this->getEnabledNames();
		$list = array();
		foreach ($this->getNames() as $name) {
			try {
				$file = new LbxFile($this->getPath($name));
			} catch (ShippingLabelException $e) {
				$file = null;	// Damaged on disk: still listed, so that it can be replaced
			}
			$list[$name] = array(
				'name' => $name,
				'origin' => $this->getOrigin($name),
				'enabled' => in_array($name, $enabled, true),
				'default' => $name === $this->getDefault(),
				'file' => $file,
			);
		}
		return $list;
	}

	/**
	 * @param string $name Template name
	 * @return string 'shipped', 'modified' (shipped, then replaced by an upload) or 'uploaded'
	 */
	public function getOrigin($name)
	{
		$this->checkExists($name);
		if (!in_array($name, $this->listDir($this->shippedDir), true)) {
			return 'uploaded';
		}
		return in_array($name, $this->listDir($this->uploadDir), true) ? 'modified' : 'shipped';
	}

	/**
	 * Returns the file in use for a template. The name is compared to the list, never trusted as a path.
	 *
	 * @param string $name Template name
	 * @return string Full path
	 */
	public function getPath($name)
	{
		$dir = $this->getOrigin($name) === 'shipped' ? $this->shippedDir : $this->uploadDir;
		return $dir.'/'.$name.'.lbx';
	}

	/**
	 * Enables the initial template, on the very first activation of the module only.
	 *
	 * @return int 1 if done, 0 if there was nothing to do, -1 if KO
	 */
	public function activateInitialTemplate()
	{
		if ($this->getDefault() !== '') {
			return 0;
		}
		try {
			$this->setDefault(self::INITIAL);
		} catch (ShippingLabelException $e) {
			$this->error = $e->getMessage();
			return -1;
		}
		return 1;
	}

	/**
	 * @param string $name Template name
	 * @return void
	 */
	public function enable($name)
	{
		$this->checkExists($name);
		if (!in_array($name, $this->getEnabledNames(), true)) {
			// Remove a possible leftover first: the name is unique in the table.
			if (delDocumentModel($name, self::TYPE) < 0 || addDocumentModel($name, self::TYPE) < 0) {
				throw new ShippingLabelException('ShippingLabelErrorSave');
			}
		}
	}

	/**
	 * @param string $name Template name
	 * @return void
	 */
	public function disable($name)
	{
		$this->checkExists($name);
		$this->checkNotDefault($name);
		$roll = $this->isByRoll() ? array_search($name, $this->getRollDefaults(), true) : false;
		if ($roll !== false) {
			throw new ShippingLabelException('ShippingLabelErrorIsRollDefault', array($this->getRolls()[$roll]['name']));
		}
		if (delDocumentModel($name, self::TYPE) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
	}

	/**
	 * Makes a template the default one, and enables it.
	 *
	 * @param string $name Template name
	 * @return void
	 */
	public function setDefault($name)
	{
		$this->enable($name);
		$this->saveConst(self::DEFAULT_CONST, $name);
	}

	/**
	 * @return bool True if the template follows the roll in the printer
	 */
	public function isByRoll()
	{
		return (bool) getDolGlobalInt(self::BY_ROLL_CONST);
	}

	/**
	 * @param bool $byRoll True to follow the roll in the printer. The default templates of the rolls are kept.
	 * @return void
	 */
	public function setByRoll($byRoll)
	{
		$this->saveConst(self::BY_ROLL_CONST, $byRoll ? '1' : '0');
	}

	/**
	 * @return array<int,array{name:string,templates:string[]}> Rolls of the enabled templates by number, as plain text
	 */
	public function getRolls()
	{
		global $langs;

		$rolls = array();
		foreach ($this->getAll() as $name => $template) {
			if ($template['enabled'] && $template['file'] && $template['file']->format > 0) {
				$id = ShippingLabelRoll::getId($template['file']->format);
				$rolls[$id]['name'] = $rolls[$id]['name'] ?? $template['file']->getRollName($langs);
				$rolls[$id]['templates'][] = (string) $name;
			}
		}
		return $rolls;
	}

	/**
	 * Ignores a template that has been disabled, or replaced by a file made for another roll, since it was chosen.
	 *
	 * @return array<int,string> Default template by number of roll
	 */
	public function getRollDefaults()
	{
		$saved = json_decode(getDolGlobalString(self::ROLL_DEFAULTS_CONST), true);
		$defaults = array();
		foreach ($saved ? $this->getRolls() : array() as $id => $roll) {
			if (in_array($saved[$id] ?? '', $roll['templates'], true)) {
				$defaults[$id] = $saved[$id];
			}
		}
		return $defaults;
	}

	/**
	 * @param array<int|string,mixed> $names Name of the template by number of roll, '' for none
	 * @return void
	 */
	public function setRollDefaults($names)
	{
		$rolls = $this->getRolls();
		$names = array_filter($names, static fn ($name) => $name !== '');
		foreach ($names as $id => $name) {
			if (!isset($rolls[$id]) || !in_array($name, $rolls[$id]['templates'], true)) {
				throw new ShippingLabelException('ShippingLabelErrorRollDefault');
			}
		}
		$this->saveConst(self::ROLL_DEFAULTS_CONST, json_encode((object) $names));
	}

	/**
	 * Checks an uploaded file and stores it. Its state (enabled, default) is not changed.
	 *
	 * @param string $source   Path of the uploaded file
	 * @param string $filename Original file name
	 * @param bool   $replace  True once the replacement of an existing template is confirmed
	 * @return string Template name
	 */
	public function store($source, $filename, $replace = false)
	{
		if (!preg_match('/\.lbx$/iD', $filename)) {
			throw new ShippingLabelException('ShippingLabelErrorNotLbx');
		}
		$name = substr($filename, 0, -4);
		if (strlen($name) > self::MAX_NAME_LENGTH) {
			throw new ShippingLabelException('ShippingLabelErrorNameTooLong', array((string) self::MAX_NAME_LENGTH));
		}
		if (!preg_match(self::NAME_PATTERN, $name)) {
			throw new ShippingLabelException('ShippingLabelErrorName');
		}

		// Windows and some databases ignore case: "dk-22205" must not live next to "DK-22205".
		foreach ($this->getNames() as $existing) {
			if (strcasecmp($existing, $name) === 0) {
				$name = $existing;
				if (!$replace) {
					throw new ShippingLabelException('ShippingLabelErrorExists', array($name));
				}
			}
		}

		new LbxFile($source);

		if (dol_mkdir($this->uploadDir) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		// Copy next to the target, then rename: a failure never damages the template in use.
		$target = $this->uploadDir.'/'.$name.'.lbx';
		$temporary = $target.'.tmp';
		if (!@copy($source, $temporary) || !@rename($temporary, $target)) {
			@unlink($temporary);
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		dolChmod($target);
		return $name;
	}

	/**
	 * Goes back to the version shipped with the module.
	 *
	 * @param string $name Template name
	 * @return void
	 */
	public function restore($name)
	{
		if ($this->getOrigin($name) !== 'modified') {
			throw new ShippingLabelException('ShippingLabelErrorNotModified');
		}
		$this->deleteUpload($name);
	}

	/**
	 * Deletes an uploaded template.
	 *
	 * @param string $name Template name
	 * @return void
	 */
	public function delete($name)
	{
		if ($this->getOrigin($name) !== 'uploaded') {
			throw new ShippingLabelException('ShippingLabelErrorShipped');
		}
		$this->checkNotDefault($name);
		$this->disable($name);
		$this->deleteUpload($name);
	}

	/**
	 * @param string $name  Constant
	 * @param string $value Value
	 * @return void
	 */
	private function saveConst($name, $value)
	{
		global $conf;

		if (dolibarr_set_const($this->db, $name, $value, 'chaine', 0, '', $conf->entity) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
	}

	/**
	 * @param string $name Template name, already checked
	 * @return void
	 */
	private function deleteUpload($name)
	{
		if (!@unlink($this->uploadDir.'/'.$name.'.lbx')) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
	}

	/**
	 * @param string $name Template name
	 * @return void
	 */
	private function checkExists($name)
	{
		if (!in_array($name, $this->getNames(), true)) {
			throw new ShippingLabelException('ShippingLabelErrorUnknownTemplate');
		}
	}

	/**
	 * @param string $name Template name
	 * @return void
	 */
	private function checkNotDefault($name)
	{
		if ($name === $this->getDefault()) {
			throw new ShippingLabelException('ShippingLabelErrorIsDefault');
		}
	}

	/**
	 * @param string $dir Directory
	 * @return string[] Template names found in it
	 */
	private function listDir($dir)
	{
		$names = array();
		foreach (is_dir($dir) && is_readable($dir) ? scandir($dir) : array() as $file) {
			if (substr($file, -4) === '.lbx' && preg_match(self::NAME_PATTERN, substr($file, 0, -4))) {
				$names[] = substr($file, 0, -4);
			}
		}
		return $names;
	}
}
