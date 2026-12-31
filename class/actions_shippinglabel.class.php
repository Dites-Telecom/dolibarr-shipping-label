<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	exit;	// Opened by its URL
}

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';

/**
 * Hooks of the module.
 */
class ActionsShippinglabel extends CommonHookActions
{
	/** @var DoliDB */
	public $db;

	/** @var array<string,bool> Records whose icon is shown. Static because Dolibarr creates one instance by context. */
	private static $icons = array();

	/** @var bool True once the dialog is printed */
	private static $dialogDone = false;

	/** @var bool True once the address check is printed */
	private static $verifyDone = false;

	/**
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Adds the print button and its dialog to the shipment card.
	 *
	 * @param array<string,mixed> $parameters  Hook parameters
	 * @param CommonObject        $object      Shipment
	 * @param string              $action      Current action
	 * @param HookManager         $hookmanager Hook manager
	 * @return int 0, to keep the standard buttons
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		if (!in_array('expeditioncard', explode(':', $parameters['context']), true)
			|| !empty($user->socid) || !$user->hasRight('expedition', 'lire')) {
			return 0;
		}
		require_once __DIR__.'/shippinglabelcontent.class.php';
		if (!$object instanceof Expedition || $object->id <= 0 || !ShippingLabelContent::isPrintable($object)) {
			return 0;
		}

		$langs->load('shippinglabel@shippinglabel');
		$attributes = $this->getTrigger('id='.((int) $object->id), 'ShippingLabelConfirm', $object->ref);
		print dolGetButtonAction('', $langs->trans('ShippingLabelPrint'), 'default', '#', 'shippinglabel-open', 1, array('attr' => $attributes));
		print $this->getDialog('ShippingLabelPrint');
		return 0;
	}

	/**
	 * Adds the print icon before the address of a third party or of a contact.
	 *
	 * @param array<string,mixed> $parameters  Hook parameters: "element" and "id" of the owner of the address
	 * @param string              $address     Formatted address
	 * @param string              $action      Current action
	 * @param HookManager         $hookmanager Hook manager
	 * @return int 0, to keep the standard address
	 */
	public function printAddress($parameters, &$address, &$action, $hookmanager)
	{
		global $langs, $user;

		$this->resprints = '';
		$elements = array('societe' => 'societe', 'thirdparty' => 'societe', 'contact' => 'contact');
		$element = $elements[$parameters['element']] ?? '';
		$key = $element.((int) $parameters['id']);
		if (!$element || !$this->isAddressPage($parameters) || isset(self::$icons[$key])) {	// Called again for another language
			return 0;
		}
		dol_include_once('/shippinglabel/lib/shippinglabel.lib.php');
		require_once __DIR__.'/shippinglabelcontent.class.php';
		$record = shippinglabel_fetch_record($this->db, $user, $element, (int) $parameters['id']);
		if (!$record || !ShippingLabelContent::hasAddress($record)) {
			return 0;
		}

		self::$icons[$key] = true;
		$langs->load('shippinglabel@shippinglabel');
		$name = $record instanceof Contact ? $record->getFullName($langs, 1) : $record->name;
		$attributes = $this->getTrigger('element='.$element.'&id='.((int) $record->id), 'ShippingLabelConfirmAddress', $name);
		$html = '<a href="#"';
		foreach ($attributes as $attribute => $value) {
			$html .= ' '.$attribute.'="'.htmlspecialchars($value, ENT_QUOTES).'"';
		}
		// Hidden on smartphones like the copy icon: b-PAC only exists on Windows.
		$this->resprints = str_replace('class="', 'class="hideonsmartphone ', $html).'>'.img_picto($langs->trans('ShippingLabelPrintAddress'), 'printer').'</a> ';
		return 0;
	}

	/**
	 * Adds the dialog of the icons, or the address check of the forms, at the bottom of the page.
	 *
	 * @param array<string,mixed> $parameters  Hook parameters
	 * @param ?CommonObject       $object      Unused
	 * @param string              $action      Current action
	 * @param HookManager         $hookmanager Hook manager
	 * @return int 0
	 */
	public function printCommonFooter($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		if (!self::$verifyDone && in_array($action, array('create', 'edit'), true) && empty($user->socid)) {
			$contexts = explode(':', $parameters['context']);
			if ((in_array('thirdpartycard', $contexts, true) && $user->hasRight('societe', 'creer'))
				|| (in_array('contactcard', $contexts, true) && $user->hasRight('societe', 'contact', 'creer'))) {
				self::$verifyDone = true;
				print $this->getVerification();
			}
		}
		if (self::$icons && !self::$dialogDone && $this->isAddressPage($parameters)) {
			self::$dialogDone = true;
			$langs->load('shippinglabel@shippinglabel');
			print $this->getDialog('ShippingLabelPrintAddress');	// Dolibarr does not print the result of this hook
		}
		return 0;
	}

	/**
	 * @return string HTML of the address check, that js/verify_address.js moves under the address. Empty if it is not available.
	 */
	private function getVerification()
	{
		global $langs;

		require_once __DIR__.'/shippinglabellaposte.class.php';
		if (!ShippingLabelLaPoste::isAvailable()) {
			return '';
		}
		dol_include_once('/shippinglabel/lib/shippinglabel.lib.php');
		$langs->load('shippinglabel@shippinglabel');
		$messages = array();
		foreach (array('Searching', 'Choose', 'None', 'Many', 'Filled', 'Server') as $name) {
			$messages[$name] = $langs->transnoentities('ShippingLabelVerify'.$name);
		}
		$config = array(
			'url' => dol_buildpath('/shippinglabel/ajax/verify.php', 1),
			'token' => currentToken(),	// The token of ajax/verify.php, which does not renew it
			'france' => (int) dol_getIdFromCode($this->db, 'FR', 'c_country', 'code', 'rowid'),
			'max' => ShippingLabelLaPoste::MAX_RESULTS,
			'messages' => $messages,
		);
		$html = '<div id="shippinglabel-verify" style="display: none" data-config="'.htmlspecialchars(json_encode($config), ENT_QUOTES).'">';
		$html .= '<a href="#" id="shippinglabel-verify-open">'.img_picto('', 'search', 'class="pictofixedwidth"').$langs->trans('ShippingLabelVerify').'</a>';
		$html .= '<div id="shippinglabel-verify-message" role="status" aria-live="polite"></div>';
		$html .= '<ul id="shippinglabel-verify-list" style="display: none; list-style: none; margin: 0; padding: 0; max-height: 15em; overflow: auto"></ul></div>';
		return $html.shippinglabel_scripts(array('verify_address.js'));
	}

	/**
	 * @param array<string,mixed> $parameters Hook parameters
	 * @return bool True on the pages where addresses have an icon
	 */
	private function isAddressPage($parameters)
	{
		return (bool) array_intersect(array('thirdpartycard', 'contactcard', 'thirdpartycontact'), explode(':', $parameters['context']));
	}

	/**
	 * @param string $query   Parameters of ajax/label.php
	 * @param string $confirm Translation key of the question
	 * @param string $name    Name inserted in the question by js/print_dialog.js, as text
	 * @return array<string,string> Attributes of an element opening the dialog
	 */
	private function getTrigger($query, $confirm, $name)
	{
		global $langs;

		return array(
			'class' => 'shippinglabel-open',
			'data-url' => dol_buildpath('/shippinglabel/ajax/label.php', 1).'?'.$query,
			'data-confirm' => $langs->transnoentities($confirm, '{0}'),
			'data-name' => $name,
		);
	}

	/**
	 * @param string $title Translation key of the title
	 * @return string HTML of the dialog, laid out like Form::formconfirm()
	 */
	private function getDialog($title)
	{
		global $langs;

		dol_include_once('/shippinglabel/lib/shippinglabel.lib.php');
		$config = shippinglabel_print_config($this->db);
		$html = '<div id="shippinglabel-dialog" style="display: none" title="'.dol_escape_htmltag($langs->transnoentities($title)).'"';
		$html .= ' data-config="'.htmlspecialchars(json_encode($config), ENT_QUOTES).'">';
		$html .= '<div class="confirmquestions"><div class="tagtable paddingtopbottomonly centpercent noborderspacing">';
		$html .= shippinglabel_print_rows($this->db, $config).'</div>'.shippinglabel_print_preview().'</div>';
		$html .= '<div class="confirmmessage" style="padding-top: 15px">'.img_help(0, '').' <span id="shippinglabel-confirm"></span></div>';
		$html .= '<div id="shippinglabel-message" role="status" aria-live="polite" style="margin-top: 10px"></div>';
		$html .= '</div>';
		return $html.shippinglabel_scripts(array('rolls.js', 'bpac_client.js', 'print_form.js', 'print_dialog.js'));
	}
}
