<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\TestCase;

/** Search for updates by Dolibarr, without Internet access. */
final class UpdateTest extends TestCase
{
	/** @var resource */
	private static $proxy;
	private static string $port;
	private modShippingLabel $module;

	public static function setUpBeforeClass(): void
	{
		self::$proxy = proc_open(array(PHP_BINARY, __DIR__.'/fake_proxy.php'), array(1 => array('pipe', 'w')), $pipes);
		self::$port = trim(fgets($pipes[1]));
	}

	public static function tearDownAfterClass(): void
	{
		proc_terminate(self::$proxy);
	}

	protected function setUp(): void
	{
		global $db;
		$this->useProxy(self::$port);
		$this->module = new modShippingLabel($db);
		$this->module->version = '1.9.0';
	}

	protected function tearDown(): void
	{
		global $conf;
		unset($conf->global->MAIN_PROXY_USE, $conf->global->MAIN_PROXY_HOST, $conf->global->MAIN_PROXY_PORT);
	}

	private function useProxy(string $port): void
	{
		global $conf;
		$conf->global->MAIN_PROXY_USE = '1';
		$conf->global->MAIN_PROXY_HOST = '127.0.0.1';
		$conf->global->MAIN_PROXY_PORT = $port;
	}

	private function search(string $path): bool
	{
		$this->module->url_last_version = 'http://1.1.1.1'.$path;	// Never reached: the proxy answers
		$this->module->checkForUpdate();
		return $this->module->needUpdate;
	}

	public function testReadsTheLatestRelease(): void
	{
		$this->assertSame(
			'https://github.com/Dites-Telecom/dolibarr-shipping-label/releases/latest/download/version.txt',
			$this->module->url_last_version
		);
	}

	public function testReportsAHigherVersion(): void
	{
		$this->assertTrue($this->search('/version/1.10.0'));
		$this->assertSame('1.10.0', $this->module->lastVersion);
	}

	public function testReportsNothingWhenUpToDate(): void
	{
		$this->assertFalse($this->search('/version/1.9.0'));
		$this->assertSame('1.9.0', $this->module->lastVersion);
		$this->assertFalse($this->search('/version/1.8.0'));
	}

	public function testReportsNothingWhenTheVersionIsMissing(): void
	{
		$this->assertFalse($this->search('/missing'));
		$this->assertSame('NotFound', $this->module->lastVersion);
	}

	public function testReportsNothingWithoutInternetAccess(): void
	{
		$this->useProxy('1');
		$this->assertFalse($this->search('/version/1.10.0'));
	}
}
