<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Sends a label template to b-PAC, which has no Dolibarr session. Templates hold no customer data.
 * Address: template.php/<entity>/<template name>.lbx. b-PAC drops the query string, so everything is in the path.
 */

if (!defined('NOLOGIN')) {
	define('NOLOGIN', '1');
}
if (!defined('NOCSRFCHECK')) {
	define('NOCSRFCHECK', '1');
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
if (!defined('NOBROWSERNOTIF')) {
	define('NOBROWSERNOTIF', '1');
}

// The entity must be known before main.inc.php.
$parts = array();
$valid = isset($_SERVER['PATH_INFO']) && preg_match('#^/([1-9][0-9]{0,8})/([^/]+)\.lbx$#D', $_SERVER['PATH_INFO'], $parts);
define('DOLENTITY', $valid ? (int) $parts[1] : 1);

$res = @include dirname(__DIR__, 2).'/main.inc.php';	// Module in htdocs/shippinglabel
if (!$res) {
	$res = @include dirname(__DIR__, 3).'/main.inc.php';	// Module in htdocs/custom/shippinglabel
}
if (!$res) {
	http_response_code(500);
	exit;
}
/**
 * @var DoliDB $db
 */
require_once dirname(__DIR__).'/class/shippinglabeltemplates.class.php';

$path = '';
if ($valid && isModEnabled('shippinglabel')) {
	try {
		$templates = new ShippingLabelTemplates($db);
		$path = $templates->getPath($parts[2]);
	} catch (ShippingLabelException $e) {
		$path = '';
	}
}
if ($path === '') {
	http_response_code(404);
	exit;
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.basename($path).'"');
header('Content-Length: '.filesize($path));
header('Cache-Control: no-store');	// A modified template must be used at once
header('X-Content-Type-Options: nosniff');
readfile($path);
