<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Setup page of the module, second tab: address check with La Poste.
 */

if (!defined('CSRFCHECK_WITH_TOKEN')) {
	define('CSRFCHECK_WITH_TOKEN', '1');	// Every action needs a token, GET ones included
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
 * @var Translate $langs
 * @var User $user
 */
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once dirname(__DIR__).'/class/shippinglabellaposte.class.php';
require_once dirname(__DIR__).'/lib/shippinglabel.lib.php';

if (!$user->admin || !isModEnabled('shippinglabel')) {
	accessforbidden();
}

$langs->loadLangs(array('admin', 'shippinglabel@shippinglabel'));

/*
 * Actions
 */

$action = GETPOST('action', 'aZ09');
$done = '';
try {
	if ($action === 'setenabled') {
		if (dolibarr_set_const($db, 'SHIPPINGLABEL_ADDRESS_CHECK', GETPOST('value', 'aZ09') === '1' ? '1' : '0', 'chaine', 0, '', $conf->entity) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		$done = 'SetupSaved';
	} elseif ($action === 'setkey') {
		$key = trim((string) GETPOST('laposte_key', 'none', 2));	// Checked below
		if ($key !== '') {	// The saved key is kept
			// Neither space nor line break: it is sent in an HTTP header.
			if (!preg_match('/^[\x21-\x7E]{1,255}$/D', $key)) {
				throw new ShippingLabelException('ShippingLabelErrorVerifyKeyFormat');
			}
			// Dolibarr encrypts it because of the end of its name
			if (dolibarr_set_const($db, 'SHIPPINGLABEL_LAPOSTE_KEY', $key, 'chaine', 0, '', $conf->entity) < 0) {
				throw new ShippingLabelException('ShippingLabelErrorSave');
			}
		}
		$done = 'SetupSaved';
	} elseif ($action === 'delkey') {
		if (dolibarr_del_const($db, 'SHIPPINGLABEL_LAPOSTE_KEY', $conf->entity) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		$done = 'ShippingLabelVerifyKeyRemoved';
	}
} catch (ShippingLabelException $e) {
	setEventMessages($e->translate($langs), null, 'errors');
	$done = null;
}
if ($done) {
	setEventMessages($langs->trans($done), null, 'mesgs');
}
if ($done === null || $done !== '') {
	header('Location: '.$_SERVER['PHP_SELF']);	// A page reload must not repeat the action
	exit;
}

/*
 * View
 */

$self = dol_escape_htmltag($_SERVER['PHP_SELF']);
$enabled = getDolGlobalInt('SHIPPINGLABEL_ADDRESS_CHECK') === 1;
$hasKey = getDolGlobalString('SHIPPINGLABEL_LAPOSTE_KEY') !== '';

llxHeader('', $langs->trans('ShippingLabelSetup'), '', '', 0, 0, '', '', '', 'mod-shippinglabel page-admin');

$back = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.img_picto($langs->trans('BackToModuleList'), 'back', 'class="pictofixedwidth"');
$back .= '<span class="hideonsmartphone">'.$langs->trans('BackToModuleList').'</span></a>';
print load_fiche_titre($langs->trans('ShippingLabelSetup'), $back, 'title_setup');
print dol_get_fiche_head(shippinglabel_admin_tabs(), 'address', '', -1);

print '<div id="shippinglabel-address-setup">';
if ($enabled && !$hasKey) {
	print '<div class="warning">'.$langs->trans('ShippingLabelVerifyKeyMissing').'</div>';
}
print '<form method="POST" action="'.$self.'" autocomplete="off">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="setkey">';
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';

print '<tr class="oddeven"><td>'.$langs->trans('ShippingLabelVerifyEnable').'</td><td>';
print '<a class="reposition" id="shippinglabel-verify-enable" href="'.$self.'?action=setenabled&token='.newToken().'&value='.($enabled ? '0' : '1').'">';
print img_picto($langs->trans($enabled ? 'Enabled' : 'Disabled'), $enabled ? 'switch_on' : 'switch_off').'</a>';
print '<div class="opacitymedium small">'.$langs->trans('ShippingLabelVerifyEnableHelp').'</div></td></tr>';

print '<tr class="oddeven"><td><label for="laposte_key">'.$langs->trans('ShippingLabelVerifyKey').'</label></td><td>';
print '<input type="password" class="minwidth300" id="laposte_key" name="laposte_key" maxlength="255" autocomplete="new-password" spellcheck="false" value=""> ';
print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->transnoentities('Save')).'">';
if ($hasKey) {	// Never the key itself
	print '<div class="small">'.$langs->trans('ShippingLabelVerifyKeySaved').' ';
	print '<a href="'.$self.'?action=delkey&token='.newToken().'">'.$langs->trans('ShippingLabelVerifyKeyRemove').'</a></div>';
}
print '<div class="opacitymedium small">'.$langs->trans('ShippingLabelVerifyKeyHelp', 'https://developer.laposte.fr/catalog-apis/controladresse@latest').'</div></td></tr>';
print '</table></div></form></div>';
print dol_get_fiche_end();

llxFooter();
$db->close();
