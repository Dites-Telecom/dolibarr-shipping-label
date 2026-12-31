<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

require_once __DIR__.'/shippinglabelcontent.class.php';

/**
 * Address typed in the page of the Tools menu. Its fields follow the lines advised by La Poste. Never saved.
 */
class ShippingLabelAddress
{
	/** Text fields of the form */
	const FIELDS = array('firstname', 'lastname', 'company', 'recipient', 'apartment', 'building', 'street', 'place', 'zipcode', 'town');

	/** Country codes for which dol_format_address() writes the state */
	const COUNTRIES_WITH_STATE = array('AU', 'CA', 'US', 'CN', 'GB', 'UK', 'ES', 'TR', 'JP', 'IT', 'IN');

	/**
	 * Builds the fields of the label.
	 *
	 * @param DoliDB               $db     Database handler
	 * @param array<string,string> $fields Fields of the form: "kind" (person or company), "civility_code", "country_id", "state_id" and FIELDS
	 * @param Societe              $sender Company set up in Dolibarr
	 * @param Translate            $langs  Translations
	 * @return array{destinataire:string,reference:string} Fields of the label
	 * @throws ShippingLabelException If a mandatory field is empty
	 */
	public static function build($db, $fields, $sender, $langs)
	{
		$langs->loadLangs(array('companies', 'dict'));
		foreach (self::FIELDS as $name) {
			$fields[$name] = trim(preg_replace('/\s+/u', ' ', $fields[$name] ?? ''));
		}
		$isCompany = ($fields['kind'] ?? '') === 'company';
		$countryId = (int) ($fields['country_id'] ?? 0);
		$country = $countryId > 0 ? (string) getCountry($countryId, '2', $db) : '';
		$country = $country ? $country : (string) $sender->country_code;

		$required = array(
			$isCompany ? 'CompanyName' : 'Lastname' => $fields[$isCompany ? 'company' : 'lastname'],
			'ShippingLabelStreet' => $fields['street'].$fields['place'],
			'Zip' => in_array($country, ShippingLabelContent::FRENCH_COUNTRIES, true) ? $fields['zipcode'] : '-',
			'Town' => $fields['town'],
		);
		foreach ($required as $label => $value) {
			if ($value === '') {
				throw new ShippingLabelException('ShippingLabelErrorRequired', array($langs->transnoentities($label)));
			}
		}

		$holder = new Societe($db);
		$lines = array($isCompany ? '' : $fields['apartment'], $fields['building'], $fields['street'], $fields['place']);
		$holder->address = implode("\n", array_filter($lines, 'strlen'));
		$holder->zip = $fields['zipcode'];
		$holder->town = $fields['town'];
		$holder->country_code = $country;
		if (in_array($country, self::COUNTRIES_WITH_STATE, true) && (int) ($fields['state_id'] ?? 0) > 0) {
			$state = getState((int) $fields['state_id'], 'all', $db, 0, $langs, 0);
			if (is_array($state)) {
				$holder->state = $state['label'];
				$holder->state_code = $state['code'];
			}
		}

		if ($isCompany) {
			$names = array($fields['company'], $fields['recipient']);
		} else {
			$person = new Contact($db);
			$person->civility_code = $fields['civility_code'] ?? '';
			$person->firstname = $fields['firstname'];
			$person->lastname = $fields['lastname'];
			$names = array($person->getFullName($langs, 1));
		}
		return array('destinataire' => ShippingLabelContent::compose($names, $holder, $country, $sender, $langs), 'reference' => '');
	}

	/**
	 * Fills the form from a third party, or from a contact and its third party.
	 *
	 * @param Societe   $company Third party
	 * @param ?Contact  $contact Contact
	 * @param Translate $langs   Translations
	 * @return array<string,string> Fields of the form, see build()
	 */
	public static function fromRecord($company, $contact, $langs)
	{
		$langs->load('dict');
		$isCompany = $company && !ShippingLabelContent::isIndividual($company);
		$holder = $contact && (!$company || ShippingLabelContent::hasAddress($contact)) ? $contact : $company;

		$fields = array_fill_keys(self::FIELDS, '');
		$fields['kind'] = $isCompany ? 'company' : 'person';
		$fields['civility_code'] = '';
		if ($isCompany) {
			$fields['company'] = (string) $company->name;
			$fields['recipient'] = $contact ? $contact->getFullName($langs, 1) : '';
		} elseif ($contact) {
			$fields['civility_code'] = (string) $contact->civility_code;
			$fields['firstname'] = (string) $contact->firstname;
			$fields['lastname'] = (string) $contact->lastname;
		} else {
			$fields['lastname'] = (string) $company->name;	// Dolibarr only keeps the full name of an individual
		}

		$fields = array_merge($fields, self::split((string) $holder->address, $isCompany));
		$fields['zipcode'] = (string) $holder->zip;
		$fields['town'] = (string) $holder->town;
		$countryId = $holder->country_id ? $holder->country_id : ($company ? $company->country_id : 0);
		$fields['country_id'] = (string) (int) $countryId;
		$fields['state_id'] = (string) (int) $holder->state_id;
		return $fields;
	}

	/**
	 * @param string[] $lines Lines of an address, without any blank one
	 * @return int Index of the line of the street: the first one that starts with a number, but not with an
	 *             ordinal such as "2e étage", otherwise the last one
	 */
	public static function findStreet($lines)
	{
		foreach ($lines as $i => $line) {
			if (preg_match('/^\d/', $line) && !preg_match('/^\d+\s?(?:er|[eè]re|e|[eè]me|nde?)\b/iu', $line)) {
				return $i;
			}
		}
		return max(0, count($lines) - 1);
	}

	/**
	 * Shares the lines of an address between the fields of the form, without losing any.
	 *
	 * @param string $address   Address as saved by Dolibarr
	 * @param bool   $isCompany True if the form has no field for an apartment
	 * @return array{apartment:string,building:string,street:string,place:string} Fields
	 */
	public static function split($address, $isCompany)
	{
		$lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $address)), 'strlen'));
		$street = self::findStreet($lines);
		$above = array_slice($lines, 0, $street);
		$building = $isCompany ? implode(' ', $above) : (string) array_pop($above);
		return array(
			'apartment' => $isCompany ? '' : implode(' ', $above),
			'building' => $building,
			'street' => $lines[$street] ?? '',
			'place' => implode(' ', array_slice($lines, $street + 1)),
		);
	}
}
