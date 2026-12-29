<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/**
 * Texts used by the JavaScript files, with {0} and {1} in place of parameters.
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
	);
	$messages = array();
	foreach ($keys as $key) {
		$messages[$key] = $langs->transnoentities('ShippingLabelJs'.$key, '{0}', '{1}');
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
