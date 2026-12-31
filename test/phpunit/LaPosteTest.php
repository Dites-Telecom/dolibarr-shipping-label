<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/class/shippinglabellaposte.class.php';

/** Client whose replies are given by the test. They were noted from the real API, see the design of verify-french-address. */
final class FakeLaPoste extends ShippingLabelLaPoste
{
	/** @var string[] Decoded paths */
	public array $paths = array();

	public function __construct(private int $status, private string $body)
	{
	}

	protected function request($path)
	{
		$this->paths[] = rawurldecode($path);
		return array($this->status, $this->body);
	}
}

/** Address check with ControlAdresse, without calling La Poste. */
final class LaPosteTest extends TestCase
{
	private static function details(array $block, array $fields = array()): string
	{
		return json_encode($fields + array(
			'destinataire' => '', 'pointRemise' => '', 'numeroVoie' => '', 'libelleVoie' => '', 'lieuDit' => '', 'codePostal' => '95000',
			'codeCedex' => '', 'commune' => 'CERGY', 'codeInsee' => '95127', 'blocAdresse' => array_merge($block, array('95000 CERGY')),
		));
	}

	private static function fill(string $typed, array $block, array $fields = array()): array
	{
		return (new FakeLaPoste(200, self::details($block, $fields)))->choose('3184213503', $typed);
	}

	private function assertFails(string $error, FakeLaPoste $client, callable $call): void
	{
		try {
			$call($client);
			$this->fail('No error');
		} catch (ShippingLabelException $e) {
			$this->assertSame($error, $e->getMessage());
		}
	}

	#[TestWith(array('12, rue de la République', '69002', 'Lyon', '12 RUE DE LA REPUBLIQUE 69002 LYON'))]
	#[TestWith(array("chez M. Dupont\nBâtiment B\n2e étage\n12 rue de la République", '69002', 'Lyon', 'BATIMENT B 12 RUE DE LA REPUBLIQUE 69002 LYON'))]
	#[TestWith(array("12 rue Sala\r\nRés. du Port", '69002', '', 'RESIDENCE DU PORT 12 RUE SALA 69002'))]
	#[TestWith(array('8 bd du Port', '', 'Cergy', '8 BOULEVARD DU PORT CERGY'))]
	#[TestWith(array('8 bld du Port', '95000', 'Cergy', '8 BOULEVARD DU PORT 95000 CERGY'))]
	#[TestWith(array('8 bvd du Port', '95000', 'Cergy', '8 BOULEVARD DU PORT 95000 CERGY'))]
	#[TestWith(array('8 blvd du Port', '95000', 'Cergy', '8 BOULEVARD DU PORT 95000 CERGY'))]
	#[TestWith(array('8 boul. du Port', '95000', 'Cergy', '8 BOULEVARD DU PORT 95000 CERGY'))]
	#[TestWith(array('10 rue du fg St-Honoré', '75008', 'Paris', '10 RUE DU FAUBOURG SAINT HONORE 75008 PARIS'))]
	#[TestWith(array('10 rue du fbg Ste-Anne', '75008', 'Paris', '10 RUE DU FAUBOURG SAINTE ANNE 75008 PARIS'))]
	#[TestWith(array('Gehren', '68690', 'Moosch', 'GEHREN 68690 MOOSCH'))]
	public function testTextSent(string $address, string $zip, string $town, string $expected): void
	{
		$client = new FakeLaPoste(200, '[]');
		$this->assertSame(array(), $client->search($address, $zip, $town));
		$this->assertSame(array('?q='.$expected), $client->paths);
	}

	public function testAddressesKeepTheirOrder(): void
	{
		$client = new FakeLaPoste(200, '[{"code":"2","adresse":"BATIMENT A LOTISSEMENT CROIX PETIT 17 BOULEVARD DU PORT 95000 CERGY"},{"code":"1","adresse":"17 BOULEVARD DU PORT 95000 CERGY"}]');
		$this->assertSame(array(
			array('label' => 'BATIMENT A LOTISSEMENT CROIX PETIT 17 BOULEVARD DU PORT 95000 CERGY', 'code' => '2'),
			array('label' => '17 BOULEVARD DU PORT 95000 CERGY', 'code' => '1'),
		), $client->search('17 boulevard du Port', '95000', 'Cergy'));
	}

	public function testIncompleteAddressIsNotSent(): void
	{
		foreach (array(array('', '69002', 'Lyon'), array(" \n ", '69002', 'Lyon'), array('12 rue Sala', '', ' ')) as $fields) {
			$client = new FakeLaPoste(200, '[]');
			$this->assertFails('ShippingLabelErrorVerifyIncomplete', $client, static fn ($c) => $c->search(...$fields));
			$this->assertSame(array(), $client->paths);
		}
	}

	#[TestWith(array('12, rue de la république', array('12 RUE DE LA REPUBLIQUE'), '12 RUE DE LA REPUBLIQUE'))]
	#[TestWith(array('12 bis rue Sala', array('12 BIS RUE SALA'), '12 BIS RUE SALA'))]
	#[TestWith(array('17 boulevard du Port', array('BATIMENT A LOTISSEMENT CROIX PETIT', '17 BOULEVARD DU PORT'), "BATIMENT A LOTISSEMENT CROIX PETIT\n17 BOULEVARD DU PORT"))]
	#[TestWith(array("Bât. A\n17 boulevard du Port", array('BATIMENT A LOTISSEMENT CROIX PETIT', '17 BOULEVARD DU PORT'), "BATIMENT A LOTISSEMENT CROIX PETIT\n17 BOULEVARD DU PORT"))]
	#[TestWith(array("17 boulevard du Port\nBât. A", array('BATIMENT A LOTISSEMENT CROIX PETIT', '17 BOULEVARD DU PORT'), "BATIMENT A LOTISSEMENT CROIX PETIT\n17 BOULEVARD DU PORT"))]
	#[TestWith(array("2e étage\nBât. A\n17 boulevard du Port", array('BATIMENT A LOTISSEMENT CROIX PETIT', '17 BOULEVARD DU PORT'), "2e étage\nBATIMENT A LOTISSEMENT CROIX PETIT\n17 BOULEVARD DU PORT"))]
	#[TestWith(array("Bâtiment Z\n17 boulevard du Port", array('BATIMENT A LOTISSEMENT CROIX PETIT', '17 BOULEVARD DU PORT'), "Bâtiment Z\nBATIMENT A LOTISSEMENT CROIX PETIT\n17 BOULEVARD DU PORT"))]
	#[TestWith(array("Bâtiment B\n12 rue de la republique\n2e étage", array('12 RUE DE LA REPUBLIQUE'), "Bâtiment B\n12 RUE DE LA REPUBLIQUE\n2e étage"))]
	#[TestWith(array("118 rue du 8 mai 1945\nBP 90205", array('118 RUE DU 8 MAI 1945', 'BP 90205'), "118 RUE DU 8 MAI 1945\nBP 90205"))]
	#[TestWith(array('Gehren', array('GEHREN'), 'GEHREN'))]
	#[TestWith(array('', array('12 RUE SALA'), '12 RUE SALA'))]
	#[TestWith(array('BP 12', array(), 'BP 12'))]
	public function testAddressFilledIn(string $typed, array $block, string $expected): void
	{
		$this->assertSame(array('address' => $expected, 'zipcode' => '95000', 'town' => 'CERGY'), self::fill($typed, $block));
	}

	public function testCedexAndNameOfTheCompany(): void
	{
		$fields = self::fill('118 rue du 8 mai 1945', array('ARAPL', '118 RUE DU 8 MAI 1945', 'BP 90205'), array(
			'destinataire' => 'ARAPL', 'codePostal' => '59650', 'codeCedex' => '59654', 'commune' => 'VILLENEUVE D ASCQ CEDEX',
		));
		$this->assertSame(array('address' => "118 RUE DU 8 MAI 1945\nBP 90205", 'zipcode' => '59654', 'town' => 'VILLENEUVE D ASCQ CEDEX'), $fields);
	}

	#[TestWith(array(401, '{"code":"UNAUTHORIZED"}', 'ShippingLabelErrorVerifyKey'))]
	#[TestWith(array(403, '{}', 'ShippingLabelErrorVerifyQuota'))]
	#[TestWith(array(429, '', 'ShippingLabelErrorVerifyQuota'))]
	#[TestWith(array(500, '[]', 'ShippingLabelErrorVerifyUnavailable'))]
	#[TestWith(array(302, '', 'ShippingLabelErrorVerifyUnavailable'))]
	#[TestWith(array(0, '', 'ShippingLabelErrorVerifyUnavailable'))]
	#[TestWith(array(200, '<html>', 'ShippingLabelErrorVerifyUnavailable'))]
	#[TestWith(array(200, '"text"', 'ShippingLabelErrorVerifyUnavailable'))]
	public function testFailures(int $status, string $body, string $error): void
	{
		$this->assertFails($error, new FakeLaPoste($status, $body), static fn ($c) => $c->search('12 rue Sala', '69002', 'Lyon'));
		$this->assertFails($error, new FakeLaPoste($status, $body), static fn ($c) => $c->choose('3184213503', '12 rue Sala'));
	}

	public function testUnexpectedReplies(): void
	{
		foreach (array('["x"]', '[{"adresse":"X"}]', '[{"adresse":["X"],"code":"1"}]', '[{"adresse":"X","code":"../1"}]') as $body) {
			$this->assertFails('ShippingLabelErrorVerifyUnavailable', new FakeLaPoste(200, $body), static fn ($c) => $c->search('12 rue Sala', '69002', 'Lyon'));
		}
		foreach (array('{"commune":"LYON"}', '{"commune":"LYON","codePostal":"69002","blocAdresse":[["X"]]}', self::details(array('X'), array('commune' => ''))) as $body) {
			$this->assertFails('ShippingLabelErrorVerifyUnavailable', new FakeLaPoste(200, $body), static fn ($c) => $c->choose('1', '12 rue Sala'));
		}
	}

	public function testUnknownCode(): void
	{
		$this->assertFails('ShippingLabelErrorVerifyExpired', new FakeLaPoste(200, '{}'), static fn ($c) => $c->choose('999999', '12 rue Sala'));
		foreach (array('', '../adresses', '1?q=x', "1\n") as $code) {
			$client = new FakeLaPoste(200, '{}');
			$this->assertFails('ShippingLabelErrorRequest', $client, static fn ($c) => $c->choose($code, '12 rue Sala'));
			$this->assertSame(array(), $client->paths);
		}
	}

	public function testFloorIsNotAStreet(): void
	{
		foreach (array('2e étage', '1er étage', '3ème étage', '3 ème étage', '2nd étage') as $floor) {
			$this->assertSame(1, ShippingLabelAddress::findStreet(array($floor, '12 rue Sala')), $floor);
		}
		foreach (array('12 rue Sala', '12 bis rue Sala', '12B rue Sala', '12, rue Sala', '5 esplanade du Port') as $street) {
			$this->assertSame(0, ShippingLabelAddress::findStreet(array($street, 'Lieu-dit')), $street);
		}
	}
}
