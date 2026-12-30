<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Loads Dolibarr for the tests. They create data: only use a disposable instance (dev/docker-compose.yml).
 */

if (PHP_SAPI !== 'cli') {
	exit;	// Opened by its URL, on a server that received a copy of the repository
}
if (getenv('SHIPPINGLABEL_TEST') !== '1') {
	fwrite(STDERR, "These tests write to the Dolibarr database. Set SHIPPINGLABEL_TEST=1 on a disposable instance.\n");
	exit(1);
}

$_SERVER['REQUEST_METHOD'] = 'CLI';
define('NOSESSION', 1);

global $conf, $db, $hookmanager, $langs, $mysoc, $user;
require_once dirname(__DIR__, 4).'/master.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
require_once dirname(__DIR__, 2).'/class/shippinglabeltemplates.class.php';
require_once dirname(__DIR__, 2).'/class/shippinglabelcontent.class.php';
require_once __DIR__.'/Fixtures.php';

$user->fetch(1);
$user->loadRights();
$langs->setDefaultLang('fr_FR');
$langs->loadLangs(array('main', 'companies', 'shippinglabel@shippinglabel'));
foreach (array('modCommande', 'modExpedition', 'modShippingLabel') as $module) {
	activateModule($module);
}
$conf->setValues($db);
