<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

use PHPUnit\Framework\TestCase;

/** Text of the label, scenario by scenario of the shipping-label-content spec. */
final class ContentTest extends TestCase
{
	private function lines(Expedition $shipment): array
	{
		global $langs, $mysoc;
		return explode("\n", ShippingLabelContent::build($shipment, $mysoc, $langs)['destinataire']);
	}

	public function testCompanyWithoutContact(): void
	{
		global $langs, $mysoc;
		$company = Fixtures::company(array('name' => 'Société Générale d\'Équipement'));
		$shipment = Fixtures::shipment($company);
		$this->assertSame(
			// No phone, email, VAT number, sender nor country
			array('destinataire' => "Société Générale d'Équipement\n12 RUE DE L EGLISE\n59000 LILLE", 'reference' => $shipment->ref),
			ShippingLabelContent::build($shipment, $mysoc, $langs)
		);
	}

	public function testContactOfTheOrder(): void
	{
		$company = Fixtures::company();
		$contact = Fixtures::contact($company);
		$this->assertSame(
			array($company->name, 'Hélène '.$contact->lastname, 'QUAI NORD', '59650 VILLENEUVE D ASCQ'),
			$this->lines(Fixtures::shipment($company, $contact))
		);
	}

	public function testContactWithoutAddress(): void
	{
		$company = Fixtures::company();
		$contact = Fixtures::contact($company, array('address' => '', 'zip' => '', 'town' => ''));
		$this->assertSame(
			array($company->name, 'Hélène '.$contact->lastname, '12 RUE DE L EGLISE', '59000 LILLE'),
			$this->lines(Fixtures::shipment($company, $contact))
		);
	}

	public function testContactOfAnotherCompany(): void
	{
		$other = Fixtures::company(array('address' => '1 quai Sud', 'zip' => '13000', 'town' => 'MARSEILLE'));
		$contact = Fixtures::contact($other);
		$shipment = Fixtures::shipment(Fixtures::company(), $contact);
		$this->assertSame(array($other->name, 'Hélène '.$contact->lastname, 'QUAI NORD'), array_slice($this->lines($shipment), 0, 3));

		$empty = Fixtures::contact($other, array('address' => '', 'zip' => '', 'town' => ''));
		$shipment = Fixtures::shipment(Fixtures::company(), $empty);
		$this->assertSame(array($other->name, 'Hélène '.$empty->lastname, '1 QUAI SUD', '13000 MARSEILLE'), $this->lines($shipment));
	}

	public function testIndividual(): void
	{
		global $db;
		$type = array('typent_id' => dol_getIdFromCode($db, 'TE_PRIVATE', 'c_typent', 'code', 'id'));
		$individual = Fixtures::company($type + array('name' => 'MARTIN'));
		$this->assertSame(array('MARTIN', '12 RUE DE L EGLISE', '59000 LILLE'), $this->lines(Fixtures::shipment($individual)));

		$contact = Fixtures::contact($individual, array('firstname' => 'Paul', 'lastname' => 'Martin', 'civility_code' => 'MR'));
		$this->assertSame(array('Monsieur Paul Martin', 'QUAI NORD', '59650 VILLENEUVE D ASCQ'), $this->lines(Fixtures::shipment($individual, $contact)));

		$other = Fixtures::contact($individual, array('lastname' => 'Durand', 'civility_code' => 'MME', 'address' => '', 'zip' => '', 'town' => ''));
		$this->assertSame(array('Madame Hélène Durand', '12 RUE DE L EGLISE', '59000 LILLE'), $this->lines(Fixtures::shipment($individual, $other)));

		// The type that matters is the one of the third party whose name would be printed.
		$company = Fixtures::company();
		$colleague = Fixtures::contact($company);
		$this->assertSame(array($company->name, 'Hélène '.$colleague->lastname), array_slice($this->lines(Fixtures::shipment($individual, $colleague)), 0, 2));
		$this->assertSame(array('Monsieur Paul Martin', 'QUAI NORD'), array_slice($this->lines(Fixtures::shipment($company, $contact)), 0, 2));
	}

	public function testCompanyNameOptionOfTheShippingNote(): void
	{
		global $conf;
		$company = Fixtures::company();
		$shipment = Fixtures::shipment($company, Fixtures::contact(Fixtures::company()));
		$conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT = '0';
		$name = $this->lines($shipment)[0];
		unset($conf->global->MAIN_USE_COMPANY_NAME_OF_CONTACT);
		$this->assertSame($company->name, $name);
	}

	public function testForeignCountryIsTheLastLine(): void
	{
		$company = Fixtures::company(array('country_id' => 2, 'country_code' => 'BE', 'zip' => '1000', 'town' => 'BRUXELLES'));
		$this->assertSame('BELGIQUE', array_slice($this->lines(Fixtures::shipment($company)), -1)[0]);
		$local = Fixtures::contact($company);
		$this->assertNotContains('BELGIQUE', $this->lines(Fixtures::shipment($company, $local)));
	}

	public function testMultilineAddress(): void
	{
		$company = Fixtures::company(array('address' => "Bâtiment C\r\n\r\n Quai 4 \r\n12 rue Haute"));
		$this->assertSame(array($company->name, 'BATIMENT C', 'QUAI 4', '12 RUE HAUTE', '59000 LILLE'), $this->lines(Fixtures::shipment($company)));
	}

	/** @return array<string,array{string,string,string,string}> Address, town, expected address and expected town */
	public static function frenchAddresses(): array
	{
		return array(
			'accents and comma' => array('12, rue de l\'Église', 'Villeneuve-d\'Ascq', '12 RUE DE L EGLISE', 'VILLENEUVE D ASCQ'),
			'abbreviation' => array('B.P. 18', 'St.Martin', 'BP 18', 'ST MARTIN'),
			'abbreviation without space' => array('Z.I.Ouest', 'Lille', 'ZI OUEST', 'LILLE'),
			'initial' => array('3 rue J.Moulin', 'Lille', '3 RUE J MOULIN', 'LILLE'),
			'ligature' => array('Sacré-Cœur', 'Lille', 'SACRE COEUR', 'LILLE'),
			'typographic apostrophe' => array('5 rue de l’Haÿ', 'Lille', '5 RUE DE L HAY', 'LILLE'),
			'slash and brackets' => array('12/14 rue Haute (cour)', 'Lille Cedex', '12 14 RUE HAUTE COUR', 'LILLE CEDEX'),
			'ampersand and hyphens' => array('12/14 rue Pierre & Marie Curie, Zone Est - Lot 3', 'Saint-Denis', '12 14 RUE PIERRE MARIE CURIE ZONE EST LOT 3', 'SAINT DENIS'),
			'typographic dashes' => array('Zone Est – Lot 3—4', 'Lille', 'ZONE EST LOT 3 4', 'LILLE'),
			'line without text' => array("-\n1 rue Haute", 'Lille', '1 RUE HAUTE', 'LILLE'),
			'more than 38 characters' => array('112 bis boulevard du Maréchal de Lattre de Tassigny', 'Lille', '112 BIS BOULEVARD DU MARECHAL DE LATTRE DE TASSIGNY', 'LILLE'),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider('frenchAddresses')]
	public function testFrenchAddress(string $address, string $town, string $expectedAddress, string $expectedTown): void
	{
		$company = Fixtures::company(array('address' => $address, 'zip' => '59650', 'town' => $town));
		$shipment = Fixtures::shipment($company);
		$this->assertSame(array($company->name, $expectedAddress, '59650 '.$expectedTown), $this->lines($shipment));

		// Neither the object in memory nor the saved one changes.
		$this->assertSame(array($address, $town), array($shipment->thirdparty->address, $shipment->thirdparty->town));
		$saved = Fixtures::fetch($shipment->id)->thirdparty;
		$this->assertSame(array($address, $town), array($saved->address, $saved->town));
	}

	public function testOverseasAddress(): void
	{
		global $db;
		$company = Fixtures::company(array(
			'address' => '3, rue de l\'Océan', 'zip' => '97400', 'town' => 'Saint-Denis', 'country_id' => dol_getIdFromCode($db, 'RE', 'c_country', 'code', 'rowid'), 'country_code' => 'RE',
		));
		$lines = $this->lines(Fixtures::shipment($company));
		$this->assertSame(array('3 RUE DE L OCEAN', '97400 SAINT DENIS'), array_slice($lines, 1, 2));
		$this->assertCount(4, $lines);
		$this->assertSame(mb_strtoupper($lines[3]), $lines[3]);
	}

	public function testForeignAddressKeepsItsAccents(): void
	{
		global $db;
		$company = Fixtures::company(array(
			'address' => 'Königstraße 5, 2. OG', 'zip' => '70173', 'town' => 'Köln', 'country_id' => dol_getIdFromCode($db, 'DE', 'c_country', 'code', 'rowid'), 'country_code' => 'DE',
		));
		$shipment = Fixtures::shipment($company);
		$this->assertSame(array($company->name, 'Königstraße 5, 2. OG', '70173 KÖLN', 'ALLEMAGNE'), $this->lines($shipment));
		$this->assertSame('Köln', $shipment->thirdparty->town);
	}

	public function testMissingCountryIsTheOneOfTheSender(): void
	{
		$shipment = Fixtures::shipment(Fixtures::company(array('address' => '1, allée Bleue', 'town' => 'Orléans')));
		$shipment->thirdparty->country_id = 0;
		$shipment->thirdparty->country_code = '';
		$this->assertSame(array('1 ALLEE BLEUE', '59000 ORLEANS'), array_slice($this->lines($shipment), 1));
	}

	public function testIncompleteAddress(): void
	{
		$shipment = Fixtures::shipment(Fixtures::company(array('address' => '', 'zip' => '59000', 'town' => '')));
		$this->expectExceptionMessage('ShippingLabelErrorAddress');
		$this->lines($shipment);
	}

	public function testPrintableStatuses(): void
	{
		$shipment = new Expedition($GLOBALS['db']);
		$printable = array();
		foreach (array(-1, 0, 1, 2, 3) as $status) {
			$shipment->status = $status;
			$printable[$status] = ShippingLabelContent::isPrintable($shipment);
		}
		$this->assertSame(array(-1 => false, 0 => false, 1 => true, 2 => true, 3 => true), $printable);
	}
}
