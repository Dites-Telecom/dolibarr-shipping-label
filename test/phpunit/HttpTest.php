<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\TestCase;

/** Pages and access points, through the web server and with real sessions. */
final class HttpTest extends TestCase
{
	private const ROOT = 'http://localhost';
	private const MODULE = '/custom/shippinglabel';

	/** @var array<string,string> Cookie files by profile */
	private static array $sessions = array();
	private static Expedition $shipment;

	public static function setUpBeforeClass(): void
	{
		global $conf, $db;
		dolibarr_set_const($db, 'MAIN_LANG_DEFAULT', 'fr_FR', 'chaine', 0, '', $conf->entity);
		$company = Fixtures::company(array('name' => 'Client HTTP'));
		self::$shipment = Fixtures::shipment($company);
		self::$sessions = array(
			'admin' => self::login(1, true),
			'reader' => self::login(0, true),
			'other' => self::login(0),
			'external' => self::login(0, true, $company->id),
		);
	}

	/** Creates a user with a random password, and logs in. */
	private static function login(int $admin, bool $canRead = false, int $socid = 0): string
	{
		global $db, $user;
		$new = new User($db);
		$new->login = uniqid('test');
		$new->lastname = $new->login;
		$new->admin = $admin;
		self::assertGreaterThan(0, $new->create($user), (string) $new->error);
		$password = 'Aa1!'.bin2hex(random_bytes(12));
		$new->setPassword($user, $password);
		if ($canRead) {
			$new->addrights(0, 'expedition', 'lire');
			$new->addrights(0, 'societe', 'client');	// Not limited to one's own customers
		}
		if ($socid) {
			$db->query('UPDATE '.MAIN_DB_PREFIX.'user SET fk_soc = '.$socid.' WHERE rowid = '.((int) $new->id));
		}
		$cookies = tempnam(sys_get_temp_dir(), 'cookies');
		$page = self::request($cookies, '/index.php')['body'];
		self::assertMatchesRegularExpression('/name="token" value="([^"]+)"/', $page);
		preg_match('/name="token" value="([^"]+)"/', $page, $token);
		$home = self::request($cookies, '/index.php?mainmenu=home', array(
			'token' => $token[1], 'actionlogin' => 'login', 'loginfunction' => 'loginfunction', 'username' => $new->login, 'password' => $password,
		));
		self::assertStringNotContainsString('name="password"', $home['body'], 'Login failed');
		return $cookies;
	}

	private static function request(string $cookies, string $path, ?array $post = null): array
	{
		$curl = curl_init(self::ROOT.$path);
		curl_setopt_array($curl, array(
			CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_PATH_AS_IS => true,
			CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies,
		));
		if ($post !== null) {
			curl_setopt($curl, CURLOPT_POSTFIELDS, $post);
		}
		$body = (string) curl_exec($curl);
		$status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
		unset($curl);	// Writes the cookie file
		self::assertDoesNotMatchRegularExpression('#(Fatal error|Warning|Deprecated)</b>:#', $body, $path);
		return array('status' => $status, 'body' => $body);
	}

	private static function as(string $profile, string $path, ?array $post = null): array
	{
		return self::request(self::$sessions[$profile], $path, $post);
	}

	private static function label(string $profile, int $id, string $template = 'DK-22205'): array
	{
		$reply = self::as($profile, self::MODULE.'/ajax/label.php?id='.$id.'&template='.$template);
		return array('status' => $reply['status'], 'json' => json_decode($reply['body'], true));
	}

	/** Sends an action of the setup page, with the token of the page. */
	private static function submit(array $fields, bool $token = true, string $profile = 'admin'): string
	{
		$page = self::as($profile, self::MODULE.'/admin/setup.php')['body'];
		if ($token && preg_match('/name="token" value="([^"]+)"/', $page, $match)) {
			$fields['token'] = $match[1];
		}
		return html_entity_decode(self::as($profile, self::MODULE.'/admin/setup.php', $fields)['body'], ENT_QUOTES);
	}

	/** Reads a constant again from the database. */
	private static function constant(string $name): string
	{
		global $conf, $db;
		$conf->setValues($db);
		return getDolGlobalString($name);
	}

	public function testLabelForAllowedUser(): void
	{
		foreach (array('admin', 'reader') as $profile) {
			$reply = self::label($profile, self::$shipment->id);
			$this->assertSame(200, $reply['status']);
			$this->assertSame(array(
				'destinataire' => "Client HTTP\n12 rue de l'Église\n59000 LILLE", 'reference' => self::$shipment->ref,
			), $reply['json']);
		}
	}

	public function testLabelIsRefused(): void
	{
		global $db;
		foreach (array('other', 'external') as $profile) {
			$reply = self::label($profile, self::$shipment->id);
			$this->assertSame(403, $reply['status'], $profile);
			$this->assertSame(array('error'), array_keys($reply['json']));
		}
		$anonymous = self::request(tempnam(sys_get_temp_dir(), 'c'), self::MODULE.'/ajax/label.php?id='.self::$shipment->id.'&template=DK-22205');
		$this->assertStringNotContainsString('Client HTTP', $anonymous['body']);
		$this->assertSame(403, self::label('admin', 999999)['status']);

		$foreign = Fixtures::shipment(Fixtures::company());
		$db->query('UPDATE '.MAIN_DB_PREFIX.'expedition SET entity = 2 WHERE rowid = '.((int) $foreign->id));
		$this->assertSame(403, self::label('reader', $foreign->id)['status']);
		$this->assertSame(403, self::label('admin', $foreign->id)['status']);
	}

	public function testLabelNeedsUsableData(): void
	{
		$company = Fixtures::company();
		$this->assertSame(409, self::label('reader', Fixtures::shipment($company, null, 0)->id)['status']);
		$this->assertSame(409, self::label('reader', Fixtures::shipment($company, null, -1)->id)['status']);
		$this->assertSame(409, self::label('reader', self::$shipment->id, 'DK-11208')['status']);
		$reply = self::label('reader', Fixtures::shipment(Fixtures::company(array('address' => '', 'town' => '')))->id);
		$this->assertSame(422, $reply['status']);
		$this->assertStringContainsString('adresse de livraison', $reply['json']['error']);
	}

	public function testReadingALabelChangesNothing(): void
	{
		global $db;
		$read = function () use ($db) {
			$row = $db->fetch_array($db->query('SELECT * FROM '.MAIN_DB_PREFIX.'expedition WHERE rowid = '.((int) self::$shipment->id)));
			$stock = $db->fetch_array($db->query('SELECT COUNT(*) FROM '.MAIN_DB_PREFIX.'stock_mouvement'));
			return array($row, $stock);
		};
		$before = $read();
		self::label('reader', self::$shipment->id);
		$this->assertSame($before, $read());
	}

	public function testButtonByStatus(): void
	{
		$company = Fixtures::company();
		$shown = array();
		foreach (array(-1, 0, 1, 2, 3) as $status) {
			$card = self::as('reader', '/expedition/card.php?id='.Fixtures::shipment($company, null, $status)->id);
			$this->assertSame(200, $card['status']);
			$this->assertStringContainsString('class="tabsAction"', $card['body']);
			$shown[$status] = str_contains($card['body'], 'id="shippinglabel-open"');
		}
		$this->assertSame(array(-1 => false, 0 => false, 1 => true, 2 => true, 3 => true), $shown);
	}

	public function testPagesOnlyLoadLocalScripts(): void
	{
		foreach (array('/expedition/card.php?id='.self::$shipment->id, self::MODULE.'/admin/setup.php') as $path) {
			$body = self::as('admin', $path)['body'];
			$this->assertStringContainsString(self::MODULE.'/js/bpac_client.js', $body);
			preg_match_all('/<script[^>]+src="([^"]+)"/', $body, $scripts);
			foreach ($scripts[1] as $src) {
				$this->assertMatchesRegularExpression('#^/(?!/)#', $src);
			}
		}
	}

	public function testTemplateFile(): void
	{
		$anonymous = tempnam(sys_get_temp_dir(), 'c');
		$base = self::MODULE.'/public/template.php';
		$reply = self::request($anonymous, $base.'/1/DK-22205.lbx');
		$this->assertSame(200, $reply['status']);
		$this->assertSame(file_get_contents(dirname(__DIR__, 2).'/templates/DK-22205.lbx'), $reply['body']);
		foreach (array('', '/1', '/1/absent.lbx', '/1/DK-22205', '/1/../../README.lbx', '/1/..%2f..%2fREADME.lbx', '/2/DK-22205.lbx', '/0/DK-22205.lbx', '/x/DK-22205.lbx') as $path) {
			$this->assertSame(404, self::request($anonymous, $base.$path)['status'], $path);
		}
	}

	public function testSetupPage(): void
	{
		$modules = self::as('admin', '/admin/modules.php?search_keyword=shippinglabel')['body'];
		$this->assertStringContainsString(self::MODULE.'/admin/setup.php', $modules);
		$page = self::as('admin', self::MODULE.'/admin/setup.php')['body'];
		foreach (array('Étiqueteuse', 'Modèles d\'étiquette', 'Options d\'impression', 'Brother QL-700', 'livré avec le module') as $text) {
			$this->assertStringContainsString($text, html_entity_decode($page, ENT_QUOTES));
		}
		$this->assertStringNotContainsString('ShippingLabel', preg_replace('/<script.*?<\/script>|data-config="[^"]*"/s', '', $page), 'Missing translation');
	}

	public function testSetupIsForAdministratorsOnly(): void
	{
		foreach (array('reader', 'external') as $profile) {
			$page = self::as($profile, self::MODULE.'/admin/setup.php')['body'];
			$this->assertStringNotContainsString('shippinglabel-setup', $page);
			// The token of a page the user may open
			preg_match('/name="token" value="([^"]+)"|token=([0-9a-f]{20,})/', self::as($profile, '/user/card.php')['body'], $match);
			$token = end($match);
			$this->assertNotEmpty($token);
			foreach (array('setprinter', 'setoptions', 'set', 'del', 'setdoc', 'upload', 'confirm_restore', 'confirm_delete', 'download') as $action) {
				$body = self::as($profile, self::MODULE.'/admin/setup.php', array(
					'action' => $action, 'token' => $token, 'printer' => 'Pirate', 'copies' => '9', 'value' => 'DK-11208', 'confirm' => 'yes',
				))['body'];
				$this->assertStringNotContainsString('shippinglabel-setup', $body);
				$this->assertStringNotContainsString('label.xml', $body);
			}
		}
		$this->assertSame('Brother QL-700', self::constant('SHIPPINGLABEL_PRINTER'));
		$this->assertSame('1', self::constant('SHIPPINGLABEL_COPIES'));
		$this->assertSame('DK-22205', self::constant('SHIPPINGLABEL_ADDON_LBX'));
	}

	public function testActionWithoutTokenIsRejected(): void
	{
		self::submit(array('action' => 'setprinter', 'printer' => 'Pirate'), false);
		self::as('admin', self::MODULE.'/admin/setup.php?action=setdoc&value=DK-11208');
		self::as('admin', self::MODULE.'/admin/setup.php?action=setdoc&value=DK-11208&token=wrong');
		$this->assertSame('Brother QL-700', self::constant('SHIPPINGLABEL_PRINTER'));
		$this->assertSame('DK-22205', self::constant('SHIPPINGLABEL_ADDON_LBX'));
	}

	public function testPrinterAndOptions(): void
	{
		$this->assertStringContainsString('Indiquez le nom', self::submit(array('action' => 'setprinter', 'printer' => '  ')));
		$this->assertSame('Brother QL-700', self::constant('SHIPPINGLABEL_PRINTER'));
		self::submit(array('action' => 'setprinter', 'printer' => 'Brother QL-700 (Copie 1)'));
		$this->assertSame('Brother QL-700 (Copie 1)', self::constant('SHIPPINGLABEL_PRINTER'));
		self::submit(array('action' => 'setprinter', 'printer' => 'Brother QL-700'));

		foreach (array('0', '11', '-1', 'deux', '', '1.5') as $copies) {
			$this->assertStringContainsString('entre 1 et 10', self::submit(array('action' => 'setoptions', 'copies' => $copies)));
		}
		$this->assertSame(array('1', '1'), array(self::constant('SHIPPINGLABEL_COPIES'), self::constant('SHIPPINGLABEL_AUTOCUT')));
		self::submit(array('action' => 'setoptions', 'copies' => '10'));
		$this->assertSame(array('10', '0'), array(self::constant('SHIPPINGLABEL_COPIES'), self::constant('SHIPPINGLABEL_AUTOCUT')));
		self::submit(array('action' => 'setoptions', 'copies' => '1', 'autocut' => '1'));
	}

	public function testTemplateActions(): void
	{
		$source = Fixtures::lbx(sys_get_temp_dir().'/'.uniqid('lbx'), Fixtures::xml(array('destinataire', 'reference', 'logo')));
		$upload = fn (string $name, array $extra = array()) => self::submit($extra + array(
			'action' => 'upload', 'templatefile' => new CURLFile($source, 'application/octet-stream', $name),
		));
		$download = function (string $name) {
			preg_match('/name="token" value="([^"]+)"/', self::as('admin', self::MODULE.'/admin/setup.php')['body'], $token);
			return self::as('admin', self::MODULE.'/admin/setup.php?action=download&value='.$name.'&token='.$token[1])['body'];
		};
		$original = file_get_contents(dirname(__DIR__, 2).'/templates/DK-22205.lbx');

		// Edit the default template: download, upload under the same name, restore
		$this->assertSame($original, $download('DK-22205'));
		$this->assertStringContainsString('existe déjà', $upload('DK-22205.lbx'));
		$this->assertSame($original, $download('DK-22205'));
		$this->assertStringContainsString('livré, puis modifié', $upload('DK-22205.lbx', array('replace' => '1')));
		$this->assertSame(file_get_contents($source), $download('DK-22205'));
		$this->assertSame(file_get_contents($source), self::request('', self::MODULE.'/public/template.php/1/DK-22205.lbx')['body']);
		self::submit(array('action' => 'confirm_restore', 'value' => 'DK-22205', 'confirm' => 'yes'));
		$this->assertSame($original, $download('DK-22205'));

		// New template: upload, enable, default, then delete
		$this->assertStringContainsString('data-template="Perso"', $upload('Perso.lbx'));
		$this->assertSame(409, self::label('reader', self::$shipment->id, 'Perso')['status']);
		self::submit(array('action' => 'set', 'value' => 'Perso'));
		$this->assertSame(200, self::label('reader', self::$shipment->id, 'Perso')['status']);
		self::submit(array('action' => 'setdoc', 'value' => 'Perso'));
		$this->assertStringContainsString('celui par défaut', self::submit(array('action' => 'del', 'value' => 'Perso')));
		$this->assertStringContainsString('celui par défaut', self::submit(array('action' => 'confirm_delete', 'value' => 'Perso', 'confirm' => 'yes')));
		self::submit(array('action' => 'setdoc', 'value' => 'DK-22205'));
		self::submit(array('action' => 'confirm_delete', 'value' => 'Perso', 'confirm' => 'yes'));
		$this->assertSame(404, self::request('', self::MODULE.'/public/template.php/1/Perso.lbx')['status']);
		unlink($source);
	}
}
