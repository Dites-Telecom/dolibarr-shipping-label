<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Test data.
 */
class Fixtures
{
	/** @var int */
	private static $counter = 0;

	/**
	 * @param array<string,mixed> $fields Fields to override
	 * @return Societe Saved company
	 */
	public static function company($fields = array())
	{
		global $db, $user;
		$company = new Societe($db);
		$values = $fields + array(
			'name' => 'Client '.uniqid(), 'client' => 1, 'code_client' => 'auto', 'address' => '12 rue de l\'Église', 'zip' => '59000', 'town' => 'LILLE',
			'country_id' => 1, 'country_code' => 'FR', 'phone' => '0320000000', 'email' => 'client@example.com', 'tva_intra' => 'FR12345678901',
		);
		foreach ($values as $name => $value) {
			$company->$name = $value;
		}
		self::check($company->create($user), $company);
		$company->fetch($company->id);
		return $company;
	}

	/**
	 * @param Societe             $company Company
	 * @param array<string,mixed> $fields  Fields to override
	 * @return Contact Saved contact
	 */
	public static function contact($company, $fields = array())
	{
		global $db, $user;
		$contact = new Contact($db);
		$values = $fields + array(
			'socid' => $company->id, 'firstname' => 'Hélène', 'lastname' => 'D\'Arçay '.(++self::$counter), 'statut' => 1,
			'address' => 'Quai nord', 'zip' => '59650', 'town' => 'VILLENEUVE-D\'ASCQ', 'country_id' => 1, 'phone_pro' => '0320111111', 'email' => 'contact@example.com',
		);
		foreach ($values as $name => $value) {
			$contact->$name = $value;
		}
		self::check($contact->create($user), $contact);
		return $contact;
	}

	/**
	 * Creates an order and its validated shipment.
	 *
	 * @param Societe  $company Company
	 * @param ?Contact $contact Delivery contact of the order
	 * @param int      $status  Status of the shipment
	 * @return Expedition Shipment, freshly read
	 */
	public static function shipment($company, $contact = null, $status = 1)
	{
		global $db, $user;
		$order = new Commande($db);
		$order->socid = $company->id;
		$order->date = dol_now();
		self::check($order->create($user), $order);
		if ($contact) {
			self::check($order->add_contact($contact->id, 'SHIPPING', 'external'), $order);
		}
		$shipment = new Expedition($db);
		$shipment->socid = $company->id;
		$shipment->origin = $shipment->origin_type = 'commande';
		$shipment->origin_id = $order->id;
		self::check($shipment->create($user), $shipment);
		$ref = 'SH2612-'.$shipment->id;
		$db->query('UPDATE '.MAIN_DB_PREFIX."expedition SET ref = '".$ref."', fk_statut = ".((int) $status).' WHERE rowid = '.((int) $shipment->id));
		return self::fetch($shipment->id);
	}

	/**
	 * @param int $id Shipment id
	 * @return Expedition Shipment
	 */
	public static function fetch($id)
	{
		global $db;
		$shipment = new Expedition($db);
		self::check($shipment->fetch($id), $shipment);
		$shipment->fetch_thirdparty();
		return $shipment;
	}

	/**
	 * Writes a template file.
	 *
	 * @param string      $path Path
	 * @param ?string     $xml  label.xml, or null to leave it out
	 * @return string Path
	 */
	public static function lbx($path, $xml)
	{
		$zip = new ZipArchive();
		$zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
		if ($xml !== null) {
			$zip->addFromString('label.xml', $xml);
		}
		$zip->addFromString('prop.xml', '<x/>');
		$zip->close();
		return $path;
	}

	/**
	 * @param string[] $fields Object names
	 * @param string   $paper  Attributes of style:paper
	 * @return string label.xml
	 */
	public static function xml($fields = array('destinataire', 'reference'), $paper = 'width="175.7pt" height="82.2pt" orientation="portrait" autoLength="false"')
	{
		$xml = '<pt:document xmlns:pt="'.LbxFile::NS_MAIN.'" xmlns:style="'.LbxFile::NS_STYLE.'"><style:paper '.$paper.'/>';
		foreach ($fields as $field) {
			$xml .= '<pt:expanded objectName="'.$field.'"/>';
		}
		return $xml.'</pt:document>';
	}

	/**
	 * @param int    $result Result of a Dolibarr call
	 * @param object $object Object holding the error
	 * @return void
	 */
	private static function check($result, $object)
	{
		if ($result <= 0) {
			throw new RuntimeException(get_class($object).': '.$object->error.' '.implode(', ', (array) $object->errors));
		}
	}
}
