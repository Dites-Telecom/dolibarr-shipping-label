<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Returns, as JSON, the text to print on the label of a shipment.
 * Parameters: id (shipment), template (name of an enabled template).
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
require_once dirname(__DIR__).'/class/shippinglabelcontent.class.php';
require_once dirname(__DIR__).'/class/shippinglabeltemplates.class.php';

$langs->loadLangs(array('companies', 'shippinglabel@shippinglabel'));
top_httphead('application/json');
header('Cache-Control: no-store');

/**
 * @param int                  $status HTTP status
 * @param array<string,string> $data   Data to send
 * @return never
 */
function shippinglabel_reply($status, $data)
{
	http_response_code($status);
	print json_encode($data, JSON_UNESCAPED_UNICODE);
	exit;
}

$denied = array('error' => $langs->transnoentities('ShippingLabelErrorDenied'));

if (!isModEnabled('shippinglabel') || !empty($user->socid) || !$user->hasRight('expedition', 'lire')) {
	shippinglabel_reply(403, $denied);
}

// Same check as the shipment card: entity, and sales representative when the user only sees their own customers.
$shipment = new Expedition($db);
$id = GETPOSTINT('id');
if ($id <= 0 || !restrictedArea($user, 'expedition', $id, '', '', 'fk_soc', 'rowid', 0, 1) || $shipment->fetch($id) <= 0) {
	shippinglabel_reply(403, $denied);
}
if (!ShippingLabelContent::isPrintable($shipment)) {
	shippinglabel_reply(409, array('error' => $langs->transnoentities('ShippingLabelErrorStatus')));
}
$templates = new ShippingLabelTemplates($db);
if (!in_array(GETPOST('template', 'alphanohtml'), $templates->getEnabledNames(), true)) {
	shippinglabel_reply(409, array('error' => $langs->transnoentities('ShippingLabelErrorDisabledTemplate')));
}

try {
	shippinglabel_reply(200, ShippingLabelContent::build($shipment, $mysoc, $langs));
} catch (ShippingLabelException $e) {
	shippinglabel_reply(422, array('error' => $e->translate($langs)));
}
