<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Texts used by the JavaScript files, with {0}, {1} and {2} in place of parameters.
 *
 * @param Translate $langs Translations
 * @return array<string,string> Texts by error code or name
 */
function shippinglabel_js_messages($langs)
{
	$keys = array(
		// Error codes of js/bpac_client.js
		'NoExtension', 'NoComponent', 'Timeout', 'PrinterMissing', 'PrinterOffline', 'TemplateOpen',
		'MediaUnsupported', 'FieldMissing', 'FieldNotFilled', 'PrintFailed', 'PreviewFailed', 'Unknown',
		// Other texts
		'Server', 'Searching', 'NoPrinter', 'DefaultPrinterMissing', 'Printing', 'Print', 'Cancel', 'Sent',
		'LineTooLong', 'Prefill', 'NoRoll', 'RollMismatch', 'NoTemplateForRoll',
		'Roll', 'RollReading', 'RollNone', 'RollOther', 'ChooseTemplate', 'PreviewLoading',
	);
	$messages = array('Copies' => $langs->transnoentities('ShippingLabelErrorCopies'));
	foreach ($keys as $key) {
		$messages[$key] = $langs->transnoentities('ShippingLabelJs'.$key, '{0}', '{1}', '{2}');
	}
	return $messages;
}

/**
 * Address of a template for b-PAC, which ignores the query string.
 *
 * @param string $name Template name
 * @return string Address without host
 */
function shippinglabel_template_url($name)
{
	global $conf;

	return dol_buildpath('/shippinglabel/public/template.php', 1).'/'.((int) $conf->entity).'/'.rawurlencode($name).'.lbx';
}

/**
 * Tabs of the setup pages, for dol_get_fiche_head().
 *
 * @return array<int,array{0:string,1:string,2:string}> Address, title and code of each tab
 */
function shippinglabel_admin_tabs()
{
	global $langs;

	return array(
		array(dol_buildpath('/shippinglabel/admin/setup.php', 1), $langs->trans('ShippingLabelTabLabels'), 'labels'),
		array(dol_buildpath('/shippinglabel/admin/address.php', 1), $langs->trans('ShippingLabelTabAddress'), 'address'),
	);
}

/**
 * Script tags of the module.
 *
 * @param string[] $files Files of the js directory
 * @return string HTML
 */
function shippinglabel_scripts($files)
{
	$html = '';
	foreach ($files as $file) {
		$version = (int) @filemtime(dirname(__DIR__).'/js/'.$file);
		$html .= '<script nonce="'.getNonce().'" src="'.dol_escape_htmltag(dol_buildpath('/shippinglabel/js/'.$file, 1).'?v='.$version).'"></script>'."\n";
	}
	return $html;
}

/**
 * Reads a third party or a contact, with the same checks as its card: permission, entity, sales representative
 * when the user only sees their own customers, and private contacts.
 *
 * @param DoliDB $db      Database handler
 * @param User   $user    User
 * @param string $element "societe" or "contact"
 * @param int    $id      Id
 * @return Societe|Contact|null Record, or null if it does not exist or if the user may not print its address
 */
function shippinglabel_fetch_record($db, $user, $element, $id)
{
	require_once DOL_DOCUMENT_ROOT.'/contact/class/contact.class.php';

	$isContact = $element === 'contact';
	if ($id <= 0 || !empty($user->socid) || !($isContact ? $user->hasRight('societe', 'contact', 'lire') : $user->hasRight('societe', 'lire'))) {
		return null;
	}
	$allowed = $isContact
		? restrictedArea($user, 'contact', $id, 'socpeople&societe', '', '', 'rowid', 0, 1)
		: restrictedArea($user, 'societe', $id, '&societe', '', 'fk_soc', 'rowid', 0, 1);
	$record = $isContact ? new Contact($db) : new Societe($db);
	if (!$allowed || $record->fetch($id) <= 0) {
		return null;
	}
	// Same check as contact/card.php: restrictedArea() ignores private contacts before Dolibarr 24.0.3.
	if ($isContact && $record->priv && (int) $record->user_creation_id !== (int) $user->id) {
		return null;
	}
	return $record;
}

/**
 * Settings of js/rolls.js.
 *
 * @param ShippingLabelTemplates $manager Templates
 * @return array<string,mixed> Settings
 */
function shippinglabel_roll_config($manager)
{
	global $langs;

	$formats = array();
	foreach ($manager->getAll() as $name => $template) {
		$formats[$name] = $template['file'] ? $template['file']->format : 0;
	}
	return array(
		'byRoll' => $manager->isByRoll(),
		'rolls' => (object) ShippingLabelRoll::getAll($langs),
		'rollDefaults' => (object) $manager->getRollDefaults(),
		'formats' => (object) $formats,
		'enabled' => $manager->getEnabledNames(),
		'template' => $manager->getDefault(),
	);
}

/**
 * Settings of js/print_form.js.
 *
 * @param DoliDB $db Database handler
 * @return array<string,mixed> Settings
 */
function shippinglabel_print_config($db)
{
	global $langs;

	require_once dirname(__DIR__).'/class/shippinglabeltemplates.class.php';
	$manager = new ShippingLabelTemplates($db);
	$urls = array();
	foreach ($manager->getEnabledNames() as $name) {
		$urls[$name] = shippinglabel_template_url($name);
	}
	return shippinglabel_roll_config($manager) + array(
		'templates' => (object) $urls,
		'printer' => getDolGlobalString('SHIPPINGLABEL_PRINTER'),
		'copies' => min(10, max(1, getDolGlobalInt('SHIPPINGLABEL_COPIES', 1))),
		'autoCut' => (bool) getDolGlobalInt('SHIPPINGLABEL_AUTOCUT'),
		'messages' => shippinglabel_js_messages($langs),
	);
}

/**
 * Print choices driven by js/print_form.js, shared by the dialog and by the page of the Tools menu.
 *
 * @param DoliDB              $db     Database handler
 * @param array<string,mixed> $config Result of shippinglabel_print_config()
 * @return string HTML, one "tagtr" by choice
 */
function shippinglabel_print_rows($db, $config)
{
	global $langs;

	require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
	$form = new Form($db);
	$labels = array();
	foreach ((new ShippingLabelTemplates($db))->getAll() as $name => $template) {
		if (in_array((string) $name, $config['enabled'], true)) {
			$labels[$name] = $name.($template['file'] ? ' – '.$template['file']->getRollName($langs) : '');
		}
	}
	// Filled by js/print_form.js
	$roll = '<div class="small"><span id="shippinglabel-roll" class="opacitymedium" role="status" aria-live="polite"></span> ';
	$roll .= '<a href="#" id="shippinglabel-read-roll" style="display: none">'.img_picto($langs->trans('ShippingLabelReadRoll'), 'refresh').'</a></div>';
	$rows = array(
		'printer' => array('ShippingLabelPrinter', $form->selectarray('shippinglabel_printer', array(), '', 0, 0, 0, '', 0, 0, 0, '', 'minwidth300').$roll),
		'template' => array('ShippingLabelTemplate', $form->selectarray('shippinglabel_template', $labels, $config['template'], 0, 0, 0, '', 0, 0, 0, '', 'minwidth300')),
		'copies' => array('ShippingLabelCopies', '<input type="number" class="width50" id="shippinglabel_copies" min="1" max="10" step="1" value="'.((int) $config['copies']).'">'),
	);
	$html = '';
	foreach ($rows as $name => $row) {
		$html .= '<div class="tagtr"><div class="tagtd"><label for="shippinglabel_'.$name.'">'.$langs->trans($row[0]).'</label> &nbsp; </div>';
		$html .= '<div class="tagtd left">'.$row[1].'</div></div>';
	}
	return $html;
}

/**
 * Preview of the label, closed at first, driven by js/print_form.js.
 *
 * @return string HTML
 */
function shippinglabel_print_preview()
{
	global $langs;

	return '<details id="shippinglabel-label" class="paddingtopbottomonly"><summary class="cursorpointer">'.$langs->trans('ShippingLabelPreview').'</summary>'
		.'<div id="shippinglabel-label-content" role="status" aria-live="polite" style="padding-top: 8px"></div></details>';
}

/**
 * Ends an access point with JSON.
 *
 * @param int                 $status HTTP status
 * @param array<string,mixed> $data   Data to send
 * @return never
 */
function shippinglabel_reply($status, $data)
{
	http_response_code($status);
	print json_encode($data, JSON_UNESCAPED_UNICODE);
	exit;
}
