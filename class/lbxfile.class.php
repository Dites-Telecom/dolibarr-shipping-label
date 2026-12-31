<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

require_once __DIR__.'/shippinglabelroll.class.php';

/**
 * Error whose message is a translation key.
 */
class ShippingLabelException extends Exception
{
	/** @var string[] Translation parameters */
	public $params;

	/**
	 * @param string   $key    Translation key
	 * @param string[] $params Translation parameters
	 */
	public function __construct($key, $params = array())
	{
		parent::__construct($key);
		$this->params = $params;
	}

	/**
	 * @param Translate $langs Translations
	 * @return string Translated plain text (not escaped)
	 */
	public function translate($langs)
	{
		return $langs->transnoentities($this->getMessage(), ...$this->params);
	}
}

/**
 * Reads a P-touch template: a ZIP archive holding label.xml. Nothing is extracted to disk.
 */
class LbxFile
{
	const MAX_FILE_SIZE = 5242880;	// 5 MB, templates may embed a logo
	const MAX_XML_SIZE = 2097152;
	const REQUIRED_FIELDS = array('destinataire', 'reference');
	const NS_MAIN = 'http://schemas.brother.info/ptouch/2007/lbx/main';
	const NS_STYLE = 'http://schemas.brother.info/ptouch/2007/lbx/style';

	/** @var string[] Names of the objects of the label */
	public $fields = array();
	/** @var int Width of the label as it is read, in mm */
	public $width = 0;
	/** @var int Height of the label as it is read, in mm. 0 when the length follows the content. */
	public $height = 0;
	/** @var int Number of the format of its roll, see ShippingLabelRoll. 0 if the file does not tell. */
	public $format = 0;

	/**
	 * Reads and checks a template.
	 *
	 * @param string $path Path of the file
	 * @throws ShippingLabelException If the file is not a usable template
	 */
	public function __construct($path)
	{
		if (!is_file($path) || filesize($path) > self::MAX_FILE_SIZE) {
			throw new ShippingLabelException('ShippingLabelErrorTooLarge', array((string) (self::MAX_FILE_SIZE / 1048576)));
		}

		$dom = $this->parse($this->readXml($path));
		$paper = $dom->getElementsByTagNameNS(self::NS_STYLE, 'paper')->item(0);
		if (!$paper instanceof DOMElement) {
			throw new ShippingLabelException('ShippingLabelErrorNotLbx');
		}

		foreach ($dom->getElementsByTagNameNS(self::NS_MAIN, 'expanded') as $node) {
			$name = $node->getAttribute('objectName');
			if ($name !== '') {
				$this->fields[] = $name;
			}
		}
		foreach (self::REQUIRED_FIELDS as $field) {
			if (!in_array($field, $this->fields, true)) {
				throw new ShippingLabelException('ShippingLabelErrorMissingField', array($field));
			}
		}

		$this->format = (int) $paper->getAttribute('format');
		$this->width = self::toMillimetres($paper->getAttribute('width'));
		$this->height = $paper->getAttribute('autoLength') === 'true' ? 0 : self::toMillimetres($paper->getAttribute('height'));
		if ($paper->getAttribute('orientation') === 'landscape' && $this->height) {
			list($this->width, $this->height) = array($this->height, $this->width);
		}
	}

	/**
	 * @param string $path Path of the file
	 * @return string Content of label.xml
	 */
	private function readXml($path)
	{
		$zip = new ZipArchive();
		if ($zip->open($path, ZipArchive::RDONLY) !== true) {
			throw new ShippingLabelException('ShippingLabelErrorNotLbx');
		}
		$stat = $zip->statName('label.xml');
		$tooLarge = $stat && $stat['size'] > self::MAX_XML_SIZE;
		// The announced size may be false: never read more than the limit.
		$xml = $stat && !$tooLarge ? $zip->getFromName('label.xml', self::MAX_XML_SIZE + 1) : false;
		$zip->close();

		if ($tooLarge || ($xml !== false && strlen($xml) > self::MAX_XML_SIZE)) {
			throw new ShippingLabelException('ShippingLabelErrorTooLarge', array((string) (self::MAX_FILE_SIZE / 1048576)));
		}
		if ($xml === false || $xml === '') {
			throw new ShippingLabelException('ShippingLabelErrorNotLbx');
		}
		return $xml;
	}

	/**
	 * @param string $xml XML source
	 * @return DOMDocument Parsed document
	 */
	private function parse($xml)
	{
		$dom = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		// No LIBXML_NOENT nor LIBXML_DTDLOAD: entities are neither loaded nor replaced.
		$ok = $dom->loadXML($xml, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if (!$ok || $dom->doctype !== null) {	// A P-touch template never has a DOCTYPE
			throw new ShippingLabelException('ShippingLabelErrorNotLbx');
		}
		return $dom;
	}

	/**
	 * @param string $points Size such as "175.7pt"
	 * @return int Size in mm
	 */
	private static function toMillimetres($points)
	{
		return (int) round((float) $points * 25.4 / 72);
	}

	/**
	 * @param Translate $langs Translations
	 * @return string Name of the roll as plain text, or the size of the label if the module does not know the roll
	 */
	public function getRollName($langs)
	{
		$name = ShippingLabelRoll::getName($this->format, $langs);
		return $name !== '' ? $name : $this->getSize();
	}

	/**
	 * @return string Size for display, such as "62 × 29 mm"
	 */
	public function getSize()
	{
		return $this->height ? $this->width.' × '.$this->height.' mm' : $this->width.' mm';
	}
}
