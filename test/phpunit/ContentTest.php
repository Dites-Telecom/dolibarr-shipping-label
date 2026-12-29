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
			array('destinataire' => "Société Générale d'Équipement\n12 rue de l'Église\n59000 LILLE", 'reference' => $shipment->ref),
			ShippingLabelContent::build($shipment, $mysoc, $langs)
		);
	}

	public function testContactOfTheOrder(): void
	{
		$company = Fixtures::company();
		$contact = Fixtures::contact($company);
		$this->assertSame(
			array($company->name, 'Hélène '.$contact->lastname, 'Quai nord', '59650 VILLENEUVE-D\'ASCQ'),
			$this->lines(Fixtures::shipment($company, $contact))
		);
	}

	public function testContactWithoutAddress(): void
	{
		$company = Fixtures::company();
		$contact = Fixtures::contact($company, array('address' => '', 'zip' => '', 'town' => ''));
		$this->assertSame(
			array($company->name, 'Hélène '.$contact->lastname, '12 rue de l\'Église', '59000 LILLE'),
			$this->lines(Fixtures::shipment($company, $contact))
		);
	}

	public function testContactOfAnotherCompany(): void
	{
		$other = Fixtures::company(array('address' => '1 quai Sud', 'zip' => '13000', 'town' => 'MARSEILLE'));
		$contact = Fixtures::contact($other);
		$shipment = Fixtures::shipment(Fixtures::company(), $contact);
		$this->assertSame(array($other->name, 'Hélène '.$contact->lastname, 'Quai nord'), array_slice($this->lines($shipment), 0, 3));

		$empty = Fixtures::contact($other, array('address' => '', 'zip' => '', 'town' => ''));
		$shipment = Fixtures::shipment(Fixtures::company(), $empty);
		$this->assertSame(array($other->name, 'Hélène '.$empty->lastname, '1 quai Sud', '13000 MARSEILLE'), $this->lines($shipment));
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
		$this->assertSame('Belgique', array_slice($this->lines(Fixtures::shipment($company)), -1)[0]);
		$local = Fixtures::contact($company);
		$this->assertNotContains('Belgique', $this->lines(Fixtures::shipment($company, $local)));
	}

	public function testMultilineAddress(): void
	{
		$company = Fixtures::company(array('address' => "Bâtiment C\r\n\r\n Quai 4 \r\n12 rue Haute"));
		$this->assertSame(array($company->name, 'Bâtiment C', 'Quai 4', '12 rue Haute', '59000 LILLE'), $this->lines(Fixtures::shipment($company)));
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
