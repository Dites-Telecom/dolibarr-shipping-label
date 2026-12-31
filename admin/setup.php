<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Setup page of the module, first tab: printer, label templates and print options.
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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
require_once dirname(__DIR__).'/class/shippinglabeltemplates.class.php';
require_once dirname(__DIR__).'/lib/shippinglabel.lib.php';

if (!$user->admin || !isModEnabled('shippinglabel')) {
	accessforbidden();
}

$langs->loadLangs(array('admin', 'shippinglabel@shippinglabel'));

$action = GETPOST('action', 'aZ09');
$value = GETPOST('value', 'alphanohtml');
$templates = new ShippingLabelTemplates($db);

/*
 * Actions
 */

if ($action === 'download') {
	try {
		$path = $templates->getPath($value);
		header('Content-Type: application/octet-stream');
		header('Content-Disposition: attachment; filename="'.basename($path).'"');
		header('Content-Length: '.filesize($path));
		header('Cache-Control: no-store');
		readfile($path);
		exit;
	} catch (ShippingLabelException $e) {
		setEventMessages($e->translate($langs), null, 'errors');
	}
}

$done = '';
try {
	if ($action === 'setprinter') {
		$printer = trim(GETPOST('printer', 'alphanohtml'));
		if ($printer === '') {
			throw new ShippingLabelException('ShippingLabelErrorPrinterEmpty');
		}
		if (dolibarr_set_const($db, 'SHIPPINGLABEL_PRINTER', $printer, 'chaine', 0, '', $conf->entity) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		$done = 'SetupSaved';
	} elseif ($action === 'setoptions') {
		$copies = GETPOST('copies', 'alphanohtml');
		if (!ctype_digit($copies) || (int) $copies < 1 || (int) $copies > 10) {
			throw new ShippingLabelException('ShippingLabelErrorCopies');
		}
		if (dolibarr_set_const($db, 'SHIPPINGLABEL_COPIES', (string) (int) $copies, 'chaine', 0, '', $conf->entity) < 0
			|| dolibarr_set_const($db, 'SHIPPINGLABEL_AUTOCUT', GETPOSTINT('autocut') ? '1' : '0', 'chaine', 0, '', $conf->entity) < 0) {
			throw new ShippingLabelException('ShippingLabelErrorSave');
		}
		$done = 'SetupSaved';
	} elseif ($action === 'set') {
		$templates->enable($value);
		$done = 'SetupSaved';
	} elseif ($action === 'del') {
		$templates->disable($value);
		$done = 'SetupSaved';
	} elseif ($action === 'setdoc') {
		$templates->setDefault($value);
		$done = 'SetupSaved';
	} elseif ($action === 'setbyroll') {
		$templates->setByRoll($value === '1');
		$done = 'SetupSaved';
	} elseif ($action === 'setrolls') {
		$templates->setRollDefaults(GETPOST('roll', 'array:alphanohtml'));
		$done = 'SetupSaved';
	} elseif ($action === 'upload') {
		$file = isset($_FILES['templatefile']) ? $_FILES['templatefile'] : null;
		if (!$file || !is_string($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
			throw new ShippingLabelException('ShippingLabelErrorUpload');
		}
		$refusal = dolCheckVirus($file['tmp_name'], $file['name']);
		if ($refusal) {
			dol_syslog('shippinglabel: template refused by the antivirus: '.json_encode($refusal), LOG_WARNING);
			throw new ShippingLabelException('ShippingLabelErrorAntivirus');
		}
		$templates->store($file['tmp_name'], $file['name'], GETPOSTINT('replace') === 1);
		$done = 'ShippingLabelUploaded';
	} elseif ($action === 'confirm_restore' && GETPOST('confirm', 'alpha') === 'yes') {
		$templates->restore($value);
		$done = 'ShippingLabelRestored';
	} elseif ($action === 'confirm_delete' && GETPOST('confirm', 'alpha') === 'yes') {
		$templates->delete($value);
		$done = 'ShippingLabelDeleted';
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

$form = new Form($db);
$list = $templates->getAll();
$printer = getDolGlobalString('SHIPPINGLABEL_PRINTER');
$self = dol_escape_htmltag($_SERVER['PHP_SELF']);

$messages = shippinglabel_js_messages($langs);
foreach (array(
	'online' => 'ShippingLabelOnline', 'offline' => 'ShippingLabelOffline', 'missing' => 'ShippingLabelMissing',
	'Detected' => 'ShippingLabelDetected', 'Unavailable' => 'ShippingLabelUnavailable',
	'Replace' => 'ShippingLabelReplace', 'ConfirmReplace' => 'ShippingLabelConfirmReplace',
	'Ok' => 'ShippingLabelStepOk', 'NotChecked' => 'ShippingLabelStepSkipped',
	'step_extension' => 'ShippingLabelStepExtension', 'step_component' => 'ShippingLabelStepComponent',
	'step_printer' => 'ShippingLabelStepPrinter', 'step_template' => 'ShippingLabelStepTemplate',
	'step_media' => 'ShippingLabelStepMedia', 'step_fields' => 'ShippingLabelStepFields',
) as $name => $key) {
	$messages[$name] = $langs->transnoentities($key, '{0}', '{1}');
}
$config = shippinglabel_roll_config($templates) + array(
	'printer' => $printer,
	'autoCut' => (bool) getDolGlobalInt('SHIPPINGLABEL_AUTOCUT'),
	'templates' => (object) array_combine(array_keys($list), array_map('shippinglabel_template_url', array_map('strval', array_keys($list)))),
	'sample' => array(
		'destinataire' => str_replace('|', "\n", $langs->transnoentities('ShippingLabelSampleAddress')),
		'reference' => 'SPECIMEN',
	),
	'messages' => $messages,
);

/**
 * @param string $action Action
 * @param string $name   Template name
 * @return string Escaped address of an action on a template
 */
function shippinglabel_action_url($action, $name)
{
	return dol_escape_htmltag($_SERVER['PHP_SELF'].'?action='.$action.'&token='.newToken().'&value='.urlencode($name));
}

llxHeader('', $langs->trans('ShippingLabelSetup'), '', '', 0, 0, '', '', '', 'mod-shippinglabel page-admin');

$back = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.img_picto($langs->trans('BackToModuleList'), 'back', 'class="pictofixedwidth"');
$back .= '<span class="hideonsmartphone">'.$langs->trans('BackToModuleList').'</span></a>';
print load_fiche_titre($langs->trans('ShippingLabelSetup'), $back, 'title_setup');
print dol_get_fiche_head(shippinglabel_admin_tabs(), 'labels', '', -1);

if (in_array($action, array('restore', 'delete'), true) && isset($list[$value])) {
	print $form->formconfirm(
		$_SERVER['PHP_SELF'].'?value='.urlencode($value),
		$langs->trans($action === 'restore' ? 'ShippingLabelRestore' : 'ShippingLabelDelete'),
		$langs->trans($action === 'restore' ? 'ShippingLabelConfirmRestore' : 'ShippingLabelConfirmDelete', $value),
		'confirm_'.$action,
		'',
		0,
		1
	);
}

print '<div id="shippinglabel-setup" data-config="'.htmlspecialchars(json_encode($config), ENT_QUOTES).'">';
print '<div id="shippinglabel-unavailable" class="warning" style="display: none"></div>';

// Printer
print load_fiche_titre($langs->trans('ShippingLabelPrinter'), '', '');
print '<form method="POST" action="'.$self.'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="setprinter">';
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
print '<tr class="oddeven"><td><label for="printer">'.$langs->trans('ShippingLabelDefaultPrinter').'</label></td><td>';
print '<input type="text" class="minwidth300" id="printer" name="printer" list="shippinglabel-printers" maxlength="255" value="'.dol_escape_htmltag($printer).'">';
print '<datalist id="shippinglabel-printers"></datalist> ';
print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->transnoentities('Save')).'">';
print '<div id="shippinglabel-detected" class="opacitymedium small"></div></td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('ShippingLabelState').'</td>';
print '<td id="shippinglabel-state">'.$langs->trans('ShippingLabelJsSearching').'</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('ShippingLabelCheck').'</td><td>';
print '<a href="#" class="button small" id="shippinglabel-check">'.$langs->trans('ShippingLabelCheckButton').'</a>';
print '<ul id="shippinglabel-steps" aria-live="polite" style="list-style: none; padding-left: 0"></ul></td></tr>';
print '</table></div></form><br>';

// Templates, laid out like the document templates of Dolibarr
print load_fiche_titre($langs->trans('ShippingLabelTemplates'), '', '');
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent" id="shippinglabel-templates">';
print '<tr class="liste_titre"><td>'.$langs->trans('Name').'</td><td>'.$langs->trans('Description').'</td>';
foreach (array('Status', 'Default', 'ShortInfo', 'Preview', 'ShippingLabelTest', 'ShippingLabelFile') as $title) {
	print '<td class="center">'.$langs->trans($title).'</td>';
}
print "</tr>\n";
$origins = array('shipped' => 'ShippingLabelOriginShipped', 'modified' => 'ShippingLabelOriginModified', 'uploaded' => 'ShippingLabelOriginUploaded');
foreach ($list as $template) {
	$name = $template['name'];
	$size = $template['file'] ? $template['file']->getSize() : $langs->trans('ShippingLabelErrorNotLbx');
	$roll = $template['file'] ? $template['file']->getRollName($langs) : '';
	$origin = $langs->trans($origins[$template['origin']]);

	print '<tr class="oddeven" data-template="'.dol_escape_htmltag($name).'"><td>'.dol_escape_htmltag($name).'</td>';
	print '<td>'.($roll ? dol_escape_htmltag($langs->transnoentities('ShippingLabelRollAndSize', $roll, $size)) : $size).' <span class="opacitymedium">('.$origin.')</span></td>';

	print '<td class="center">';
	if ($template['enabled']) {
		print '<a class="reposition" href="'.shippinglabel_action_url('del', $name).'">'.img_picto($langs->trans('Enabled'), 'switch_on').'</a>';
	} else {
		print '<a class="reposition" href="'.shippinglabel_action_url('set', $name).'">'.img_picto($langs->trans('Disabled'), 'switch_off').'</a>';
	}
	print '</td><td class="center">';
	if ($template['default']) {
		print img_picto($langs->trans('Default'), 'on');
	} else {
		print '<a class="reposition" href="'.shippinglabel_action_url('setdoc', $name).'">'.img_picto($langs->trans('Disabled'), 'off').'</a>';
	}
	print '</td>';

	$info = $langs->trans('Name').': '.dol_escape_htmltag($name).'<br>'.$langs->trans('Width').'/'.$langs->trans('Height').': '.$size;
	$info .= '<br>'.$langs->trans('ShippingLabelOrigin').': '.$origin;
	if ($template['file']) {
		// Escaped twice: the names come from the uploaded file, and the browser reads the decoded tooltip as HTML.
		$info .= '<br>'.$langs->trans('ShippingLabelFields').': '.dol_escape_htmltag(dol_escape_htmltag(implode(', ', $template['file']->fields)));
	}
	print '<td class="center">'.$form->textwithpicto('', $info, 1, 'info').'</td>';

	$data = 'href="#" data-template="'.dol_escape_htmltag($name).'"';
	print '<td class="center"><a class="shippinglabel-preview" '.$data.'>'.img_picto($langs->trans('Preview'), 'search').'</a></td>';
	print '<td class="center"><a class="shippinglabel-test" '.$data.'>'.img_picto($langs->trans('ShippingLabelTestPrint'), 'printer').'</a></td>';

	print '<td class="center nowraponall">';
	print '<a href="'.shippinglabel_action_url('download', $name).'">'.img_picto($langs->trans('Download'), 'download', 'class="paddingrightonly"').'</a>';
	if ($template['origin'] === 'modified') {
		print ' <a href="'.shippinglabel_action_url('restore', $name).'">'.img_picto($langs->trans('ShippingLabelRestore'), 'undo', 'class="paddingrightonly"').'</a>';
	} elseif ($template['origin'] === 'uploaded') {
		print ' <a href="'.shippinglabel_action_url('delete', $name).'">'.img_delete($langs->trans('Delete')).'</a>';
	}
	print "</td></tr>\n";
}
print '</table></div>';

print '<form method="POST" enctype="multipart/form-data" id="shippinglabel-upload" action="'.$self.'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="upload"><input type="hidden" name="replace" value="0">';
print '<label for="templatefile">'.$langs->trans('ShippingLabelUpload').'</label> ';
print '<input type="file" id="templatefile" name="templatefile" accept=".lbx" required> ';
print '<input type="submit" class="button small" value="'.dol_escape_htmltag($langs->transnoentities('Upload')).'">';
print '<div class="opacitymedium small">'.$langs->trans('ShippingLabelUploadHelp').'</div></form><br>';

// Template by roll
$byRoll = $templates->isByRoll();
print load_fiche_titre($langs->trans('ShippingLabelRolls'), '', '');
print '<form method="POST" id="shippinglabel-rolls" action="'.$self.'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="setrolls">';
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
print '<tr class="oddeven"><td>'.$langs->trans('ShippingLabelByRoll').'</td><td>';
print '<a class="reposition" id="shippinglabel-byroll" href="'.shippinglabel_action_url('setbyroll', $byRoll ? '0' : '1').'">';
print img_picto($langs->trans($byRoll ? 'Enabled' : 'Disabled'), $byRoll ? 'switch_on' : 'switch_off').'</a>';
print '<div class="opacitymedium small">'.$langs->trans('ShippingLabelByRollHelp').'</div></td></tr>';
if ($byRoll) {
	$defaults = $templates->getRollDefaults();
	foreach ($templates->getRolls() as $id => $roll) {
		$none = count($roll['templates']) > 1 ? $langs->trans('ShippingLabelRollNoDefault') : $langs->trans('ShippingLabelRollOnlyOne', $roll['templates'][0]);
		print '<tr class="oddeven"><td><label for="roll_'.$id.'">'.dol_escape_htmltag($langs->transnoentities('ShippingLabelRollDefault', $roll['name'])).'</label></td>';
		print '<td><select class="flat minwidth300" id="roll_'.$id.'" name="roll['.$id.']"><option value="">'.$none.'</option>';
		foreach ($roll['templates'] as $name) {
			print '<option value="'.dol_escape_htmltag($name).'"'.($name === ($defaults[$id] ?? '') ? ' selected' : '').'>'.dol_escape_htmltag($name).'</option>';
		}
		print '</select></td></tr>';
	}
}
print '</table></div>';
if ($byRoll) {
	print '<div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->transnoentities('Save')).'"></div>';
}
print '</form><br>';

// Options
print load_fiche_titre($langs->trans('ShippingLabelOptions'), '', '');
print '<form method="POST" action="'.$self.'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="setoptions">';
print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
print '<tr class="liste_titre"><td class="titlefield">'.$langs->trans('Parameter').'</td><td>'.$langs->trans('Value').'</td></tr>';
print '<tr class="oddeven"><td><label for="copies">'.$langs->trans('ShippingLabelCopies').'</label></td>';
print '<td><input type="number" class="width50" id="copies" name="copies" min="1" max="10" required value="'.getDolGlobalInt('SHIPPINGLABEL_COPIES', 1).'"></td></tr>';
print '<tr class="oddeven"><td><label for="autocut">'.$langs->trans('ShippingLabelAutoCut').'</label></td>';
print '<td><input type="checkbox" id="autocut" name="autocut" value="1"'.(getDolGlobalInt('SHIPPINGLABEL_AUTOCUT') ? ' checked' : '').'></td></tr>';
print '</table></div>';
print '<div class="center"><input type="submit" class="button" value="'.dol_escape_htmltag($langs->transnoentities('Save')).'"></div></form>';

print '</div>';
print dol_get_fiche_end();
print shippinglabel_scripts(array('rolls.js', 'bpac_client.js', 'setup.js'));

llxFooter();
$db->close();
