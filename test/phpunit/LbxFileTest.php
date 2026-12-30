<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\Attributes\DataProvider;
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
