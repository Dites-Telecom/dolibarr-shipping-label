<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

/** Page of the Tools menu that prints an address without saving it. */

$res = @include dirname(__DIR__).'/main.inc.php';	// Module in htdocs/shippinglabel
if (!$res) {
	$res = @include dirname(__DIR__, 2).'/main.inc.php';	// Module in htdocs/custom/shippinglabel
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
require_once __DIR__.'/class/shippinglabeladdress.class.php';
require_once __DIR__.'/lib/shippinglabel.lib.php';

$langs->loadLangs(array('companies', 'shippinglabel@shippinglabel'));
if (!isModEnabled('shippinglabel') || !empty($user->socid)) {
	accessforbidden();
}

$form = new Form($db);
$formcompany = new FormCompany($db);
$canReadThirdparties = $user->hasRight('societe', 'lire');
$canReadContacts = $canReadThirdparties && $user->hasRight('societe', 'contact', 'lire');

$config = shippinglabel_print_config($db);
$config['labelUrl'] = dol_buildpath('/shippinglabel/ajax/label.php', 1);
$config['addressUrl'] = dol_buildpath('/shippinglabel/ajax/address.php', 1);

/**
 * @param string $label Label, already translated and escaped
 * @param string $field Field
 * @param string $kind  "person" or "company" if the row only exists for one of them
 * @param string $more  Attributes of the row
 * @return string HTML of a row
 */
$row = static function ($label, $field, $kind = '', $more = '') {
	return '<div class="tagtr"'.($kind ? ' data-kind="'.$kind.'"' : '').$more.'><div class="tagtd">'.$label.' &nbsp; </div>'
		.'<div class="tagtd maxwidthonsmartphone">'.$field.'</div></div>'."\n";
};
$input = static function ($name, $css = 'minwidth300', $more = '') {
	return '<input type="text" class="flat '.$css.'" id="'.$name.'" name="'.$name.'" maxlength="255"'.$more.'>';
};
$label = static function ($key, $for, $required = false) use ($langs) {
	return '<label for="'.$for.'"'.($required ? ' class="fieldrequired"' : '').'>'.$langs->trans($key).'</label>';
};

$title = $langs->trans('ShippingLabelPage');
llxHeader('', $title, '', '', 0, 0, '', '', '', 'mod-shippinglabel page-labels');
print load_fiche_titre($title, '', 'printer');
print '<br>';
print '<span class="opacitymedium">'.$langs->trans('ShippingLabelPageHelp', $config['messages']['Print']).'</span><br><br>';

print '<form id="shippinglabel-page" method="POST" autocomplete="off" data-config="'.htmlspecialchars(json_encode($config), ENT_QUOTES).'">';
print '<input type="hidden" name="token" value="'.currentToken().'">';	// The token of ajax/label.php, which does not renew it
print '<input type="hidden" name="element" value="free">';

print '<div class="tagtable">';
if ($canReadThirdparties) {
	print $row($label('ShippingLabelFromThirdparty', 'socid'), $form->select_company('', 'socid', '', '1', 0, 0, array(), 0, 'minwidth300'));
	if ($canReadContacts) {
		print $row($label('Contact', 'contactid'), '<select class="flat minwidth300" id="contactid"></select>'.ajax_combobox('contactid'));
	}
}
$kinds = '';
foreach (array('person' => 'ShippingLabelPerson', 'company' => 'ShippingLabelCompany') as $kind => $key) {
	$kinds .= '<input type="radio" id="kind_'.$kind.'" name="kind" value="'.$kind.'"'.($kind === 'person' ? ' checked' : '').'> ';
	$kinds .= '<label for="kind_'.$kind.'">'.$langs->trans($key).'</label> &nbsp; ';
}
print $row('', $kinds);

print $row($label('UserTitle', 'civility_code'), $formcompany->select_civility('', 'civility_code'), 'person');
print $row($label('Firstname', 'firstname'), $input('firstname'), 'person');
print $row($label('Lastname', 'lastname', true), $input('lastname'), 'person');
print $row($label('CompanyName', 'company', true), $input('company'), 'company');
print $row($label('ShippingLabelRecipient', 'recipient'), $input('recipient'), 'company');
print $row($label('ShippingLabelApartment', 'apartment'), $input('apartment'), 'person');
print $row($label('ShippingLabelBuilding', 'building'), $input('building'));
print $row($label('ShippingLabelStreet', 'street', true), $input('street'));
print $row($label('ShippingLabelPlace', 'place'), $input('place'));
$town = $formcompany->select_ziptown('', 'zipcode', array('town', 'selectcountry_id', 'state_id'), 6);
$town .= ' '.$label('Town', 'town', true).' '.$formcompany->select_ziptown('', 'town', array('zipcode', 'selectcountry_id', 'state_id'));
print $row($label('Zip', 'zipcode', true), $town);
print $row($label('Country', 'selectcountry_id'), $form->select_country((string) $mysoc->country_id, 'country_id'));
print $row($label('State', 'state_id'), '<select class="flat minwidth300" id="state_id" name="state_id"></select>'.ajax_combobox('state_id'), '', ' id="shippinglabel-state" style="display: none"');
print '</div>';
print '<div id="shippinglabel-warning" class="warning" role="status" aria-live="polite" style="display: none"></div>';

print '<br><div class="tagtable">'.shippinglabel_print_rows($db, $config).'</div>'.shippinglabel_print_preview();
print '<div id="shippinglabel-message" role="status" aria-live="polite" style="margin-top: 10px"></div>';
print '<br><input type="submit" class="button" id="shippinglabel-submit" value="'.dol_escape_htmltag($config['messages']['Print']).'" disabled>';
print '</form>';
print shippinglabel_scripts(array('rolls.js', 'bpac_client.js', 'print_form.js', 'label_page.js'));

llxFooter();
$db->close();
