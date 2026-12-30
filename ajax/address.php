<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Data of the page of the Tools menu, as JSON. Parameters, one of:
 * - socid, and contactid if a contact is chosen: fields of the form, and list of contacts if there is no contactid;
 * - country_id: list of states, empty when the addresses of this country do not show it, and whether it is French.
 */

if (!defined('NOTOKENRENEWAL')) {
	define('NOTOKENRENEWAL', '1');
}
if (!defined('NOREQUIREMENU')) {
	define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
	define('NOREQUIREHTML', '1');
}
if (!defined('NOREQUIREAJAX')) {
	define('NOREQUIREAJAX', '1');
}

$res = @include dirname(__DIR__, 2).'/main.inc.php';	// Module in htdocs/shippinglabel
if (!$res) {
	$res = @include dirname(__DIR__, 3).'/main.inc.php';	// Module in htdocs/custom/shippinglabel
}
if (!$res) {
	http_response_code(500);
	exit;
}
/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Societe $mysoc
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once dirname(__DIR__).'/class/shippinglabeladdress.class.php';
require_once dirname(__DIR__).'/lib/shippinglabel.lib.php';

$langs->loadLangs(array('companies', 'shippinglabel@shippinglabel'));
top_httphead('application/json');
header('Cache-Control: no-store');

$denied = array('error' => $langs->transnoentities('ShippingLabelErrorRecordDenied'));
if (!isModEnabled('shippinglabel') || !empty($user->socid)) {
	shippinglabel_reply(403, $denied);
}

if (GETPOSTISSET('country_id')) {
	$countryId = GETPOSTINT('country_id');
	$country = $countryId > 0 ? getCountry($countryId, '2', $db) : $mysoc->country_code;
	$hasState = $countryId > 0 && in_array($country, ShippingLabelAddress::COUNTRIES_WITH_STATE, true);
	$formcompany = new FormCompany($db);
	shippinglabel_reply(200, array(
		'states' => $hasState ? $formcompany->select_state(0, $countryId, '') : '',
		'french' => in_array($country, ShippingLabelContent::FRENCH_COUNTRIES, true),
	));
}

$company = shippinglabel_fetch_record($db, $user, 'societe', GETPOSTINT('socid'));
$contactId = GETPOSTINT('contactid');
$contact = $contactId > 0 ? shippinglabel_fetch_record($db, $user, 'contact', $contactId) : null;
if (!$company || ($contactId > 0 && (!$contact || $contact->socid != $company->id))) {
	shippinglabel_reply(403, $denied);
}
$reply = array('fields' => ShippingLabelAddress::fromRecord($company, $contact, $langs));
if (!$contact && $user->hasRight('societe', 'contact', 'lire')) {
	$form = new Form($db);
	$reply['contacts'] = $form->selectcontacts($company->id, '', 'contactid', 1, '', '', 0, '', 1);
}
shippinglabel_reply(200, $reply);
