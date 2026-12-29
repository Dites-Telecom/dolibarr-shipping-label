<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/pdf.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT.'/expedition/class/expedition.class.php';
require_once __DIR__.'/lbxfile.class.php';

/**
 * Builds the text printed on the label of a shipment.
 */
class ShippingLabelContent
{
	/**
	 * @param Expedition $shipment Shipment
	 * @return bool True if a label can be printed in its current status
	 */
	public static function isPrintable($shipment)
	{
		return in_array((int) $shipment->status, array(
			Expedition::STATUS_VALIDATED,
			Expedition::STATUS_SHIPMENT_IN_PROGRESS,
			Expedition::STATUS_CLOSED,
		), true);
	}

	/**
	 * Builds the fields of the label. The recipient is chosen like on Dolibarr's shipping note.
	 *
	 * @param Expedition $shipment      Shipment
	 * @param Societe    $sender        Company set up in Dolibarr
	 * @param Translate  $langs         Translations
	 * @return array{destinataire:string,reference:string} Fields of the label
	 * @throws ShippingLabelException If the address is incomplete
	 */
	public static function build($shipment, $sender, $langs)
	{
		if (empty($shipment->thirdparty) || !is_object($shipment->thirdparty)) {
			$shipment->fetch_thirdparty();
		}
		$company = $shipment->thirdparty;
		$contact = self::getDeliveryContact($shipment);

		$nameHolder = $company;
		$addressHolder = $company;
		if ($contact) {
			$otherCompany = $contact->socid != $company->id;
			// Same rule as the shipping note, where the constant is considered set when it is missing.
			if ($otherCompany && $contact->socid > 0 && getDolGlobalString('MAIN_USE_COMPANY_NAME_OF_CONTACT', '1')) {
				$nameHolder = $contact;
			}
			if (trim((string) $contact->address) !== '') {
				$addressHolder = $contact;
			} elseif ($otherCompany && $contact->socid > 0) {
				$contact->fetch_thirdparty();
				$addressHolder = is_object($contact->thirdparty) ? $contact->thirdparty : $company;
			}
		}

		if (trim((string) $addressHolder->address) === '' && trim((string) $addressHolder->town) === '') {
			throw new ShippingLabelException('ShippingLabelErrorAddress');
		}

		$parts = array(pdfBuildThirdpartyName($nameHolder, $langs));
		if ($contact) {
			$parts[] = $contact->getFullName($langs, 1);
		}
		$parts[] = dol_format_address($addressHolder, 0, "\n", $langs);
		$country = $addressHolder->country_code ? $addressHolder->country_code : $company->country_code;
		if ($country && $country !== $sender->country_code) {
			$langs->load('dict');
			$parts[] = $langs->transnoentitiesnoconv('Country'.$country);
		}

		return array('destinataire' => self::clean(implode("\n", $parts)), 'reference' => (string) $shipment->ref);
	}

	/**
	 * Finds the delivery contact where the shipping note looks for it: on the origin document if any,
	 * otherwise on the shipment.
	 *
	 * @param Expedition $shipment Shipment
	 * @return ?Contact Contact, or null
	 */
	private static function getDeliveryContact($shipment)
	{
		if ($shipment->origin && $shipment->origin_id && empty($shipment->origin_object)) {
			$shipment->fetch_origin();
		}
		$holder = is_object($shipment->origin_object) && $shipment->origin_object->id > 0 ? $shipment->origin_object : $shipment;
		$ids = (array) $holder->getIdContact('external', 'SHIPPING');
		if (!$ids) {
			return null;
		}
		$contact = new Contact($shipment->db);
		return $contact->fetch((int) reset($ids)) > 0 ? $contact : null;
	}

	/**
	 * @param string $text Text
	 * @return string Same text without blank lines nor spaces around lines
	 */
	private static function clean($text)
	{
		$lines = array_map('trim', preg_split('/\R/u', $text));
		return implode("\n", array_filter($lines, 'strlen'));
	}
}
