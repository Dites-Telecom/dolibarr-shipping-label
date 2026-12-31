<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Checks a French address with La Poste, as JSON. Reads and changes no record.
 * Only by POST, with a token: the web server would log the address in an URL. Parameters, one of:
 * - address, zipcode and town: list of close addresses;
 * - code of one of them, and address: fields to fill in the form.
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
 * @var Translate $langs
 * @var User $user
 */
require_once dirname(__DIR__).'/class/shippinglabellaposte.class.php';
require_once dirname(__DIR__).'/lib/shippinglabel.lib.php';

$langs->load('shippinglabel@shippinglabel');
top_httphead('application/json');
header('Cache-Control: no-store');

if (!isModEnabled('shippinglabel') || !empty($user->socid) || !ShippingLabelLaPoste::isAvailable()
	|| (!$user->hasRight('societe', 'creer') && !$user->hasRight('societe', 'contact', 'creer'))) {
	shippinglabel_reply(403, array('error' => $langs->transnoentities('ShippingLabelErrorVerifyDenied')));
}
// Dolibarr empties the parameters when the token is wrong
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !GETPOSTISSET('address')) {
	shippinglabel_reply(400, array('error' => $langs->transnoentities('ShippingLabelErrorRequest')));
}

$address = (string) GETPOST('address', 'nohtml', 2);	// Keeps quotation marks
$code = (string) GETPOST('code', 'alphanohtml', 2);
session_write_close();	// La Poste may be slow: the other pages of the user must not wait
try {
	$laposte = new ShippingLabelLaPoste();
	if (GETPOSTISSET('code')) {
		shippinglabel_reply(200, array('fields' => $laposte->choose($code, $address)));
	}
	$addresses = $laposte->search($address, (string) GETPOST('zipcode', 'nohtml', 2), (string) GETPOST('town', 'nohtml', 2));
	shippinglabel_reply(200, array('addresses' => $addresses));
} catch (ShippingLabelException $e) {
	shippinglabel_reply(422, array('error' => $e->translate($langs)));
}
