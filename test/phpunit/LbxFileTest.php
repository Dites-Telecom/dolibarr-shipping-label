<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Reading and checking of .lbx files. */
final class LbxFileTest extends TestCase
{
	private string $path;

	protected function setUp(): void
	{
		$this->path = tempnam(sys_get_temp_dir(), 'lbx');
	}

	protected function tearDown(): void
	{
		@unlink($this->path);
	}

	public function testShippedTemplates(): void
	{
		$dir = dirname(__DIR__, 2).'/templates/';
		$this->assertSame('100 × 62 mm', (new LbxFile($dir.'DK-22205.lbx'))->getSize());
		$this->assertSame('90 × 38 mm', (new LbxFile($dir.'DK-11208.lbx'))->getSize());
		$this->assertSame(array('destinataire', 'reference'), (new LbxFile($dir.'DK-22205.lbx'))->fields);
	}

	/** A long address line must be reduced, never wrapped: a street stays on one line. */
	#[TestWith(array('DK-22205'))]
	#[TestWith(array('DK-11208'))]
	public function testAddressLinesStayWhole(string $name): void
	{
		$document = new DOMDocument();
		$document->loadXML((string) file_get_contents('zip://'.dirname(__DIR__, 2).'/templates/'.$name.'.lbx#label.xml'));
		$controls = (new DOMXPath($document))->query('//*[local-name()="text"][.//@objectName="destinataire"]/*[local-name()="textControl"]');
		$this->assertCount(1, $controls);
		$this->assertSame('FIXEDFRAME', $controls->item(0)->getAttribute('control'));
		$this->assertSame('true', $controls->item(0)->getAttribute('shrink'));
		$this->assertSame('false', $controls->item(0)->getAttribute('autoLF'));
	}

	/** La Poste recognizes Verdana, from 9 to 12 points, and Windows always has it: b-PAC silently replaces a missing font. */
	#[TestWith(array('DK-22205'))]
	#[TestWith(array('DK-11208'))]
	public function testAddressFont(string $name): void
	{
		$document = new DOMDocument();
		$document->loadXML((string) file_get_contents('zip://'.dirname(__DIR__, 2).'/templates/'.$name.'.lbx#label.xml'));
		$fonts = (new DOMXPath($document))->query('//*[local-name()="text"][.//@objectName="destinataire"]//*[local-name()="ptFontInfo"]');
		$this->assertCount(2, $fonts);	// The field, then its sample text
		foreach ($fonts as $font) {
			$values = array();
			foreach ($font->childNodes as $node) {
				foreach ($node->attributes as $attribute) {
					$values[$attribute->name] = $attribute->value;
				}
			}
			$expected = array('name' => 'Verdana', 'size' => '12pt', 'weight' => '400', 'italic' => 'false', 'underline' => '0', 'textColor' => '#000000');
			$this->assertSame($expected, array_intersect_key(array_replace($expected, $values), $expected));
		}
	}

	public static function formats(): array
	{
		return array(
			'tape' => array(259, 259, '62 mm continu'), 'tape in 2 strips' => array(279, 259, '62 mm continu'), 'tape in 4 strips' => array(290, 258, '29 mm continu'),
			'die-cut' => array(272, 272, '38 × 90 mm'), 'round' => array(363, 363, 'rond de 24 mm'),
			'unknown' => array(999, 999, '62 × 29 mm'), 'none' => array(0, 0, '62 × 29 mm'),
		);
	}

	#[DataProvider('formats')]
	public function testRoll(int $format, int $id, string $name): void
	{
		$french = new Translate('', $GLOBALS['conf']);
		$french->setDefaultLang('fr_FR');
		$french->load('shippinglabel@shippinglabel');
		$paper = 'width="175.7pt" height="82.2pt" orientation="portrait" autoLength="false"'.($format ? ' format="'.$format.'"' : '');
		$file = new LbxFile(Fixtures::lbx($this->path, Fixtures::xml(array('destinataire', 'reference'), $paper)));
		$this->assertSame($format, $file->format);
		$this->assertSame($id, ShippingLabelRoll::getId($file->format));
		$this->assertSame($name, $file->getRollName($french));
	}

	public function testRollsOfTheDriver(): void
	{
		global $langs;
		$dir = dirname(__DIR__, 2).'/templates/';
		$this->assertSame(array(259, 272), array((new LbxFile($dir.'DK-22205.lbx'))->format, (new LbxFile($dir.'DK-11208.lbx'))->format));
		$rolls = ShippingLabelRoll::getAll($langs);
		$this->assertCount(38, $rolls);	// Formats of the QL-700 and of the QL-720NW
		foreach ($rolls as $roll) {
			$this->assertSame($roll['id'], $rolls[$roll['id']]['id']);
			$this->assertNotSame('', $roll['name']);
		}
	}

	public function testAutomaticLength(): void
	{
		Fixtures::lbx($this->path, Fixtures::xml(array('reference', 'logo', 'destinataire'), 'width="175.7pt" height="82.2pt" autoLength="true"'));
		$file = new LbxFile($this->path);
		$this->assertSame('62 mm', $file->getSize());
		$this->assertSame(array('reference', 'logo', 'destinataire'), $file->fields);
	}

	public static function invalidFiles(): array
	{
		$valid = Fixtures::xml();
		return array(
			'missing field' => array(Fixtures::xml(array('destinataire')), 'ShippingLabelErrorMissingField', array('reference')),
			'missing address' => array(Fixtures::xml(array('reference')), 'ShippingLabelErrorMissingField', array('destinataire')),
			'no label.xml' => array(null, 'ShippingLabelErrorNotLbx', array()),
			'invalid XML' => array('<pt:document', 'ShippingLabelErrorNotLbx', array()),
			'other XML' => array('<html/>', 'ShippingLabelErrorNotLbx', array()),
			'entities' => array('<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]>'.$valid, 'ShippingLabelErrorNotLbx', array()),
			'decompression bomb' => array(str_repeat(' ', LbxFile::MAX_XML_SIZE + 1), 'ShippingLabelErrorTooLarge', array('5')),
		);
	}

	#[DataProvider('invalidFiles')]
	public function testInvalidFile(?string $xml, string $error, array $params): void
	{
		Fixtures::lbx($this->path, $xml);
		$this->expectFailure($error, $params);
	}

	public function testNotAZip(): void
	{
		file_put_contents($this->path, '%PDF-1.4 renamed');
		$this->expectFailure('ShippingLabelErrorNotLbx', array());
	}

	public function testTooLarge(): void
	{
		$handle = fopen($this->path, 'w');
		ftruncate($handle, LbxFile::MAX_FILE_SIZE + 1);
		fclose($handle);
		$this->expectFailure('ShippingLabelErrorTooLarge', array('5'));
	}

	private function expectFailure(string $error, array $params): void
	{
		try {
			new LbxFile($this->path);
			$this->fail('The file should be refused');
		} catch (ShippingLabelException $e) {
			$this->assertSame($error, $e->getMessage());
			$this->assertSame($params, $e->params);
		}
	}
}
