<?php
/* Copyright (C) 2026 Dites Telecom
 * SPDX-License-Identifier: Apache-2.0
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';

/**
 * Hooks of the module.
 */
class ActionsShippinglabel extends CommonHookActions
{
	/** @var DoliDB */
	public $db;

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
		print dolGetButtonAction('', $langs->trans('ShippingLabelPrint'), 'default', '#', 'shippinglabel-open');
		print $this->getDialog($object);
		return 0;
	}

	/**
	 * @param Expedition $shipment Shipment
	 * @return string HTML of the dialog, laid out like Form::formconfirm()
	 */
	private function getDialog($shipment)
	{
		global $langs;

		require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
		require_once __DIR__.'/shippinglabeltemplates.class.php';
		dol_include_once('/shippinglabel/lib/shippinglabel.lib.php');

		$manager = new ShippingLabelTemplates($this->db);
		$names = $manager->getEnabledNames();
		$urls = array();
		foreach ($names as $name) {
			$urls[$name] = shippinglabel_template_url($name);
		}

		$config = array(
			'dataUrl' => dol_buildpath('/shippinglabel/ajax/label.php', 1).'?id='.((int) $shipment->id),
			'templates' => (object) $urls,
			'template' => $manager->getDefault(),
			'printer' => getDolGlobalString('SHIPPINGLABEL_PRINTER'),
			'copies' => min(10, max(1, getDolGlobalInt('SHIPPINGLABEL_COPIES', 1))),
			'autoCut' => (bool) getDolGlobalInt('SHIPPINGLABEL_AUTOCUT'),
			'messages' => shippinglabel_js_messages($langs),
		);

		$form = new Form($this->db);
		$rows = array(
			array('ShippingLabelPrinter', $form->selectarray('shippinglabel_printer', array(), '', 0, 0, 0, '', 0, 0, 0, '', 'minwidth300')),
			array('ShippingLabelTemplate', $form->selectarray('shippinglabel_template', array_combine($names, $names), $manager->getDefault(), 0, 0, 0, '', 0, 0, 0, '', 'minwidth300')),
		);

		$html = '<div id="shippinglabel-dialog" style="display: none" title="'.dol_escape_htmltag($langs->transnoentities('ShippingLabelPrint')).'"';
		$html .= ' data-config="'.htmlspecialchars(json_encode($config), ENT_QUOTES).'">';
		$html .= '<div class="confirmquestions"><div class="tagtable paddingtopbottomonly centpercent noborderspacing">';
		foreach ($rows as $row) {
			$html .= '<div class="tagtr"><div class="tagtd">'.$langs->trans($row[0]).'</div><div class="tagtd left">'.$row[1].'</div></div>';
		}
		$html .= '</div></div>';
		$html .= '<div class="confirmmessage" style="padding-top: 15px">'.img_help(0, '').' ';
		$html .= $langs->trans('ShippingLabelConfirm', dol_escape_htmltag($shipment->ref)).'</div>';
		$html .= '<div id="shippinglabel-message" role="status" aria-live="polite" style="margin-top: 10px"></div>';
		$html .= '</div>';
		return $html.shippinglabel_scripts(array('bpac_client.js', 'print_dialog.js'));
	}
}
