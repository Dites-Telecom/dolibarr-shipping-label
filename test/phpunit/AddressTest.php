<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/class/shippinglabeladdress.class.php';

/** Labels without a shipment: specs address-label-printing and free-label-printing. */
final class AddressTest extends TestCase
{
	private function country(string $code): string
	{
		return (string) dol_getIdFromCode($GLOBALS['db'], $code, 'c_country', 'code', 'rowid');
	}

	/** @param Societe|Contact $record */
	private function record($record): array
	{
		global $langs, $mysoc;
		$label = ShippingLabelContent::buildForRecord($record, $mysoc, $langs);
		$this->assertSame('', $label['reference']);
		return explode("\n", $label['destinataire']);
	}

	private function free(array $fields): array
	{
		global $db, $langs, $mysoc;
		$label = ShippingLabelAddress::build($db, $fields + array(
			'kind' => 'person', 'civility_code' => 'MME', 'firstname' => 'Hélène', 'lastname' => 'Martin', 'street' => '12, rue de l\'Église',
			'zipcode' => '59650', 'town' => 'Villeneuve-d\'Ascq', 'country_id' => '1',
		), $mysoc, $langs);
		$this->assertSame('', $label['reference']);
		return explode("\n", $label['destinataire']);
	}

	public function testThirdparty(): void
	{
		$company = Fixtures::company(array('name' => 'Société Générale', 'address' => '12, rue de l\'Église', 'zip' => '59650', 'town' => 'Villeneuve-d\'Ascq'));
		$this->assertSame(array('Société Générale', '12 RUE DE L\'EGLISE', '59650 VILLENEUVE-D\'ASCQ'), $this->record($company));
	}

	public function testContactOfAThirdparty(): void
	{
		$contact = new Contact($GLOBALS['db']);
		$contact->fetch(Fixtures::contact(Fixtures::company(array('name' => 'Client')), array('lastname' => 'Martin'))->id);
		$this->assertSame(array('Client', 'Hélène Martin', 'QUAI NORD', '59650 VILLENEUVE-D\'ASCQ'), $this->record($contact));
	}

	public function testContactOfAnIndividual(): void
	{
		global $db, $langs;
		$individual = Fixtures::company(array('name' => 'MARTIN', 'typent_id' => dol_getIdFromCode($db, 'TE_PRIVATE', 'c_typent', 'code', 'id')));
		$this->assertSame('TE_PRIVATE', $individual->typent_code);
		$this->assertSame(array('MARTIN', '12 RUE DE L\'EGLISE', '59000 LILLE'), $this->record($individual));

		$contact = new Contact($db);
		$contact->fetch(Fixtures::contact($individual, array('firstname' => 'Paul', 'lastname' => 'Martin', 'civility_code' => 'MR'))->id);
		$expected = array('Monsieur Paul Martin', 'QUAI NORD', '59650 VILLENEUVE-D\'ASCQ');
		$this->assertSame($expected, $this->record($contact));
		$this->assertSame($expected, $this->free(ShippingLabelAddress::fromRecord($individual, $contact, $langs)));	// Same label from the Tools menu

		$contact->civility_code = $contact->civility = $contact->firstname = $contact->lastname = '';
		$this->assertSame('MARTIN', $this->record($contact)[0]);
	}

	/** Dolibarr itself takes a third party without type nor VAT number for an individual. */
	public function testContactOfAThirdpartyWithoutType(): void
	{
		$contact = new Contact($GLOBALS['db']);
		$contact->fetch(Fixtures::contact(Fixtures::company(array('name' => 'Client', 'tva_intra' => '')), array('lastname' => 'Martin'))->id);
		$this->assertSame(array('Client', 'Hélène Martin'), array_slice($this->record($contact), 0, 2));
	}

	public function testContactWithoutThirdparty(): void
	{
		$contact = new Contact($GLOBALS['db']);
		$contact->fetch(Fixtures::contact(new Societe($GLOBALS['db']), array('socid' => 0, 'lastname' => 'Seul'))->id);
		$this->assertSame(array('Hélène Seul', 'QUAI NORD', '59650 VILLENEUVE-D\'ASCQ'), $this->record($contact));
	}

	public function testContactWithoutCountryUsesTheOneOfItsThirdparty(): void
	{
		$company = Fixtures::company(array('country_id' => $this->country('BE'), 'country_code' => 'BE', 'zip' => '1000', 'town' => 'Bruxelles'));
		$contact = new Contact($GLOBALS['db']);
		$contact->fetch(Fixtures::contact($company, array('country_id' => 0, 'address' => 'Rue de l\'Église 5', 'zip' => '4000', 'town' => 'Liège'))->id);
		$this->assertSame(array('Rue de l\'Église 5', '4000 LIÈGE', 'BELGIQUE'), array_slice($this->record($contact), 2));
	}

	public function testForeignContact(): void
	{
		$contact = new Contact($GLOBALS['db']);
		$contact->fetch(Fixtures::contact(Fixtures::company(), array(
			'country_id' => $this->country('DE'), 'address' => 'Königstraße 5', 'zip' => '70173', 'town' => 'Köln',
		))->id);
		$this->assertSame(array('Königstraße 5', '70173 KÖLN', 'ALLEMAGNE'), array_slice($this->record($contact), 2));
	}

	public function testRecordWithOnlyACountry(): void
	{
		$company = Fixtures::company(array('address' => '', 'zip' => '', 'town' => ''));
		$this->assertFalse(ShippingLabelContent::hasAddress($company));
		$this->expectExceptionMessage('ShippingLabelErrorRecordAddress');
		$this->record($company);
	}

	public function testPerson(): void
	{
		$lines = $this->free(array('apartment' => 'Apt. 4', 'company' => 'Ignorée', 'recipient' => 'Ignoré'));
		$this->assertSame(array('Madame Hélène Martin', 'APT 4', '12 RUE DE L\'EGLISE', '59650 VILLENEUVE-D\'ASCQ'), $lines);
	}

	public function testSixLinesAtMostInFrance(): void
	{
		$fields = array('company' => 'Société', 'recipient' => 'Service', 'apartment' => 'Apt 4', 'building' => 'Bât A', 'place' => 'BP 18');
		$this->assertCount(6, $this->free($fields));
		$this->assertCount(6, $this->free($fields + array('kind' => 'company')));
	}

	public function testCompany(): void
	{
		$lines = $this->free(array('kind' => 'company', 'company' => 'Société Générale d\'Équipement', 'recipient' => 'Service Qualité', 'apartment' => 'Apt 4', 'building' => ' Résidence  du Parc '));
		$this->assertSame(array('Société Générale d\'Équipement', 'Service Qualité', 'RESIDENCE DU PARC', '12 RUE DE L\'EGLISE', '59650 VILLENEUVE-D\'ASCQ'), $lines);
	}

	public function testForeignAddress(): void
	{
		$lines = $this->free(array('street' => 'Königstraße 5', 'zipcode' => '', 'town' => 'Köln', 'country_id' => $this->country('DE')));
		$this->assertSame(array('Königstraße 5', 'KÖLN', 'ALLEMAGNE'), array_slice($lines, 1));
	}

	public static function states(): array
	{
		return array(
			array('CA', 'AB', 'Calgary', 'CALGARY, Alberta, 90001'),
			array('IT', 'RM', 'Roma', '90001 ROMA RM'),
			array('FR', '59', 'Lille', '90001 LILLE'),
		);
	}

	#[DataProvider('states')]
	public function testState(string $country, string $state, string $town, string $expected): void
	{
		global $db;
		$sql = 'SELECT d.rowid FROM '.MAIN_DB_PREFIX.'c_departements d JOIN '.MAIN_DB_PREFIX.'c_regions r ON d.fk_region = r.code_region';
		$sql .= " WHERE d.code_departement = '".$db->escape($state)."' AND r.fk_pays = ".((int) $this->country($country));
		$row = $db->fetch_object($db->query($sql));
		$this->assertNotNull($row);
		$lines = $this->free(array('zipcode' => '90001', 'town' => $town, 'country_id' => $this->country($country), 'state_id' => (string) $row->rowid));
		$this->assertSame($expected, $lines[2]);
	}

	public static function missingFields(): array
	{
		return array(
			array(array('lastname' => ' '), 'Nom'),
			array(array('kind' => 'company', 'company' => ''), 'Raison sociale'),
			array(array('street' => ''), 'Numéro et voie'),
			array(array('zipcode' => ''), 'Code postal'),
			array(array('town' => ''), 'Ville'),
		);
	}

	#[DataProvider('missingFields')]
	public function testMissingField(array $fields, string $label): void
	{
		try {
			$this->free($fields);
			$this->fail('Accepted');
		} catch (ShippingLabelException $e) {
			$this->assertSame('Complétez le champ « '.$label.' ».', $e->translate($GLOBALS['langs']));
		}
	}

	public function testPostOfficeBoxReplacesTheStreet(): void
	{
		$this->assertSame('BP 18', $this->free(array('street' => '', 'place' => 'B.P. 18'))[1]);
	}

	public function testOverseasNeedsAZipCode(): void
	{
		$this->expectExceptionMessage('ShippingLabelErrorRequired');
		$this->free(array('zipcode' => '', 'country_id' => $this->country('RE')));
	}

	public static function savedAddresses(): array
	{
		return array(
			array('', false, array('', '', '', '')),
			array('12 rue de l\'Église', false, array('', '', '12 rue de l\'Église', '')),
			array("Résidence du Parc\r\n12 rue de l'Église\r\n\r\nBP 18", false, array('', 'Résidence du Parc', '12 rue de l\'Église', 'BP 18')),
			array("Zone industrielle\nRue des Artisans", true, array('', 'Zone industrielle', 'Rue des Artisans', '')),
			array("Apt A\nEsc B\nBât C\n1 rue D\nLieu E\nBP F", false, array('Apt A Esc B', 'Bât C', '1 rue D', 'Lieu E BP F')),
			array("Apt A\nEsc B\nBât C\n1 rue D\nLieu E\nBP F", true, array('', 'Apt A Esc B Bât C', '1 rue D', 'Lieu E BP F')),
		);
	}

	#[DataProvider('savedAddresses')]
	public function testSplit(string $address, bool $isCompany, array $expected): void
	{
		$this->assertSame($expected, array_values(ShippingLabelAddress::split($address, $isCompany)));
	}

	public function testFieldsOfARecord(): void
	{
		global $db, $langs;
		$company = Fixtures::company(array('name' => 'Client'));
		$contact = Fixtures::contact($company, array('lastname' => 'Martin', 'civility_code' => 'MME', 'civility_id' => 'MME'));
		$fields = ShippingLabelAddress::fromRecord($company, null, $langs);
		$this->assertSame(array('company', 'Client', '', '12 rue de l\'Église', '59000', '1'), array(
			$fields['kind'], $fields['company'], $fields['recipient'], $fields['street'], $fields['zipcode'], $fields['country_id'],
		));
		$fields = ShippingLabelAddress::fromRecord($company, $contact, $langs);
		$this->assertSame(array('Client', 'Madame Hélène Martin', 'Quai nord'), array($fields['company'], $fields['recipient'], $fields['street']));
		$contact->address = $contact->town = '';
		$this->assertSame('12 rue de l\'Église', ShippingLabelAddress::fromRecord($company, $contact, $langs)['street']);

		$company->typent_code = 'TE_PRIVATE';
		$fields = ShippingLabelAddress::fromRecord($company, null, $langs);
		$this->assertSame(array('person', '', '', 'Client'), array($fields['kind'], $fields['civility_code'], $fields['firstname'], $fields['lastname']));
		$fields = ShippingLabelAddress::fromRecord($company, $contact, $langs);
		$this->assertSame(array('person', 'MME', 'Hélène', 'Martin', ''), array(
			$fields['kind'], $fields['civility_code'], $fields['firstname'], $fields['lastname'], $fields['company'],
		));
	}
}
