<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Consistency of the files of the module. */
final class ProjectTest extends TestCase
{
	private const ROOT = __DIR__.'/../..';

	/** @return array<string,string> */
	private function translations(string $lang): array
	{
		$keys = array();
		foreach (file(self::ROOT.'/langs/'.$lang.'/shippinglabel.lang', FILE_IGNORE_NEW_LINES) as $line) {
			if ($line !== '' && $line[0] !== '#') {
				list($key, $text) = array_map('trim', explode('=', $line, 2));
				$this->assertArrayNotHasKey($key, $keys, 'Duplicate key');
				$keys[$key] = $text;
			}
		}
		return $keys;
	}

	public function testLanguagesHaveTheSameKeysAndParameters(): void
	{
		$french = $this->translations('fr_FR');
		$english = $this->translations('en_US');
		$this->assertSame(array_keys($french), array_keys($english));
		foreach ($french as $key => $text) {
			$this->assertSame(substr_count($text, '%s'), substr_count($english[$key], '%s'), $key);
		}
	}

	public function testEveryKeyUsedByTheCodeExists(): void
	{
		$french = $this->translations('fr_FR');
		foreach ($this->sources(array('php')) as $file) {
			preg_match_all("/'(ShippingLabel(?:Error|Step|Origin|Confirm|Js)?[A-Z][A-Za-z]+)'/", file_get_contents($file), $matches);
			foreach ($matches[1] as $key) {
				if (!class_exists($key, false) && $key !== 'ShippingLabelJs') {
					$this->assertArrayHasKey($key, $french, $file);
				}
			}
		}
		global $langs;
		require_once self::ROOT.'/lib/shippinglabel.lib.php';
		foreach (shippinglabel_js_messages($langs) as $text) {
			$this->assertStringNotContainsString('ShippingLabelJs', $text);
		}
	}

	#[TestWith(array('README.md', 'en_US'))]
	#[TestWith(array('README-fr.md', 'fr_FR'))]	// Name that Dolibarr looks for
	public function testReadmeExplainsEveryErrorAndSetting(string $file, string $lang): void
	{
		$readme = file_get_contents(self::ROOT.'/'.$file);
		$notErrors = array('Searching', 'Printing', 'Print', 'Cancel', 'Sent', 'Roll', 'RollReading', 'RollNone', 'RollOther', 'ChooseTemplate', 'PreviewLoading');
		$settings = array('DefaultPrinter', 'Upload', 'Copies', 'AutoCut', 'ByRoll', 'VerifyEnable', 'VerifyKey');
		foreach ($this->translations($lang) as $key => $text) {
			$isError = preg_match('/^ShippingLabel(Error|Js)(.+)$/', $key, $match) && !in_array($match[2], $notErrors);
			if ($isError || in_array(substr($key, strlen('ShippingLabel')), $settings)) {
				$this->assertStringContainsString('| '.$text.' |', $readme, $key);
			}
		}
	}

	public function testNoBrotherFile(): void
	{
		foreach ($this->sources(array('php', 'js')) as $file) {
			$this->assertNotSame('bpac.js', basename($file));
			$source = file_get_contents($file);
			$this->assertStringContainsString('Copyright (C) 2026 Dites Telecom', $source, $file);
			$this->assertStringNotContainsString('appendMessage', $source, $file);	// Found in Brother's bpac.js
		}
		$this->assertSame(array(), glob(self::ROOT.'/{,*/,*/*/}*.{dll,msi,msm,xpi}', GLOB_BRACE));
	}

	/** @return string[] Files of the module, tests and tools excluded */
	private function sources(array $extensions): array
	{
		$files = array();
		foreach (array('.', 'admin', 'ajax', 'class', 'core/modules', 'js', 'lib', 'public') as $dir) {
			$files = array_merge($files, glob(self::ROOT.'/'.$dir.'/*.{'.implode(',', $extensions).'}', GLOB_BRACE));
		}
		$this->assertNotEmpty($files);
		return $files;
	}
}
