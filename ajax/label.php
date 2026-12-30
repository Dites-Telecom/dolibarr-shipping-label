<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Returns, as JSON, the text to print on a label.
 * Parameters: template (name of an enabled template), element ("shipment" by default, "societe", "contact" or "free"),
 * and id, or the fields of ShippingLabelAddress for "free". These are only accepted by POST, with a token:
 * the web server would log them in an URL.
 */

if (!defined('CSRFCHECK_WITH_TOKEN')) {
	define('CSRFCHECK_WITH_TOKEN', '1');	// Only applies to POST requests here
}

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
require_once dirname(__DIR__).'/class/shippinglabeladdress.class.php';
require_once dirname(__DIR__).'/class/shippinglabeltemplates.class.php';
require_once dirname(__DIR__).'/lib/shippinglabel.lib.php';

$langs->loadLangs(array('companies', 'shippinglabel@shippinglabel'));
top_httphead('application/json');
header('Cache-Control: no-store');

$element = GETPOST('element', 'aZ09');
$element = $element ? $element : 'shipment';
$id = GETPOSTINT('id');
$isShipment = $element === 'shipment';
$denied = array('error' => $langs->transnoentities($isShipment ? 'ShippingLabelErrorDenied' : 'ShippingLabelErrorRecordDenied'));

if (!isModEnabled('shippinglabel') || !empty($user->socid)) {
	shippinglabel_reply(403, $denied);
}

$record = null;
if ($isShipment) {
	// Same check as the shipment card: entity, and sales representative when the user only sees their own customers.
	$record = new Expedition($db);
	if ($id <= 0 || !$user->hasRight('expedition', 'lire')
		|| !restrictedArea($user, 'expedition', $id, '', '', 'fk_soc', 'rowid', 0, 1) || $record->fetch($id) <= 0) {
		shippinglabel_reply(403, $denied);
	}
	if (!ShippingLabelContent::isPrintable($record)) {
		shippinglabel_reply(409, array('error' => $langs->transnoentities('ShippingLabelErrorStatus')));
	}
} elseif (in_array($element, array('societe', 'contact'), true)) {
	$record = shippinglabel_fetch_record($db, $user, $element, $id);
	if (!$record) {
		shippinglabel_reply(403, $denied);
	}
} elseif ($element !== 'free' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
	shippinglabel_reply(400, array('error' => $langs->transnoentities('ShippingLabelErrorRequest')));
}

$templates = new ShippingLabelTemplates($db);
if (!in_array(GETPOST('template', 'alphanohtml'), $templates->getEnabledNames(), true)) {
	shippinglabel_reply(409, array('error' => $langs->transnoentities('ShippingLabelErrorDisabledTemplate')));
}

try {
	if ($isShipment) {
		$label = ShippingLabelContent::build($record, $mysoc, $langs);
	} elseif ($record) {
		$label = ShippingLabelContent::buildForRecord($record, $mysoc, $langs);
	} else {
		$fields = array();
		foreach (array_merge(array('kind', 'civility_code', 'country_id', 'state_id'), ShippingLabelAddress::FIELDS) as $name) {
			$fields[$name] = (string) GETPOST($name, 'nohtml', 2);	// Keeps quotation marks
		}
		$label = ShippingLabelAddress::build($db, $fields, $mysoc, $langs);
	}
	shippinglabel_reply(200, $label);
} catch (ShippingLabelException $e) {
	shippinglabel_reply(422, array('error' => $e->translate($langs)));
}
