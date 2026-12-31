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
	/** Rights to see every third party, but no shipment */
	private const SALES = array(array('societe', 'lire'), array('societe', 'contact'), array('societe', 'client'));
	private static ?int $limitedId = null;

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
			'external' => self::login(0, true, $company->id, self::SALES),
			'sales' => self::login(0, false, 0, self::SALES),
			'nocontact' => self::login(0, false, 0, array(array('societe', 'lire'), array('societe', 'client'))),
			'editor' => self::login(0, false, 0, array(array('societe', 'lire'), array('societe', 'client'), array('societe', 'creer'), array('societe', 'contact'))),
			// Only sees their own customers
			'limited' => self::login(0, false, 0, array(array('expedition', 'lire'), array('societe', 'lire'), array('societe', 'contact')), self::$limitedId),
		);
	}

	/** Creates a user with a random password, and logs in. */
	private static function login(int $admin, bool $canRead = false, int $socid = 0, array $rights = array(), ?int &$id = null): string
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
		foreach ($rights as $right) {
			self::assertGreaterThan(0, $new->addrights(0, $right[0], $right[1]));
		}
		$id = $new->id;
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

	private static function label(string $profile, int $id, string $template = 'DK-22205', string $element = ''): array
	{
		$reply = self::as($profile, self::MODULE.'/ajax/label.php?id='.$id.'&template='.$template.($element ? '&element='.$element : ''));
		return array('status' => $reply['status'], 'json' => json_decode($reply['body'], true));
	}

	/** Prints a free address with the token of the page, unless another one is given. */
	private static function free(string $profile, array $fields = array(), ?string $token = null): array
	{
		if ($token === null) {
			preg_match('/name="token" value="([^"]+)"/', self::as($profile, self::MODULE.'/labels.php')['body'], $match);
			$token = $match[1] ?? '';
		}
		$reply = self::as($profile, self::MODULE.'/ajax/label.php', $fields + array(
			'element' => 'free', 'template' => 'DK-22205', 'token' => $token, 'kind' => 'person', 'civility_code' => 'MME', 'firstname' => 'Hélène',
			'lastname' => 'Martin', 'street' => '12, rue de l\'Église', 'zipcode' => '59650', 'town' => 'Villeneuve-d\'Ascq', 'country_id' => '1',
		));
		return array('status' => $reply['status'], 'json' => json_decode($reply['body'], true));
	}

	private static function address(string $profile, string $query): array
	{
		$reply = self::as($profile, self::MODULE.'/ajax/address.php?'.$query);
		return array('status' => $reply['status'], 'json' => json_decode($reply['body'], true));
	}

	/** @return array{0:Societe,1:Societe} A customer of the limited user, and one of somebody else */
	private static function customers(): array
	{
		global $user;
		$own = Fixtures::company(array('name' => 'Client du commercial'));
		self::assertGreaterThan(0, $own->add_commercial($user, self::$limitedId));
		return array($own, Fixtures::company(array('name' => 'Client d\'un autre')));
	}

	/** Sends an action of the setup page, with the token of the page. */
	private static function submit(array $fields, bool $token = true, string $profile = 'admin', string $tab = 'setup'): string
	{
		$page = self::as($profile, self::MODULE.'/admin/'.$tab.'.php')['body'];
		if ($token && preg_match('/name="token" value="([^"]+)"/', $page, $match)) {
			$fields['token'] = $match[1];
		}
		return html_entity_decode(self::as($profile, self::MODULE.'/admin/'.$tab.'.php', $fields)['body'], ENT_QUOTES);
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
				'destinataire' => "Client HTTP\n12 RUE DE L EGLISE\n59000 LILLE", 'reference' => self::$shipment->ref,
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

	public function testLimitedUserOnlyGetsTheirOwnCustomers(): void
	{
		list($own, $other) = self::customers();
		$this->assertSame(200, self::label('limited', Fixtures::shipment($own)->id)['status']);
		$this->assertSame(200, self::label('limited', $own->id, 'DK-22205', 'societe')['status']);
		$this->assertSame(200, self::label('limited', Fixtures::contact($own)->id, 'DK-22205', 'contact')['status']);
		$contact = Fixtures::contact($other);
		foreach (array(
			self::label('limited', Fixtures::shipment($other)->id),
			self::label('limited', $other->id, 'DK-22205', 'societe'),
			self::label('limited', $contact->id, 'DK-22205', 'contact'),
			self::address('limited', 'socid='.$other->id),
			self::address('limited', 'socid='.$other->id.'&contactid='.$contact->id),
			self::address('limited', 'socid='.$own->id.'&contactid='.$contact->id),
		) as $i => $reply) {
			$this->assertSame(403, $reply['status'], (string) $i);
			$this->assertSame(array('error'), array_keys($reply['json']));
		}

		$list = self::as('limited', self::MODULE.'/labels.php')['body'];
		$this->assertStringContainsString('Client du commercial', $list);
		$this->assertStringNotContainsString('Client d\'un autre', html_entity_decode($list, ENT_QUOTES));
	}

	public function testRecordLabelAccess(): void
	{
		global $db, $user;
		$company = Fixtures::company(array('name' => 'Client Adresse'));
		$contact = Fixtures::contact($company, array('firstname' => 'Hélène', 'lastname' => 'Martin'));
		$reply = self::label('sales', $company->id, 'DK-22205', 'societe');
		$this->assertSame(array('destinataire' => "Client Adresse\n12 RUE DE L EGLISE\n59000 LILLE", 'reference' => ''), $reply['json']);
		$reply = self::label('sales', $contact->id, 'DK-22205', 'contact');
		$this->assertSame("Client Adresse\nHélène Martin\nQUAI NORD\n59650 VILLENEUVE D ASCQ", $reply['json']['destinataire']);

		$this->assertSame(200, self::label('nocontact', $company->id, 'DK-22205', 'societe')['status']);
		$this->assertSame(403, self::label('nocontact', $contact->id, 'DK-22205', 'contact')['status']);
		foreach (array('other', 'external') as $profile) {
			$this->assertSame(403, self::label($profile, $company->id, 'DK-22205', 'societe')['status'], $profile);
			$this->assertSame(403, self::label($profile, $contact->id, 'DK-22205', 'contact')['status'], $profile);
		}

		$private = Fixtures::contact($company, array('priv' => 1));
		$this->assertSame(403, self::label('sales', $private->id, 'DK-22205', 'contact')['status']);
		$foreign = Fixtures::company();
		$db->query('UPDATE '.MAIN_DB_PREFIX.'societe SET entity = 2 WHERE rowid = '.((int) $foreign->id));
		$this->assertSame(403, self::label('limited', $foreign->id, 'DK-22205', 'societe')['status']);

		$this->assertSame(400, self::label('admin', $company->id, 'DK-22205', 'user')['status']);
		$this->assertSame(409, self::label('sales', $company->id, 'DK-11208', 'societe')['status']);
		$company->address = $company->town = '';
		$company->update($company->id, $user);
		$reply = self::label('sales', $company->id, 'DK-22205', 'societe');
		$this->assertSame(422, $reply['status']);
		$this->assertStringContainsString('L\'adresse de cette fiche', $reply['json']['error']);
	}

	/** Dolibarr 24.0.0 to 24.0.2 does not check this by itself: also run this test there, with DOLIBARR_VERSION. */
	public function testPrivateContactIsForItsCreatorOnly(): void
	{
		global $db;
		$own = self::customers()[0];
		$contact = Fixtures::contact($own, array('priv' => 1));
		$replies = fn () => array(
			self::label('limited', $contact->id, 'DK-22205', 'contact'),
			self::address('limited', 'socid='.$own->id.'&contactid='.$contact->id),
		);
		$list = fn () => str_replace(array('&amp;', '&#38;'), '&', self::as('limited', '/societe/contact.php?id='.$own->id)['body']);
		$icon = 'ajax/label.php?element=contact&id='.$contact->id.'"';
		foreach ($replies() as $i => $reply) {
			$this->assertSame(403, $reply['status'], (string) $i);
			$this->assertSame(array('error'), array_keys($reply['json']));
		}
		$this->assertStringNotContainsString($icon, $list());

		$db->query('UPDATE '.MAIN_DB_PREFIX.'socpeople SET fk_user_creat = '.((int) self::$limitedId).' WHERE rowid = '.((int) $contact->id));
		foreach ($replies() as $i => $reply) {
			$this->assertSame(200, $reply['status'], (string) $i);
		}
		$this->assertStringContainsString($icon, $list());
	}

	public function testPrintingAnAddressChangesNothing(): void
	{
		global $db;
		$company = Fixtures::company();
		$contact = Fixtures::contact($company);
		// Other tests may add records at the same time: only looks at these ones, and for the text of the free address
		$read = function () use ($db, $company, $contact) {
			$rows = array();
			foreach (array('societe' => $company->id, 'socpeople' => $contact->id) as $table => $id) {
				$rows[] = $db->fetch_array($db->query('SELECT * FROM '.MAIN_DB_PREFIX.$table.' WHERE rowid = '.((int) $id)));
				$rows[] = $db->fetch_array($db->query('SELECT COUNT(*) FROM '.MAIN_DB_PREFIX.$table." WHERE address LIKE '%rue jamais enregistrée%'"));
			}
			return $rows;
		};
		$before = $read();
		$this->assertSame(200, self::label('sales', $company->id, 'DK-22205', 'societe')['status']);
		$this->assertSame(200, self::label('sales', $contact->id, 'DK-22205', 'contact')['status']);
		$this->assertSame(200, self::free('sales', array('street' => '9 rue jamais enregistrée'))['status']);
		$this->assertSame(200, self::address('sales', 'socid='.$company->id.'&contactid='.$contact->id)['status']);
		$this->assertSame($before, $read());
	}

	/** The contact of an individual is printed alone from its card, from a shipment and from the Tools menu. */
	public function testContactOfAnIndividual(): void
	{
		$type = dol_getIdFromCode($GLOBALS['db'], 'TE_PRIVATE', 'c_typent', 'code', 'id');
		$individual = Fixtures::company(array('name' => 'MARTIN', 'typent_id' => $type));
		$contact = Fixtures::contact($individual, array('firstname' => 'Paul', 'lastname' => 'Martin', 'civility_code' => 'MR'));
		$fields = self::address('sales', 'socid='.$individual->id.'&contactid='.$contact->id)['json']['fields'];
		$replies = array(
			self::label('sales', $contact->id, 'DK-22205', 'contact'),
			self::label('reader', Fixtures::shipment($individual, $contact)->id),
			self::free('sales', $fields),
		);
		foreach ($replies as $reply) {
			$this->assertSame(200, $reply['status']);
			$this->assertSame("Monsieur Paul Martin\nQUAI NORD\n59650 VILLENEUVE D ASCQ", $reply['json']['destinataire']);
		}
	}

	public function testFreeLabelAccess(): void
	{
		// An internal user without any right may print, several times
		preg_match('/name="token" value="([^"]+)"/', self::as('other', self::MODULE.'/labels.php')['body'], $match);
		foreach (array(1, 2) as $time) {
			$reply = self::free('other', array(), $match[1]);
			$this->assertSame(200, $reply['status'], (string) $time);
			$this->assertStringEndsWith("Hélène Martin\n12 RUE DE L EGLISE\n59650 VILLENEUVE D ASCQ", $reply['json']['destinataire']);
			$this->assertSame('', $reply['json']['reference']);
		}
		$this->assertSame(403, self::free('other', array(), '')['status']);
		$this->assertSame(403, self::free('other', array(), 'wrong')['status']);
		$this->assertSame(400, self::as('other', self::MODULE.'/ajax/label.php?element=free&template=DK-22205&lastname=Martin&street=1&town=Lille&zipcode=59000')['status']);

		preg_match('/name="token" value="([^"]+)"|token=([0-9a-f]{20,})/', self::as('external', '/user/card.php')['body'], $match);
		$this->assertSame(403, self::free('external', array(), end($match))['status']);
		$this->assertStringNotContainsString('shippinglabel-page', self::as('external', self::MODULE.'/labels.php')['body']);

		$reply = self::free('other', array('town' => ''));
		$this->assertSame(422, $reply['status']);
		$this->assertStringContainsString('Ville', $reply['json']['error']);
		$this->assertSame(409, self::free('other', array('template' => 'DK-11208'))['status']);
	}

	public function testAddressIcon(): void
	{
		$company = Fixtures::company(array('name' => 'Client <b>Icône</b> & "Fils"'));
		$first = Fixtures::contact($company, array('lastname' => 'Premier'));
		$second = Fixtures::contact($company, array('lastname' => 'Second'));
		$card = '/societe/card.php?socid='.$company->id;
		$list = '/societe/contact.php?id='.$company->id;
		$icon = static fn (string $element, int $id): string => 'ajax/label.php?element='.$element.'&id='.$id.'"';
		$html = static fn (string $body): string => str_replace(array('&amp;', '&#38;'), '&', $body);

		$body = $html(self::as('sales', $card)['body']);
		$this->assertSame(1, substr_count($body, 'id="shippinglabel-dialog"'));
		$this->assertStringContainsString($icon('societe', $company->id), $body);
		$this->assertStringContainsString("Imprimer l'étiquette d'adresse", html_entity_decode($body, ENT_QUOTES));
		$this->assertDoesNotMatchRegularExpression('/data-name="[^"]*<b>/', $body);
		$this->assertStringContainsString('copyToClipboard', $body);

		$body = $html(self::as('sales', '/contact/card.php?id='.$first->id)['body']);
		$this->assertSame(1, substr_count($body, 'id="shippinglabel-dialog"'));
		$this->assertStringContainsString($icon('contact', $first->id), $body);

		$body = $html(self::as('sales', $list)['body']);
		$this->assertSame(1, substr_count($body, 'id="shippinglabel-dialog"'));
		foreach (array($icon('societe', $company->id), $icon('contact', $first->id), $icon('contact', $second->id)) as $url) {
			$this->assertStringContainsString($url, $body);
		}

		$this->assertStringNotContainsString('shippinglabel-', self::as('external', $card)['body']);
		$this->assertStringNotContainsString('shippinglabel-', self::as('other', $card)['body']);
		$body = $html(self::as('nocontact', $list)['body']);
		$this->assertStringNotContainsString('element=contact', $body);
		$empty = Fixtures::company(array('address' => '', 'zip' => '', 'town' => ''));
		$this->assertStringNotContainsString('shippinglabel-', self::as('sales', '/societe/card.php?socid='.$empty->id)['body']);
	}

	public function testPageOfTheToolsMenu(): void
	{
		global $mysoc;
		$menu = self::as('other', '/core/tools.php?mainmenu=tools&leftmenu=')['body'];
		$this->assertMatchesRegularExpression('~shippinglabel/labels\.php\?mainmenu=tools(&|&amp;)leftmenu=shippinglabel~', $menu);
		$this->assertStringContainsString('Imprimer des étiquettes', html_entity_decode($menu, ENT_QUOTES));
		$this->assertStringNotContainsString('labels.php', self::as('external', '/core/tools.php?mainmenu=tools&leftmenu=')['body']);

		$body = self::as('other', self::MODULE.'/labels.php')['body'];
		$position = 0;
		foreach (array('kind', 'civility_code', 'firstname', 'lastname', 'company', 'recipient', 'apartment', 'building', 'street', 'place', 'zipcode', 'town', 'country_id', 'state_id') as $field) {
			$next = strpos($body, 'name="'.$field.'"', $position);
			$this->assertNotFalse($next, $field);
			$position = $next;
		}
		foreach (array('shippinglabel_printer', 'shippinglabel_template', 'shippinglabel_copies', 'shippinglabel-submit') as $id) {
			$next = strpos($body, 'id="'.$id.'"', $position);
			$this->assertNotFalse($next, $id);
			$position = $next;
		}
		$this->assertMatchesRegularExpression('/<option value="'.((int) $mysoc->country_id).'" selected/', $body);
		$this->assertStringNotContainsString('shippinglabel-dialog', $body);
		$this->assertStringNotContainsString('id="socid"', $body);
		$this->assertStringNotContainsString('id="contactid"', $body);

		$body = self::as('nocontact', self::MODULE.'/labels.php')['body'];
		$this->assertStringContainsString('id="socid"', $body);
		$this->assertStringNotContainsString('id="contactid"', $body);
		$this->assertStringContainsString('id="contactid"', self::as('sales', self::MODULE.'/labels.php')['body']);
	}

	public function testAddressOfARecord(): void
	{
		$company = Fixtures::company(array('name' => 'Client Reprise'));
		$contact = Fixtures::contact($company, array('lastname' => 'Reprise'));
		$reply = self::address('sales', 'socid='.$company->id);
		$this->assertSame('Client Reprise', $reply['json']['fields']['company']);
		$this->assertStringContainsString('value="'.$contact->id.'"', $reply['json']['contacts']);
		$this->assertSame('Quai nord', self::address('sales', 'socid='.$company->id.'&contactid='.$contact->id)['json']['fields']['street']);

		$this->assertArrayNotHasKey('contacts', self::address('nocontact', 'socid='.$company->id)['json']);
		$this->assertSame(403, self::address('nocontact', 'socid='.$company->id.'&contactid='.$contact->id)['status']);
		foreach (array('other', 'external') as $profile) {
			$this->assertSame(403, self::address($profile, 'socid='.$company->id)['status']);
		}

		global $db;
		$this->assertSame('', self::address('other', 'country_id=1')['json']['states']);
		$canada = dol_getIdFromCode($db, 'CA', 'c_country', 'code', 'rowid');
		$this->assertStringContainsString('Alberta', self::address('other', 'country_id='.$canada)['json']['states']);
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

	/** Dolibarr's tooltips turn their text into HTML. */
	public function testFieldNamesStayTextInTheTooltip(): void
	{
		$names = array('<img src=x onerror=alert(1)>', '&lt;b&gt;', 'Logo & "Fils" été');
		$fields = array_merge(array('destinataire', 'reference'), array_map(fn ($name) => htmlspecialchars($name, ENT_QUOTES | ENT_XML1), $names));
		$source = Fixtures::lbx(sys_get_temp_dir().'/'.uniqid('lbx'), Fixtures::xml($fields));
		self::submit(array('action' => 'upload', 'templatefile' => new CURLFile($source, 'application/octet-stream', 'Tooltip.lbx')));
		unlink($source);
		$page = self::as('admin', self::MODULE.'/admin/setup.php')['body'];
		self::submit(array('action' => 'confirm_delete', 'value' => 'Tooltip', 'confirm' => 'yes'));

		// What the browser does: decode the attribute, then read the result as HTML
		$parse = function (string $html): DOMXPath {
			$document = new DOMDocument();
			@$document->loadHTML('<?xml encoding="utf-8"?>'.$html);
			return new DOMXPath($document);
		};
		$found = false;
		foreach ($parse($page)->query('//*[contains(@title, "Tooltip")]/@title') as $title) {
			$tooltip = $parse('<div>'.$title->nodeValue.'</div>');
			$text = $tooltip->query('//div')->item(0)->textContent;
			if (str_contains($text, 'destinataire')) {
				$found = true;
				$this->assertStringContainsString(implode(', ', $names), $text);
				$this->assertSame(0, $tooltip->query('//img|//b')->length);
			}
		}
		$this->assertTrue($found, 'Tooltip not found');
	}

	public function testUploadWarnsThatTemplatesArePublic(): void
	{
		$page = html_entity_decode(self::as('admin', self::MODULE.'/admin/setup.php')['body'], ENT_QUOTES);
		$this->assertStringContainsString('lisible sans connexion, même inactif', $page);
	}

	public function testUploadGoesThroughTheAntivirus(): void
	{
		global $conf, $db;
		$source = Fixtures::lbx(sys_get_temp_dir().'/'.uniqid('lbx'), Fixtures::xml());
		$path = DOL_DATA_ROOT.'/shippinglabel/templates/Scan.lbx';
		$upload = fn () => self::submit(array(
			'action' => 'upload', 'replace' => '1', 'templatefile' => new CURLFile($source, 'application/octet-stream', 'Scan.lbx'),
		));
		$command = fn (string $path) => dolibarr_set_const($db, 'MAIN_ANTIVIRUS_COMMAND', $path, 'chaine', 0, '', $conf->entity);
		dolibarr_set_const($db, 'MAIN_ANTIVIRUS_UPLOAD_ON', '1', 'chaine', 0, '', $conf->entity);
		try {
			// Exit code 1: virus found. Missing command: no verdict.
			foreach (array('/bin/false', '/bin/absent') as $refusing) {
				$command($refusing);
				$this->assertStringContainsString('antivirus de Dolibarr a refusé', $upload(), $refusing);
				$this->assertFileDoesNotExist($path, $refusing);
			}
			$command('/bin/true');
			$this->assertStringContainsString('data-template="Scan"', $upload());
			$this->assertFileExists($path);

			// A refusal leaves the template in use untouched
			$before = file_get_contents($path);
			Fixtures::lbx($source, Fixtures::xml(array('destinataire', 'reference', 'logo')));
			$command('/bin/false');
			$upload();
			$this->assertSame($before, file_get_contents($path));
		} finally {
			dolibarr_del_const($db, 'MAIN_ANTIVIRUS_UPLOAD_ON', $conf->entity);
			dolibarr_del_const($db, 'MAIN_ANTIVIRUS_COMMAND', $conf->entity);
			unlink($source);
			self::submit(array('action' => 'confirm_delete', 'value' => 'Scan', 'confirm' => 'yes'));
		}
	}

	public function testFilesThatAreNotPagesAnswerNothing(): void
	{
		$root = dirname(__DIR__, 2);
		$files = array_merge(glob($root.'/class/*.php'), glob($root.'/lib/*.php'), glob($root.'/core/modules/*.php'), glob($root.'/test/phpunit/{bootstrap,fake_proxy}.php', GLOB_BRACE));
		$this->assertNotEmpty($files);
		foreach ($files as $file) {
			$reply = self::request('', self::MODULE.substr($file, strlen($root)));
			$this->assertSame(array('status' => 200, 'body' => ''), $reply, $file);
		}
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
			foreach (array('setprinter', 'setoptions', 'set', 'del', 'setdoc', 'setbyroll', 'setrolls', 'upload', 'confirm_restore', 'confirm_delete', 'download') as $action) {
				$body = self::as($profile, self::MODULE.'/admin/setup.php', array(
					'action' => $action, 'token' => $token, 'printer' => 'Pirate', 'copies' => '9', 'value' => 'DK-11208', 'confirm' => 'yes',
				))['body'];
				$this->assertStringNotContainsString('shippinglabel-setup', $body);
				$this->assertStringNotContainsString('label.xml', $body);
			}
		}
		self::as('reader', self::MODULE.'/admin/setup.php?action=setbyroll&value=1&token='.$token);
		$this->assertSame('', self::constant('SHIPPINGLABEL_BY_ROLL'));
		$this->assertSame('Brother QL-700', self::constant('SHIPPINGLABEL_PRINTER'));
		$this->assertSame('1', self::constant('SHIPPINGLABEL_COPIES'));
		$this->assertSame('DK-22205', self::constant('SHIPPINGLABEL_ADDON_LBX'));
	}

	public function testActionWithoutTokenIsRejected(): void
	{
		self::submit(array('action' => 'setprinter', 'printer' => 'Pirate'), false);
		self::as('admin', self::MODULE.'/admin/setup.php?action=setdoc&value=DK-11208');
		self::as('admin', self::MODULE.'/admin/setup.php?action=setdoc&value=DK-11208&token=wrong');
		self::as('admin', self::MODULE.'/admin/setup.php?action=setbyroll&value=1');
		self::submit(array('action' => 'setrolls', 'roll[259]' => 'DK-22205'), false);
		$this->assertSame(array('', ''), array(self::constant('SHIPPINGLABEL_BY_ROLL'), self::constant('SHIPPINGLABEL_ROLL_DEFAULTS')));
		$this->assertSame('Brother QL-700', self::constant('SHIPPINGLABEL_PRINTER'));
		$this->assertSame('DK-22205', self::constant('SHIPPINGLABEL_ADDON_LBX'));
	}

	/** @return array<string,mixed> Settings given to the JavaScript of a page */
	private static function config(string $profile, string $path): array
	{
		self::assertSame(1, preg_match('/id="shippinglabel-(?:dialog|page|setup)"[^>]*data-config="([^"]*)"/', self::as($profile, $path)['body'], $match));
		return json_decode(html_entity_decode($match[1], ENT_QUOTES), true);
	}

	public function testTemplateByRoll(): void
	{
		$card = '/expedition/card.php?id='.self::$shipment->id;
		$page = self::submit(array('action' => 'set', 'value' => 'DK-11208'));
		$this->assertStringContainsString('Rouleau : 62 mm continu. Étiquette : 100 × 62 mm', $page);
		$this->assertStringContainsString('Rouleau : 38 × 90 mm. Étiquette : 90 × 38 mm', $page);
		$this->assertStringContainsString('Choisir le modèle selon le rouleau chargé', $page);
		$this->assertStringNotContainsString('name="roll[', $page, 'hidden while the option is off');
		foreach (array($card, self::MODULE.'/labels.php') as $path) {
			$config = self::config('reader', $path);
			$this->assertFalse($config['byRoll']);
			$this->assertSame(array('DK-11208' => 272, 'DK-22205' => 259), $config['formats']);
			$this->assertSame(array('id' => 259, 'name' => '62 mm continu'), $config['rolls'][279]);
			$body = html_entity_decode(self::as('reader', $path)['body'], ENT_QUOTES);
			foreach (array('>DK-22205 – 62 mm continu<', '>DK-11208 – 38 × 90 mm<', 'id="shippinglabel-roll"', '<details id="shippinglabel-label"') as $text) {
				$this->assertStringContainsString($text, $body);
			}
		}

		$page = self::submit(array('action' => 'setbyroll', 'value' => '1'));
		$this->assertStringContainsString('name="roll[259]"', $page);
		$this->assertStringContainsString('Modèle par défaut du rouleau 38 × 90 mm<', $page);
		$this->assertStringContainsString('name="roll[272]"', $page);
		$this->assertStringContainsString('pas prévu pour ce rouleau', self::submit(array('action' => 'setrolls', 'roll[259]' => 'DK-11208')));
		$this->assertSame('', self::constant('SHIPPINGLABEL_ROLL_DEFAULTS'));
		$page = self::submit(array('action' => 'setrolls', 'roll[259]' => '', 'roll[272]' => 'DK-11208'));
		$this->assertStringContainsString('<option value="DK-11208" selected>', $page);
		$config = self::config('reader', $card);
		$this->assertTrue($config['byRoll']);
		$this->assertSame(array(272 => 'DK-11208'), $config['rollDefaults']);
		$this->assertStringContainsString('du rouleau 38 × 90 mm', self::submit(array('action' => 'del', 'value' => 'DK-11208')));

		self::submit(array('action' => 'setbyroll', 'value' => '0'));
		self::submit(array('action' => 'del', 'value' => 'DK-11208'));
		global $conf, $db;
		foreach (array('SHIPPINGLABEL_BY_ROLL', 'SHIPPINGLABEL_ROLL_DEFAULTS') as $name) {
			dolibarr_del_const($db, $name, $conf->entity);
		}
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

		// The roll is the one of the new file
		$this->assertStringContainsString('Rouleau : 38 × 90 mm. Étiquette : 90 × 38 mm', self::submit(array('action' => 'upload', 'replace' => '1',
			'templatefile' => new CURLFile(dirname(__DIR__, 2).'/templates/DK-11208.lbx', 'application/octet-stream', 'DK-22205.lbx'))));
		$this->assertSame(array('DK-11208' => 272, 'DK-22205' => 272), self::config('admin', self::MODULE.'/admin/setup.php')['formats']);
		$this->assertStringContainsString('Rouleau : 62 mm continu.', self::submit(array('action' => 'confirm_restore', 'value' => 'DK-22205', 'confirm' => 'yes')));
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

	/** Sets the address check without the setup page. */
	private static function setAddressCheck(bool $enabled, string $key = ''): void
	{
		global $conf, $db;
		dolibarr_set_const($db, 'SHIPPINGLABEL_ADDRESS_CHECK', $enabled ? '1' : '0', 'chaine', 0, '', $conf->entity);
		dolibarr_del_const($db, 'SHIPPINGLABEL_LAPOSTE_KEY', $conf->entity);
		if ($key !== '') {
			dolibarr_set_const($db, 'SHIPPINGLABEL_LAPOSTE_KEY', $key, 'chaine', 0, '', $conf->entity);
		}
	}

	private static function verify(string $profile, array $fields = array(), ?string $token = null): array
	{
		if ($token === null) {
			preg_match('/name="anti-csrf-currenttoken" content="([^"]+)"/', self::as($profile, '/user/card.php')['body'], $match);
			$token = $match[1] ?? '';
		}
		$reply = self::as($profile, self::MODULE.'/ajax/verify.php', $fields + array('token' => $token, 'address' => '12 rue du Secret', 'zipcode' => '69002', 'town' => 'Lyon'));
		return array('status' => $reply['status'], 'json' => json_decode($reply['body'], true));
	}

	public function testSetupTabs(): void
	{
		foreach (array('setup' => 'shippinglabel-setup', 'address' => 'shippinglabel-address-setup') as $tab => $id) {
			$page = self::as('admin', self::MODULE.'/admin/'.$tab.'.php')['body'];
			$this->assertStringContainsString('id="'.$id.'"', $page);
			$this->assertStringContainsString('/admin/setup.php"', $page);
			$this->assertStringContainsString('/admin/address.php"', $page);
			$this->assertStringNotContainsString('ShippingLabel', preg_replace('/<script.*?<\/script>|data-config="[^"]*"/s', '', $page), 'Missing translation');
		}
	}

	public function testAddressCheckSettings(): void
	{
		global $db;
		self::setAddressCheck(false);
		$key = 'aB3+/'.bin2hex(random_bytes(16)).'==';
		try {
			$url = self::MODULE.'/admin/address.php';
			$toggle = static function (string $value) use ($url): string {
				preg_match('/action=setenabled&token=([0-9a-f]+)&value='.$value.'"/', self::as('admin', $url)['body'], $match);
				self::assertNotEmpty($match, 'Switch to '.$value);
				return html_entity_decode(self::as('admin', $url.'?action=setenabled&value='.$value.'&token='.$match[1])['body'], ENT_QUOTES);
			};
			$this->assertStringContainsString('Aucune clé n\'est enregistrée', $toggle('1'));
			$this->assertSame('1', self::constant('SHIPPINGLABEL_ADDRESS_CHECK'));

			$page = self::submit(array('action' => 'setkey', 'laposte_key' => ' '.$key.' '), true, 'admin', 'address');
			$this->assertStringContainsString('Une clé est enregistrée', $page);
			$this->assertStringNotContainsString($key, $page);
			$this->assertSame($key, self::constant('SHIPPINGLABEL_LAPOSTE_KEY'));
			$row = $db->fetch_object($db->query('SELECT value FROM '.MAIN_DB_PREFIX."const WHERE name = 'SHIPPINGLABEL_LAPOSTE_KEY'"));
			$this->assertStringStartsWith('dolcrypt:', $row->value);
			$this->assertStringNotContainsString($key, $row->value);

			self::submit(array('action' => 'setkey', 'laposte_key' => ''), true, 'admin', 'address');
			$this->assertSame($key, self::constant('SHIPPINGLABEL_LAPOSTE_KEY'));
			foreach (array('two words', "a\r\nX-Injected: 1", 'clé', str_repeat('a', 256)) as $wrong) {
				$this->assertStringContainsString('ni espace, ni accent', self::submit(array('action' => 'setkey', 'laposte_key' => $wrong), true, 'admin', 'address'));
				$this->assertSame($key, self::constant('SHIPPINGLABEL_LAPOSTE_KEY'));
			}
			$toggle('0');
			$this->assertSame(array('0', $key), array(self::constant('SHIPPINGLABEL_ADDRESS_CHECK'), self::constant('SHIPPINGLABEL_LAPOSTE_KEY')));

			// Without a token, with a wrong one, and by somebody else
			self::submit(array('action' => 'setkey', 'laposte_key' => 'pirate'), false, 'admin', 'address');
			self::as('admin', $url.'?action=setenabled&value=1');
			self::as('admin', $url.'?action=setenabled&value=1&token=wrong');
			self::as('admin', $url.'?action=delkey');
			foreach (array('editor', 'external') as $profile) {
				preg_match('/name="token" value="([^"]+)"|token=([0-9a-f]{20,})/', self::as($profile, '/user/card.php')['body'], $match);
				$token = end($match);
				$this->assertNotEmpty($token);
				foreach (array('setenabled', 'setkey', 'delkey') as $action) {
					$body = self::as($profile, $url, array('action' => $action, 'token' => $token, 'value' => '1', 'laposte_key' => 'pirate'))['body'];
					$this->assertStringNotContainsString('shippinglabel-address-setup', $body);
				}
			}
			$this->assertSame(array('0', $key), array(self::constant('SHIPPINGLABEL_ADDRESS_CHECK'), self::constant('SHIPPINGLABEL_LAPOSTE_KEY')));

			preg_match('/action=delkey&token=([0-9a-f]+)/', self::as('admin', $url)['body'], $match);
			$this->assertStringContainsString('Clé retirée', html_entity_decode(self::as('admin', $url.'?action=delkey&token='.$match[1])['body'], ENT_QUOTES));
			$this->assertSame('', self::constant('SHIPPINGLABEL_LAPOSTE_KEY'));
		} finally {
			self::setAddressCheck(false);
		}
	}

	public function testVerificationInTheForms(): void
	{
		$company = Fixtures::company();
		$contact = Fixtures::contact($company);
		$forms = array(
			'/societe/card.php?action=create', '/societe/card.php?action=edit&socid='.$company->id,
			'/contact/card.php?action=create', '/contact/card.php?action=create&socid='.$company->id, '/contact/card.php?action=edit&id='.$contact->id,
		);
		$block = 'id="shippinglabel-verify"';
		$key = 'test'.bin2hex(random_bytes(16));
		try {
			self::setAddressCheck(true, $key);
			foreach ($forms as $form) {
				$page = self::as('editor', $form)['body'];
				$this->assertSame(1, substr_count($page, $block), $form);
				$this->assertStringContainsString('verify_address.js', $page);
				foreach (array('<textarea', 'id="address"', 'id="zipcode"', 'id="town"', 'id="selectcountry_id"') as $field) {
					$this->assertStringContainsString($field, $page, $form);
				}
				$this->assertStringNotContainsString($key, $page);
				preg_match('/id="shippinglabel-verify"[^>]*data-config="([^"]*)"/', $page, $match);
				$this->assertSame(1, json_decode(html_entity_decode($match[1], ENT_QUOTES), true)['france']);
			}
			// Shown again after an error
			preg_match('/name="token" value="([^"]+)"/', self::as('editor', $forms[0])['body'], $match);
			foreach (array(
				'/societe/card.php' => array('action' => 'add', 'name' => ''),
				'/societe/card.php?socid='.$company->id => array('action' => 'update', 'name' => '', 'socid' => $company->id),
				'/contact/card.php' => array('action' => 'add', 'lastname' => ''),
				'/contact/card.php?id='.$contact->id => array('action' => 'update', 'lastname' => '', 'id' => $contact->id),
			) as $path => $fields) {
				$page = self::as('editor', $path, $fields + array('token' => $match[1], 'address' => '1 rue Sala', 'country_id' => '1'))['body'];
				$this->assertStringContainsString($block, $page, $path);
			}

			foreach (array('/societe/card.php?socid='.$company->id, '/contact/card.php?id='.$contact->id, '/societe/contact.php?id='.$company->id) as $card) {
				$this->assertStringNotContainsString($block, self::as('editor', $card)['body'], $card);
			}
			$this->assertStringNotContainsString($block, self::as('nocontact', $forms[1])['body']);
			foreach (array(array(false, $key), array(true, '')) as $settings) {
				self::setAddressCheck(...$settings);
				foreach ($forms as $form) {
					$this->assertStringNotContainsString($block, self::as('editor', $form)['body'], $form);
				}
			}
		} finally {
			self::setAddressCheck(false);
		}
	}

	public function testVerificationAccessAndLogs(): void
	{
		global $conf, $db;
		$log = DOL_DATA_ROOT.'/shippinglabel-test.log';
		$key = 'test'.bin2hex(random_bytes(16));
		$constants = array(
			// Nothing listens there: La Poste is never called
			'MAIN_PROXY_USE' => '1', 'MAIN_PROXY_HOST' => '127.0.0.1', 'MAIN_PROXY_PORT' => '9',
			'SYSLOG_HANDLERS' => '["mod_syslog_file"]', 'SYSLOG_LEVEL' => '7', 'SYSLOG_FILE' => $log,
		);
		$calls = static fn (): int => substr_count(is_file($log) ? file_get_contents($log) : '', 'ControlAdresse cannot be reached');
		try {
			activateModule('modSyslog');
			foreach ($constants as $name => $value) {
				dolibarr_set_const($db, $name, $value, 'chaine', 0, '', 0);
			}
			self::setAddressCheck(true, $key);

			foreach (array('nocontact', 'reader', 'external') as $profile) {
				$this->assertSame(403, self::verify($profile)['status'], $profile);
			}
			$this->assertNotSame(200, self::verify('editor', array(), '')['status']);
			$this->assertNotSame(200, self::verify('editor', array(), 'wrong')['status']);
			$this->assertSame(400, self::as('editor', self::MODULE.'/ajax/verify.php?address=x&zipcode=69002')['status']);
			$anonymous = self::request(tempnam(sys_get_temp_dir(), 'c'), self::MODULE.'/ajax/verify.php');
			$this->assertStringContainsString('name="password"', $anonymous['body']);
			$incomplete = self::verify('editor', array('address' => ''));
			$this->assertSame(422, $incomplete['status']);
			$this->assertStringStartsWith('Remplissez l\'adresse', $incomplete['json']['error']);
			self::setAddressCheck(false, $key);
			$this->assertSame(403, self::verify('editor')['status']);
			$this->assertSame(0, $calls());

			self::setAddressCheck(true, $key);
			foreach (array(array(), array('code' => '3184213503')) as $i => $fields) {
				$reply = self::verify('editor', $fields);
				$this->assertSame(422, $reply['status']);
				$this->assertStringContainsString('indisponible', $reply['json']['error']);
				$this->assertSame($i + 1, $calls());
			}
			$logs = file_get_contents($log);
			$this->assertStringContainsString('/ajax/verify.php', $logs);
			$this->assertStringNotContainsString($key, $logs);
			$this->assertStringNotContainsStringIgnoringCase('rue du Secret', $logs);
			$this->assertStringNotContainsStringIgnoringCase('rue%20du%20Secret', $logs);
		} finally {
			foreach (array_keys($constants) as $name) {
				dolibarr_del_const($db, $name, 0);
			}
			unActivateModule('modSyslog');
			self::setAddressCheck(false);
			$conf->setValues($db);
			@unlink($log);
		}
	}
}
